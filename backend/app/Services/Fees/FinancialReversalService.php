<?php

namespace App\Services\Fees;

use App\Models\BeneficiaryTransfer;
use App\Models\FeeAuditLog;
use App\Models\OfflineFeeCommission;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\ReceiptReversal;
use App\Services\TenantContext;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinancialReversalService
{
    /**
     * Process an authoritative receipt reversal or refund.
     * Complies with GAAP / double-entry audit standards: original receipt is never deleted.
     * 
     * Addresses GAP 7 (Financial records protected from alteration) and GAP 16 (Refund/reversal workflows).
     */
    public function processReversal(
        Receipt $receipt,
        User $reversedBy,
        string $reason,
        string $reversalType = 'full_refund',
        ?float $customAmount = null
    ): ReceiptReversal {
        return DB::transaction(function () use ($receipt, $reversedBy, $reason, $reversalType, $customAmount) {
            // Pessimistic lock on receipt to prevent race conditions during concurrent reversals
            $receipt = Receipt::where('id', $receipt->id)->lockForUpdate()->firstOrFail();
            $originalAmount = (float) $receipt->amt_paid;

            // 1. Verify receipt is not already fully reversed (check cumulative reversals with lock)
            $previouslyRefunded = (float) ReceiptReversal::where('receipt_id', $receipt->id)
                ->where('status', 'completed')
                ->lockForUpdate()
                ->sum('refunded_amount');

            $remainingRefundable = max(0.00, round($originalAmount - $previouslyRefunded, 2));

            if ($remainingRefundable <= 0.001) {
                throw new \DomainException("Receipt #{$receipt->receipt_no} has already been fully reversed.");
            }

            if ($customAmount !== null) {
                if ($customAmount <= 0) {
                    throw new \InvalidArgumentException("Refund amount must be greater than zero.");
                }
                if ($customAmount > $remainingRefundable) {
                    throw new \DomainException("Requested refund amount (₹" . number_format($customAmount, 2) . ") exceeds remaining refundable balance (₹" . number_format($remainingRefundable, 2) . ") on receipt #{$receipt->receipt_no}.");
                }
                $refundAmount = round((float) $customAmount, 2);
            } else {
                $refundAmount = $remainingRefundable;
            }

            $isFullNow = (($previouslyRefunded + $refundAmount) >= ($originalAmount - 0.001));
            $effectiveReversalType = $isFullNow ? 'full_refund' : 'partial_refund';

            // 2. Proportionally calculate commission to reverse if offline
            $commissionReversed = 0.00;
            if (OfflineFeeBillingService::isOfflinePayment($receipt->payment_method)) {
                $commissionReversed = round($refundAmount * 0.01, 2);

                // Create negative adjustment in offline commissions
                TenantContext::runAsPlatform(function () use ($receipt, $refundAmount, $commissionReversed, $reason) {
                    OfflineFeeCommission::withoutGlobalScopes()->create([
                        'school_id'         => $receipt->school_id,
                        'payment_record_id' => $receipt->pr_id,
                        'receipt_id'        => $receipt->id,
                        'receipt_no'        => 'REV-' . $receipt->receipt_no,
                        'offline_amount'    => -$refundAmount,
                        'commission_rate'   => 1.00,
                        'commission_amount' => -$commissionReversed,
                        'billing_month'     => now()->format('Y-m'),
                        'status'            => 'accrued',
                        'notes'             => "Commission clawback on reversed receipt #{$receipt->receipt_no}: {$reason}",
                    ]);
                });
            }

            // 3. Process gateway beneficiary clawback adjustments based on HISTORICAL split ratio
            // Preserves original positive records and appends negative adjustment entries
            if (!OfflineFeeBillingService::isOfflinePayment($receipt->payment_method)) {
                $historicalTransfers = BeneficiaryTransfer::where('receipt_id', $receipt->id)
                    ->where('amount', '>', 0)
                    ->get();

                if ($historicalTransfers->isNotEmpty()) {
                    $ratio = $refundAmount / $originalAmount;

                    foreach ($historicalTransfers as $hTransfer) {
                        $clawbackAmount = round((float) $hTransfer->amount * $ratio, 2);
                        if ($clawbackAmount > 0) {
                            BeneficiaryTransfer::create([
                                'receipt_id'             => $receipt->id,
                                'gateway_order_id'       => $hTransfer->gateway_order_id,
                                'beneficiary_type'       => $hTransfer->beneficiary_type,
                                'amount'                 => -$clawbackAmount,
                                'currency'               => $hTransfer->currency ?: 'INR',
                                'status'                 => 'reversed',
                                'destination_account_id' => $hTransfer->destination_account_id,
                                'gateway_transfer_id'    => 'REV-TRF-' . Str::random(8),
                                'settled_at'             => now(),
                                'reversed_at'            => now(),
                            ]);
                        }
                    }
                }
            }

            // 4. Create immutable ReceiptReversal audit record
            $reversal = ReceiptReversal::create([
                'school_id'                  => $receipt->school_id,
                'receipt_id'                 => $receipt->id,
                'reversed_by'                => $reversedBy->id,
                'reversal_type'              => $effectiveReversalType,
                'original_amount'            => $originalAmount,
                'refunded_amount'            => $refundAmount,
                'commission_reversed_amount' => $commissionReversed,
                'gateway_refund_id'          => 'REF-' . Str::random(10),
                'status'                     => 'completed',
                'reason'                     => $reason,
            ]);

            // 5. Update original receipt state without deleting
            $receipt->update([
                'status'        => $isFullNow ? 'reversed' : 'partially_reversed',
                'is_locked'     => 1,
                'locked_reason' => "Reversed on " . now()->toIso8601String() . " by {$reversedBy->name} ({$reversedBy->user_type}): {$reason}",
            ]);

            // 6. Restore balance on PaymentRecord
            if ($receipt->pr_id) {
                $pr = PaymentRecord::find($receipt->pr_id);
                if ($pr) {
                    $newAmtPaid = max(0, (float) $pr->amt_paid - $refundAmount);
                    $newBalance = (float) $pr->balance + $refundAmount;
                    $pr->update([
                        'amt_paid' => $newAmtPaid,
                        'balance'  => $newBalance,
                        'paid'     => ($newBalance <= 0) ? 1 : 0,
                    ]);
                }
            }

            // 7. Log Fee Audit Trail
            FeeAuditLog::create([
                'school_id'         => $receipt->school_id,
                'payment_record_id' => $receipt->pr_id,
                'performed_by'      => $reversedBy->id,
                'action'            => 'receipt_reversed',
                'old_values'        => json_encode(['status' => 'issued', 'amt_paid' => $originalAmount]),
                'new_values'        => json_encode(['status' => 'reversed', 'refunded_amount' => $refundAmount, 'reversal_id' => $reversal->id]),
                'notes'             => "Financial reversal: {$reason}",
                'ip_address'        => request() ? request()->ip() : '127.0.0.1',
            ]);

            return $reversal;
        });
    }
}
