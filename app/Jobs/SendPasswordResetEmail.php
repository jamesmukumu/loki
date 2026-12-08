<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Password;

class SendPasswordResetEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public User $user, public string $token) {}

    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(): void
    {
        if (! Password::broker()->tokenExists($this->user, $this->token)) {
            return;
        }

        $this->user->notify(new ResetPassword($this->token));
    }
}
