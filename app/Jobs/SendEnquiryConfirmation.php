<?php

namespace App\Jobs;

use App\AuditLogger;
use App\Mail\Enquirymail;
use App\Models\enquiries;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendEnquiryConfirmation implements ShouldQueue
{
    use AuditsExecution;
    use Queueable;

    /**
     * Create a new job instance.
     */
    public int $tries = 3;

    public int $timeout = 60;

    public array $backoff = [30, 120, 300];

    public function __construct(public enquiries $enquiry)
    {
        $this->auditRequestId = AuditLogger::requestId();
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->auditedExecution(function (): void {
            Mail::to($this->enquiry->email)
                ->cc('jamesmukumu03@gmail.com')
                ->send(new Enquirymail($this->enquiry));
        });
    }
}
