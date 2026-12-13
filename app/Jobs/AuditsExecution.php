<?php

namespace App\Jobs;

use App\AuditLogger;
use Closure;
use Throwable;

trait AuditsExecution
{
    public ?string $auditRequestId = null;

    private function auditContext(): array
    {
        $this->auditRequestId ??= AuditLogger::requestId();

        return [
            'request_id' => $this->auditRequestId, 'actor_id' => null,
            'resource_id' => $this instanceof SendEnquiryConfirmation ? $this->enquiry->getKey() : $this->user->getKey(),
            'resource_type' => $this instanceof SendEnquiryConfirmation ? 'enquiries' : 'users',
            'job_type' => class_basename($this), 'attempt' => $this->attempts(),
        ];
    }

    private function auditedExecution(Closure $callback): void
    {
        request()->attributes->set('audit.queue_handled', true);
        AuditLogger::event('queue.processing', $this->auditContext());
        try {
            $outcome = $callback();
            AuditLogger::event($outcome === false ? 'queue.skipped' : 'queue.completed', [...$this->auditContext(), 'outcome' => $outcome === false ? 'skipped' : 'completed']);
        } catch (Throwable $exception) {
            AuditLogger::event('queue.retrying', [...$this->auditContext(), ...AuditLogger::exceptionContext($exception), 'outcome' => 'attempt_failed'], 'warning');
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        request()->attributes->set('audit.queue_failed', true);
        AuditLogger::event('queue.failed', [...$this->auditContext(), ...($exception ? AuditLogger::exceptionContext($exception) : []), 'outcome' => 'failed'], 'error');
    }
}
