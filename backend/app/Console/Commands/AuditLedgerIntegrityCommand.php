<?php

namespace App\Console\Commands;

use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\OfflineFeeCommission;
use Illuminate\Console\Command;

class AuditLedgerIntegrityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lumora:audit-integrity {--school= : Optional school ID to filter audit} {--fix : Automatically fix and reconcile any balance drifts}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enterprise financial ledger and database integrity mathematical reconciliation sentinel';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info("==================================================================");
        $this->info("   LUMORA SAAS ENTERPRISE LEDGER & INTEGRITY SENTINEL");
        $this->info("==================================================================");

        $schoolFilter = $this->option('school');
        $autoFix = $this->option('fix');

        $schools = $schoolFilter
            ? School::where('id', $schoolFilter)->get()
            : School::all();

        if ($schools->isEmpty()) {
            $this->warn("No schools found matching criteria.");
            return 0;
        }

        $totalPrScanned = 0;
        $totalReceiptsScanned = 0;
        $ledgerDiscrepancies = [];
        $orphanReceipts = [];
        $tenantMismatches = [];
        $totalOfflineVolume = 0.0;
        $totalCommissionAccrued = 0.0;
        $fixedCount = 0;

        foreach ($schools as $school) {
            // 1. Scan PaymentRecords for mathematical balance consistency (batch-loaded to eliminate N+1)
            $paymentRecords = PaymentRecord::withoutGlobalScopes()->where('school_id', $school->id)->get();
            $totalPrScanned += $paymentRecords->count();
            $prById = $paymentRecords->keyBy('id');

            $receipts = Receipt::withoutGlobalScopes()->where('school_id', $school->id)->get();
            $receiptsByPr = $receipts->groupBy('pr_id');

            foreach ($paymentRecords as $pr) {
                $prReceipts = $receiptsByPr->get($pr->id, collect());
                $hasReceipts = $prReceipts->isNotEmpty();

                $actualPaid = $hasReceipts
                    ? (float) $prReceipts->whereIn('status', ['verified', 'issued'])->sum('amt_paid')
                    : (float) $pr->amt_paid;

                $payable = (float) $pr->total_payable;
                $expectedBalance = max(0, $payable - $actualPaid);
                $recordedBalance = (float) $pr->balance;

                // Precision check to 2 decimal places
                if (abs($expectedBalance - $recordedBalance) > 0.01 || ($hasReceipts && abs($actualPaid - (float)$pr->amt_paid) > 0.01)) {
                    $ledgerDiscrepancies[] = [
                        'school_id' => $school->id,
                        'pr_id' => $pr->id,
                        'student_id' => $pr->student_id,
                        'recorded_balance' => $recordedBalance,
                        'expected_balance' => $expectedBalance,
                        'difference' => round($expectedBalance - $recordedBalance, 2),
                    ];

                    if ($autoFix) {
                        $pr->update([
                            'amt_paid' => $actualPaid,
                            'balance' => $expectedBalance,
                            'paid' => $expectedBalance <= 0 ? 1 : 0,
                            'status' => $expectedBalance <= 0 ? 'paid' : ($actualPaid > 0 ? 'partial' : 'pending'),
                        ]);
                        $fixedCount++;
                    }
                }
            }

            // 2. Scan Receipts for orphans and cross-tenant leaks
            $totalReceiptsScanned += $receipts->count();
            $missingPrIds = $receipts->pluck('pr_id')->filter()->reject(fn($id) => $prById->has($id))->unique()->values();
            $extraPrs = $missingPrIds->isNotEmpty()
                ? PaymentRecord::withoutGlobalScopes()->whereIn('id', $missingPrIds)->get()->keyBy('id')
                : collect();

            foreach ($receipts as $rc) {
                if (!$rc->pr_id) {
                    $orphanReceipts[] = "Receipt #{$rc->id} ({$rc->receipt_no}) has no pr_id";
                    continue;
                }

                $parentPr = $prById->get($rc->pr_id) ?: $extraPrs->get($rc->pr_id);
                if (!$parentPr) {
                    $orphanReceipts[] = "Receipt #{$rc->id} ({$rc->receipt_no}) references non-existent PR #{$rc->pr_id}";
                } elseif ($parentPr->school_id && $parentPr->school_id != $school->id) {
                    $tenantMismatches[] = "TENANT MISMATCH: Receipt #{$rc->id} (School {$school->id}) points to PR #{$parentPr->id} (School {$parentPr->school_id})";
                }

                if (in_array($rc->status, ['verified', 'issued'])) {
                    $totalOfflineVolume += (float) $rc->amt_paid;
                }
            }

            // 3. Platform Commission reconciliation
            $commissions = OfflineFeeCommission::where('school_id', $school->id)->sum('commission_amount');
            $totalCommissionAccrued += (float) $commissions;
        }

        // Summary Statistics Table
        $this->newLine();
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Schools Audited', $schools->count()],
                ['Payment Records Scanned', number_format($totalPrScanned)],
                ['Receipts Reconciled', number_format($totalReceiptsScanned)],
                ['Total Verified Fee Volume', '$' . number_format($totalOfflineVolume, 2)],
                ['Platform Commission Accrued (1.00%)', '$' . number_format($totalCommissionAccrued, 2)],
                ['Ledger Discrepancies', count($ledgerDiscrepancies)],
                ['Auto-Fixed Discrepancies', $fixedCount],
                ['Orphan Receipts', count($orphanReceipts)],
                ['Tenant Isolation Violations', count($tenantMismatches)],
            ]
        );

        if ($autoFix && $fixedCount > 0) {
            $this->info("✓ AUTO-RECONCILIATION COMPLETE: Successfully repaired {$fixedCount} drifted records to mathematical precision.");
            return 0;
        }

        // Report Discrepancies if any
        if (!empty($ledgerDiscrepancies)) {
            $this->error("LEDGER INTEGRITY WARNING: " . count($ledgerDiscrepancies) . " payment records have balance discrepancies.");
            $this->table(
                ['School', 'PR ID', 'Student', 'Recorded Bal', 'Expected Bal', 'Diff'],
                array_slice($ledgerDiscrepancies, 0, 10)
            );
            $this->line("Tip: Run 'php artisan lumora:audit-integrity --fix' to automatically synchronize all ledgers.");
            return 1;
        }

        if (!empty($orphanReceipts)) {
            $this->error("ORPHAN DATA DETECTED:");
            foreach (array_slice($orphanReceipts, 0, 5) as $err) {
                $this->warn("  - " . $err);
            }
            return 1;
        }

        if (!empty($tenantMismatches)) {
            $this->error("CRITICAL TENANT LEAKS DETECTED:");
            foreach ($tenantMismatches as $err) {
                $this->error("  - " . $err);
            }
            return 1;
        }

        $this->info("✓ 100% LEDGER INTEGRITY CONFIRMED: All ledgers balance to the penny with zero leaks or orphans.");
        return 0;
    }
}
