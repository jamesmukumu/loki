<?php

namespace App\Jobs;

use App\AuditLogger;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Password;

class SendPasswordResetEmail implements ShouldBeEncrypted, ShouldQueue
{
    use AuditsExecution;
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public User $user, public string $token)
    {
        $this->auditRequestId = AuditLogger::requestId();
    }

    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(): void
    {
        $this->auditedExecution(function (): bool {
            if (! Password::broker()->tokenExists($this->user, $this->token)) {
                return false;
            }
            $this->user->notify(new ResetPassword($this->token));

            return true;
        });
    }
}
