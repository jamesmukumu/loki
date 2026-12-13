<?php

use App\Jobs\SendEnquiryConfirmation;
use App\Jobs\SendPasswordResetEmail;
use App\Mail\Enquirymail;
use App\Models\enquiries;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Monolog\Handler\TestHandler;

function queueAuditRecords(): array
{
    return array_values(array_map(fn ($record): array => $record->context, array_filter(
        Log::channel('audit')->getLogger()->getHandlers()[0]->getRecords(),
        fn ($record): bool => str_starts_with($record->message, 'queue.'),
    )));
}

beforeEach(function () {
    config(['logging.channels.audit' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
    Log::forgetChannel('audit');
});

test('reset email processing retains correlation without logging the token or recipient', function () {
    Notification::fake();
    $user = User::factory()->admin()->create(['email' => 'private-email-sentinel@example.com']);
    $token = Password::broker()->createToken($user);
    $job = new SendPasswordResetEmail($user, $token);
    $requestId = $job->auditRequestId;

    $job->handle();

    Notification::assertSentTo($user, ResetPassword::class);
    $records = queueAuditRecords();
    expect(array_column($records, 'event'))->toBe(['queue.processing', 'queue.completed']);
    expect(array_unique(array_column($records, 'request_id')))->toBe([$requestId]);
    expect(json_encode($records))->not->toContain($token, $user->email, '"token"');
});

test('expired or consumed reset tokens produce skipped job events without delivery', function () {
    Notification::fake();
    $user = User::factory()->create();
    $job = new SendPasswordResetEmail($user, 'private-consumed-token-sentinel');

    $job->handle();

    Notification::assertNothingSent();
    expect(array_column(queueAuditRecords(), 'event'))->toBe(['queue.processing', 'queue.skipped']);
    expect(json_encode(queueAuditRecords()))->not->toContain('private-consumed-token-sentinel');
});

test('enquiry email attempts and terminal failures preserve exception behavior and safe context', function () {
    $enquiry = enquiries::factory()->create();
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('private-mail-error-sentinel'));
    $job = new SendEnquiryConfirmation($enquiry);

    expect(fn () => $job->handle())->toThrow(RuntimeException::class);
    $job->failed(new RuntimeException('private-terminal-error-sentinel'));

    expect(array_column(queueAuditRecords(), 'event'))->toBe(['queue.processing', 'queue.retrying', 'queue.failed']);
    expect(array_column(queueAuditRecords(), 'level'))->toBe(['info', 'warning', 'error']);
    expect(json_encode(queueAuditRecords()))->not->toContain('private-mail-error-sentinel', 'private-terminal-error-sentinel', $enquiry->email);
});

test('successful enquiry delivery logs completion without mail bodies or recipient addresses', function () {
    Mail::fake();
    $enquiry = enquiries::factory()->create();

    (new SendEnquiryConfirmation($enquiry))->handle();

    Mail::assertSent(Enquirymail::class);
    expect(array_column(queueAuditRecords(), 'event'))->toBe(['queue.processing', 'queue.completed']);
    expect(json_encode(queueAuditRecords()))->not->toContain($enquiry->email, $enquiry->message, 'jamesmukumu03@gmail.com');
});

test('encrypted queued password mail retains its originating request id across worker execution', function () {
    config(['queue.default' => 'database']);
    Notification::fake();
    $user = User::factory()->admin()->create();

    $response = $this->post('/forgot-password', ['email' => $user->email]);
    $job = Queue::connection('database')->pop();
    $job->fire();
    $job->delete();

    $response->assertSessionHasNoErrors();
    Notification::assertSentTo($user, ResetPassword::class);
    $records = queueAuditRecords();
    expect(array_column($records, 'request_id'))->toBe([$response->headers->get('X-Request-ID'), $response->headers->get('X-Request-ID')]);
    expect(array_column($records, 'event'))->toBe(['queue.processing', 'queue.completed']);
});

test('worker events record skipped password jobs whose users disappeared before deserialization', function () {
    config(['queue.default' => 'database']);
    Notification::fake();
    $user = User::factory()->create();
    $command = new SendPasswordResetEmail($user, 'private-queue-token-sentinel');
    Queue::push($command);
    $user->delete();
    $job = Queue::pop();

    app('queue.worker')->process('database', $job, new WorkerOptions);

    Notification::assertNothingSent();
    expect(queueAuditRecords())->toHaveCount(1);
    expect(queueAuditRecords()[0]['event'])->toBe('queue.skipped');
    expect(queueAuditRecords()[0]['outcome'])->toBe('model_unavailable');
    expect(queueAuditRecords()[0]['request_id'])->toBe($command->auditRequestId);
    expect(json_encode(queueAuditRecords()))->not->toContain('private-queue-token-sentinel');
});

test('worker events record terminal initialization failures without deserializing payloads into logs', function () {
    config(['queue.default' => 'database']);
    Mail::fake();
    $enquiry = enquiries::factory()->create();
    $command = new SendEnquiryConfirmation($enquiry);
    Queue::push($command);
    $enquiry->delete();
    $job = Queue::pop();

    expect(fn () => app('queue.worker')->process('database', $job, new WorkerOptions))->toThrow(ModelNotFoundException::class);

    Mail::assertNothingSent();
    expect(array_column(queueAuditRecords(), 'event'))->toBe(['queue.failed']);
    expect(queueAuditRecords()[0]['outcome'])->toBe('initialization_failed');
    expect(json_encode(queueAuditRecords()))->not->toContain($enquiry->email, $enquiry->message);
});
