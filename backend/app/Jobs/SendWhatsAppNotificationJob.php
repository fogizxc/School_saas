<?php

namespace App\Jobs;

use App\Models\WhatsAppNotification;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsAppNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;
    public array $backoff = [10, 60, 300];

    protected int $notificationId;
    protected ?int $schoolId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $notificationId, ?int $schoolId = null)
    {
        $this->notificationId = $notificationId;
        $this->schoolId = $schoolId;
        $this->onQueue('notifications');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        TenantContext::runAsPlatform(function () {
            $notification = WhatsAppNotification::withoutGlobalScopes()->find($this->notificationId);

            if (!$notification) {
                Log::warning("SendWhatsAppNotificationJob: Notification #{$this->notificationId} not found. Skipping.");
                return;
            }

            // Idempotency: If already delivered or accepted, do not resend
            if (in_array($notification->delivery_status, ['delivered', 'read'])) {
                Log::info("SendWhatsAppNotificationJob: Notification #{$this->notificationId} already {$notification->delivery_status}. Skipping.");
                return;
            }

            WhatsAppNotificationService::dispatch($notification, true);
        });
    }

    /**
     * Handle a job failure after all retries exhausted.
     */
    public function failed(\Throwable $exception): void
    {
        TenantContext::runAsPlatform(function () use ($exception) {
            $notification = WhatsAppNotification::withoutGlobalScopes()->find($this->notificationId);
            if ($notification) {
                $notification->update([
                    'status' => 'failed',
                    'delivery_status' => 'permanent_failure',
                    'failed_at' => now(),
                    'error_message' => "Job exhausted {$this->tries} retries: " . substr($exception->getMessage(), 0, 500),
                ]);
            }

            Log::error("SendWhatsAppNotificationJob permanently failed for Notification #{$this->notificationId}: " . $exception->getMessage());
        });
    }
}
