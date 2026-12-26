<?php

namespace App\Jobs;

use App\Models\School;
use App\Services\SchoolMailService;
use App\Services\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSchoolCredentialEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;
    public array $backoff = [15, 60, 300];

    public function __construct(
        public int $schoolId,
        public string $recipientEmail,
        public Mailable $mailable
    ) {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        TenantContext::runAsPlatform(function () {
            $school = School::find($this->schoolId);
            if (!$school || !$school->isSmtpConfigured()) {
                Log::warning("SendSchoolCredentialEmailJob: Missing SMTP configuration for School #{$this->schoolId}.");
                return;
            }

            SchoolMailService::sendNowWithSchoolSmtp($school, $this->recipientEmail, $this->mailable);
        });
    }
}
