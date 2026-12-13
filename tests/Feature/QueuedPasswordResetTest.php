<?php

use App\Jobs\SendPasswordResetEmail;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;

test('password reset requests return after queueing without sending email inline', function () {
    Queue::fake();
    Notification::fake();
    $user = User::factory()->admin()->create();

    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')->assertSessionHasNoErrors()
        ->assertSessionHas('status', __(Password::RESET_LINK_SENT));

    Queue::assertPushed(SendPasswordResetEmail::class, fn (SendPasswordResetEmail $job): bool => $job->user->is($user) && Password::broker()->tokenExists($user, $job->token));
    Queue::assertPushed(SendPasswordResetEmail::class, 1);
    Notification::assertNothingSent();
});

test('the worker delivers a usable reset link from an encrypted database job', function () {
    config(['queue.default' => 'database']);
    Notification::fake();
    $user = User::factory()->admin()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

    $this->assertDatabaseCount('jobs', 1);
    Notification::assertNothingSent();
    $payload = json_decode(DB::table('jobs')->value('payload'), true);
    $serialized = app('encrypter')->decrypt($payload['data']['command']);
    expect($serialized)->toContain(SendPasswordResetEmail::class);

    $job = Queue::connection('database')->pop();
    $job->fire();
    $job->delete();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->post('/reset-password', [
            'email' => $user->email, 'token' => $notification->token,
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

        return true;
    });
    $this->assertDatabaseCount('jobs', 0);
});

test('repeated requests retain password broker throttling without duplicate jobs', function () {
    Queue::fake();
    $user = User::factory()->admin()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasErrors('email');

    Queue::assertPushed(SendPasswordResetEmail::class, 1);
});

test('invalid and unknown email requests do not queue reset emails', function () {
    Queue::fake();

    $this->post('/forgot-password', ['email' => 'not-an-email'])->assertSessionHasErrors('email');
    $this->post('/forgot-password', ['email' => 'unknown@example.com'])->assertSessionHasErrors('email');

    Queue::assertNothingPushed();
});

test('the worker does not send expired reset links', function () {
    Notification::fake();
    $this->freezeTime();
    $user = User::factory()->admin()->create();
    $token = Password::broker()->createToken($user);
    $this->travel(config('auth.passwords.'.config('auth.defaults.passwords').'.expire') + 1)->minutes();

    (new SendPasswordResetEmail($user, $token))->handle();

    Notification::assertNothingSent();
});

test('the worker does not send consumed reset links', function () {
    Notification::fake();
    $user = User::factory()->admin()->create();
    $token = Password::broker()->createToken($user);
    Password::broker()->deleteToken($user);

    (new SendPasswordResetEmail($user, $token))->handle();

    Notification::assertNothingSent();
});

test('transient delivery failures propagate so the job can be retried', function () {
    $user = User::factory()->admin()->create();
    $token = Password::broker()->createToken($user);
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP unavailable'));

    expect(fn () => (new SendPasswordResetEmail($user, $token))->handle())
        ->toThrow(RuntimeException::class, 'SMTP unavailable');
});
