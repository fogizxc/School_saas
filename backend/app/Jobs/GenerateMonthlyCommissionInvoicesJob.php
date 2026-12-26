<?php

namespace App\Jobs;

use App\Models\School;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateMonthlyCommissionInvoicesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    protected ?string $billingMonth;

    /**
     * Create a new job instance.
     */
    public function __construct(?string $billingMonth = null)
    {
        $this->billingMonth = $billingMonth ?: now()->subMonth()->format('Y-m');
        $this->onQueue('billing');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        TenantContext::runAsPlatform(function () {
            $billingService = new OfflineFeeBillingService();
            $schools = School::where('status', 'active')->get();

            $generated = 0;
            $skipped = 0;

            foreach ($schools as $school) {
                try {
                    $accruals = $billingService->getSchoolMonthlyAccrual($school->id, $this->billingMonth);

                    if ($accruals['commission_total'] > 0) {
                        $invoice = $billingService->generateMonthlyInvoice($school->id, $this->billingMonth);
                        Log::info("GenerateMonthlyCommissionInvoicesJob: Generated Invoice #{$invoice->invoice_number} for School [{$school->name}] ({$this->billingMonth}): ₹{$invoice->amount}");
                        $generated++;
                    } else {
                        $skipped++;
                    }
                } catch (\Throwable $e) {
                    Log::error("GenerateMonthlyCommissionInvoicesJob: Error for School #{$school->id} [{$school->name}]: " . $e->getMessage());
                }
            }

            Log::info("GenerateMonthlyCommissionInvoicesJob completed for month {$this->billingMonth}: {$generated} invoices generated, {$skipped} schools skipped with zero accruals.");
        });
    }
}
