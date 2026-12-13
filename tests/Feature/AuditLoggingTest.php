<?php

use App\AuditLogger;
use App\AuditSanitizer;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Monolog\Handler\TestHandler;

function auditRecords(?string $event = null): array
{
    $records = Log::channel('audit')->getLogger()->getHandlers()[0]->getRecords();

    return array_values(array_map(fn ($record): array => $record->context, array_filter($records, fn ($record): bool => $event === null || $record->message === $event)));
}

beforeEach(function () {
    config(['logging.channels.audit' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
    Log::forgetChannel('audit');
});

test('validation redirects carry rejected outcomes correlation and redacted payloads', function () {
    $this->actingAs(User::factory()->admin()->create());

    $response = $this->from('/dashboard/services/create')->post(route('services.store'), [
        'name' => 'Public Studio', 'description' => 'private-description-sentinel',
        'password' => 'private-password-sentinel', 'nested' => ['token' => 'private-nested-sentinel'],
    ]);

    $response->assertRedirect('/dashboard/services/create')->assertSessionHasErrors('image')->assertHeader('X-Request-ID');
    $record = auditRecords('request.rejected')[0];
    expect($record['status'])->toBe(422);
    expect($record['request_id'])->toBe($response->headers->get('X-Request-ID'));
    expect($record['payload']['name'])->toBe('Public Studio');
    expect($record['validation_fields'])->toContain('image');
    expect(json_encode(auditRecords()))->not->toContain('private-description-sentinel', 'private-password-sentinel', 'private-nested-sentinel');
});

test('successful writes record resource ids and safe upload metadata without original names', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());

    $response = $this->post(route('services.store'), [
        'name' => 'Public Studio', 'description' => 'private-description-sentinel',
        'image' => UploadedFile::fake()->image('private-filename-sentinel.png'),
    ]);

    $response->assertRedirect()->assertSessionHasNoErrors();
    expect(auditRecords('service.saved')[0]['outcome'])->toBe('created');
    expect(auditRecords('service.saved')[0]['resource_id'])->toBe('1');
    expect(auditRecords('request.completed')[0]['uploads'][0]['mime'])->toBe('image/png');
    expect(json_encode(auditRecords()))->not->toContain('private-description-sentinel', 'private-filename-sentinel');
});

test('login events omit credentials for both success and failure', function (bool $valid) {
    $user = User::factory()->admin()->create(['email' => 'private-email-sentinel@example.com']);

    $this->post('/login', ['email' => $user->email, 'password' => $valid ? 'password' : 'private-password-sentinel']);

    expect(auditRecords($valid ? 'auth.login' : 'auth.failed'))->toHaveCount(1);
    expect(json_encode(auditRecords()))->not->toContain($user->email, 'private-password-sentinel', '"password"');
})->with([true, false]);

test('authentication authorization missing routes and session rejection are observable', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    expect(auditRecords('request.rejected')[0]['status'])->toBe(401);
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertForbidden();
    expect(auditRecords('request.rejected')[1]['status'])->toBe(403);
    $this->get('/private-url-token-sentinel')->assertNotFound();
    expect(auditRecords('request.rejected')[2]['status'])->toBe(404);
    Route::post('/audit-csrf-fixture', fn () => throw new TokenMismatchException('private-csrf-sentinel'));
    $this->post('/audit-csrf-fixture')->assertStatus(419);
    expect(auditRecords('request.rejected')[3]['status'])->toBe(419);
    expect(json_encode(auditRecords()))->not->toContain('private-url-token-sentinel', 'private-csrf-sentinel');
});

test('unhandled exceptions are reported once without exception messages or stack traces', function () {
    Route::get('/audit-exception-fixture', fn () => throw new RuntimeException('private-exception-sentinel'))->name('audit.fixture');

    $response = $this->get('/audit-exception-fixture');

    $response->assertServerError()->assertHeader('X-Request-ID');
    expect(auditRecords('exception.reported'))->toHaveCount(1);
    expect(auditRecords('request.failed'))->toHaveCount(1);
    expect(auditRecords('request.failed')[0]['exception'])->toBe(RuntimeException::class);
    expect(json_encode(auditRecords()))->not->toContain('private-exception-sentinel', 'trace');
});

test('health requests do not produce activity records', function () {
    $this->get('/up')->assertOk();

    expect(auditRecords())->toBe([]);
});

test('sanitization bounds untrusted values drops secrets and strips URL credentials paths and queries', function () {
    $safe = AuditSanitizer::payload([
        'name' => "Studio\n".str_repeat('a', 300), 'password_confirmation' => 'private-sentinel',
        '_token' => 'private-sentinel', 'api_key' => 'private-sentinel',
        'website_link' => 'https://private-sentinel:private-sentinel@example.com/private-sentinel?secret=private-sentinel#private-sentinel',
        'unknown' => ['private-sentinel' => ['private-sentinel']],
    ], 'partners.store');

    expect(mb_strlen($safe['name']))->toBe(120);
    expect($safe['website_link'])->toBe('https://example.com');
    expect(json_encode($safe))->not->toContain('private-sentinel', '\\n', 'password_confirmation', 'api_key', '_token');
});

test('the audit writer sanitizes its payload boundary and limits total event size', function () {
    Route::post('/audit-boundary-fixture', function () {
        AuditLogger::event('monitoring.smoke', ['payload' => ['email' => 'private-sentinel', 'name' => 'private-sentinel', 'password' => 'private-sentinel'], 'unknown' => 'private-sentinel']);

        return response()->noContent();
    })->name('login');

    $this->post('/audit-boundary-fixture')->assertNoContent();

    $record = auditRecords('monitoring.smoke')[0];
    expect(strlen(json_encode($record)))->toBeLessThan(AuditSanitizer::MAX_EVENT_BYTES);
    expect(json_encode($record))->not->toContain('private-sentinel');
});

test('unavailable audit storage does not break a valid response', function () {
    config(['logging.channels.audit' => ['driver' => 'monolog', 'handler' => MissingAuditHandler::class]]);
    Log::forgetChannel('audit');

    $this->get('/login')->assertOk()->assertHeader('X-Request-ID');
});

test('audit logging never triggers authentication database lookups while reporting a failure', function () {
    auth()->guard()->forgetUser();
    request()->setUserResolver(fn () => throw new RuntimeException('Authentication storage unavailable'));

    AuditLogger::event('exception.reported', AuditLogger::exceptionContext(new RuntimeException('private-sentinel')), 'error');

    expect(auditRecords('exception.reported'))->toHaveCount(1);
    expect(auditRecords('exception.reported')[0]['actor_id'])->toBeNull();
    expect(json_encode(auditRecords()))->not->toContain('private-sentinel');
});
