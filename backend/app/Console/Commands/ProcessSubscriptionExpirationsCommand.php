<?php

namespace App\Console\Commands;

use App\Models\CredentialAuditLog;
use App\Models\School;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessSubscriptionExpirationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lumora:check-subscriptions {--dry-run : Run check without mutating records}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit active SaaS school subscriptions, transition lapsed licenses to past_due, and log advance notices';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');
        $this->info("Scanning school subscription licenses" . ($dryRun ? " [DRY-RUN]" : "") . "...");

        return TenantContext::runAsPlatform(function () use ($dryRun) {
            $now = now();
            $expiredCount = 0;
            $warningCount = 0;

            // 1. Identify and transition expired schools
            $expiredSchools = School::whereIn('subscription_status', ['active', 'trial'])
                ->whereNotNull('subscription_expires_at')
                ->where('subscription_expires_at', '<', $now)
                ->get();

            foreach ($expiredSchools as $school) {
                $expiredCount++;
                $this->warn("School #{$school->id} ({$school->name}) subscription expired on {$school->subscription_expires_at->format('Y-m-d')}.");

                if (!$dryRun) {
                    $school->update(['subscription_status' => 'past_due']);

                    CredentialAuditLog::log([
                        'performed_by'      => 1,
                        'school_id'         => $school->id,
                        'action'            => 'subscription_expired',
                        'target_user_type'  => 'system',
                        'target_user_name'  => 'Automated Subscription Daemon',
                        'target_user_email' => 'system@lumora.internal',
                        'details'           => "Subscription for {$school->name} marked past_due. Expiry was {$school->subscription_expires_at->toIso8601String()}.",
                    ]);

                    Log::info("ProcessSubscriptionExpirationsCommand: School #{$school->id} marked past_due.");
                }
            }

            // 2. Identify schools approaching expiration within 7 days
            $approachingSchools = School::where('subscription_status', 'active')
                ->whereNotNull('subscription_expires_at')
                ->whereBetween('subscription_expires_at', [$now, $now->copy()->addDays(7)])
                ->get();

            foreach ($approachingSchools as $school) {
                $warningCount++;
                $days = $school->daysLeftInSubscription();
                $this->line("School #{$school->id} ({$school->name}) subscription expires in {$days} day(s).");
            }

            TenantContext::clearCachedSchool();

            $this->info("Completed. Lapsed: {$expiredCount}, Approaching (<=7d): {$warningCount}.");
            return 0;
        });
    }
}
