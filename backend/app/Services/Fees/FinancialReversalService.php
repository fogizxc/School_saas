<?php

namespace App\Services\Fees;

use App\Models\BeneficiaryTransfer;
use App\Models\FeeAuditLog;
use App\Models\OfflineFeeCommission;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\ReceiptReversal;
use App\Services\GatewayPaymentService;
use App\Services\TenantContext;
use App\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;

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
        ?float $customAmount = null,
        ?string $externalGatewayRefundId = null
    ): ReceiptReversal {
        return DB::transaction(function () use ($receipt, $reversedBy, $reason, $customAmount, $externalGatewayRefundId) {
            $receipt = Receipt::withoutGlobalScopes()->where('id', $receipt->id)->lockForUpdate()->firstOrFail();

            if (!in_array($reversedBy->user_type, ['super_admin', 'software_owner'], true)) {
                if (!$reversedBy->school_id || (int) $reversedBy->school_id !== (int) $receipt->school_id) {
                    throw new DomainException("Unauthorized: actor cannot reverse receipt #{$receipt->receipt_no} belonging to another school.");
                }
            }

            if ($externalGatewayRefundId !== null && $externalGatewayRefundId !== '') {
                $existingReversal = ReceiptReversal::withoutGlobalScopes()
                    ->where('gateway_refund_id', $externalGatewayRefundId)
                    ->lockForUpdate()
                    ->first();
                if ($existingReversal) {
                    return $existingReversal;
                }
            }

            if ($receipt->status === 'reversed') {
                throw new DomainException("Receipt #{$receipt->receipt_no} has already been fully reversed.");
            }

            if (!in_array($receipt->status, ['issued', 'verified', 'partially_reversed'], true)) {
                throw new DomainException("Only issued/verified receipts can be reversed; receipt #{$receipt->receipt_no} is in status '{$receipt->status}'.");
            }

            $originalAmount = (float) $receipt->amt_paid;

            $previouslyRefunded = (float) ReceiptReversal::withoutGlobalScopes()->where('receipt_id', $receipt->id)
                ->where('status', 'completed')
                ->lockForUpdate()
                ->get()
                ->sum('refunded_amount');

            $refundAmount = $this->resolveValidatedRefundAmount($receipt, $originalAmount, $previouslyRefunded, $customAmount);
            $isFullNow = (($previouslyRefunded + $refundAmount) >= ($originalAmount - 0.001));
            $effectiveReversalType = $isFullNow ? 'full_refund' : 'partial_refund';

            $isOffline = OfflineFeeBillingService::isOfflinePayment($receipt->payment_method);
            $commissionReversed = $isOffline
                ? $this->clawbackOfflineCommission($receipt, $refundAmount, $reason)
                : 0.00;

            $gatewayRefundId = $isOffline
                ? ($externalGatewayRefundId ?: ('REF-' . strtoupper(Str::random(10))))
                : $this->processGatewayRefundAndTransfers($receipt, $originalAmount, $previouslyRefunded, $refundAmount, $isFullNow, $reason, $externalGatewayRefundId);

            $reversal = ReceiptReversal::create([
                'school_id'                  => $receipt->school_id,
                'receipt_id'                 => $receipt->id,
                'reversed_by'                => $reversedBy->id,
                'reversal_type'              => $effectiveReversalType,
                'original_amount'            => $originalAmount,
                'refunded_amount'            => $refundAmount,
                'commission_reversed_amount' => $commissionReversed,
                'gateway_refund_id'          => $gatewayRefundId,
                'status'                     => 'completed',
                'reason'                     => $reason,
            ]);

            $receipt->update([
                'status'             => $isFullNow ? 'reversed' : 'partially_reversed',
                'is_locked'          => 1,
                'reversal_requested' => 0,
                'locked_reason'      => 'Reversed on ' . now()->toIso8601String() . " by {$reversedBy->name} ({$reversedBy->user_type}): {$reason}",
            ]);

            if ($receipt->pr_id) {
                $this->restorePaymentRecord((int) $receipt->pr_id, $refundAmount);
            }

            FeeAuditLog::create([
                'school_id'         => $receipt->school_id,
                'user_id'           => $reversedBy->id,
                'payment_record_id' => $receipt->pr_id,
                'receipt_id'        => $receipt->id,
                'action'            => 'receipt_reversed',
                'amount'            => $refundAmount,
                'reference'         => $receipt->receipt_no,
                'details'           => "Financial reversal ({$effectiveReversalType}): {$reason}",
                'ip_address'        => request() ? request()->ip() : '127.0.0.1',
            ]);

            return $reversal;
        });
    }

    private function resolveValidatedRefundAmount(
        Receipt $receipt,
        float $originalAmount,
        float $previouslyRefunded,
        ?float $customAmount
    ): float {
        $remainingRefundable = max(0.00, round($originalAmount - $previouslyRefunded, 2));

        if ($remainingRefundable <= 0.001) {
            throw new DomainException("Receipt #{$receipt->receipt_no} has already been fully reversed.");
        }

        if ($customAmount === null) {
            return $remainingRefundable;
        }

        if ($customAmount <= 0) {
            throw new InvalidArgumentException('Refund amount must be greater than zero.');
        }

        if ($customAmount > $remainingRefundable) {
            throw new DomainException(
                'Requested refund amount (₹' . number_format($customAmount, 2) . ') exceeds remaining refundable balance (₹'
                . number_format($remainingRefundable, 2) . ") on receipt #{$receipt->receipt_no}."
            );
        }

        return round((float) $customAmount, 2);
    }

    private function clawbackOfflineCommission(Receipt $receipt, float $refundAmount, string $reason): float
    {
        $commissionReversed = round($refundAmount * 0.01, 2);
        $origMonth = OfflineFeeCommission::withoutGlobalScopes()
            ->where('receipt_id', $receipt->id)
            ->where('commission_amount', '>', 0)
            ->value('billing_month') ?: ($receipt->verified_at ? $receipt->verified_at->format('Y-m') : now()->format('Y-m'));

        TenantContext::runAsPlatform(function () use ($receipt, $refundAmount, $commissionReversed, $reason, $origMonth) {
            OfflineFeeCommission::withoutGlobalScopes()->create([
                'school_id'         => $receipt->school_id,
                'payment_record_id' => $receipt->pr_id,
                'receipt_id'        => $receipt->id,
                'receipt_no'        => 'REV-' . $receipt->receipt_no,
                'offline_amount'    => -$refundAmount,
                'commission_rate'   => 1.00,
                'commission_amount' => -$commissionReversed,
                'billing_month'     => $origMonth,
                'status'            => 'accrued',
                'notes'             => "Commission clawback on reversed receipt #{$receipt->receipt_no}: {$reason}",
            ]);
        });

        return $commissionReversed;
    }

    private function processGatewayRefundAndTransfers(
        Receipt $receipt,
        float $originalAmount,
        float $previouslyRefunded,
        float $refundAmount,
        bool $isFullNow,
        string $reason,
        ?string $externalGatewayRefundId = null
    ): string {
        $gatewayRefundId = $externalGatewayRefundId ?: ('REF-' . strtoupper(Str::random(10)));
        $masterConfig = GatewayPaymentService::getMasterConfig();
        $shouldCallLiveRzp = $externalGatewayRefundId === null
            && GatewayPaymentService::hasRealRazorpayKeys($masterConfig)
            && !empty($receipt->transaction_reference)
            && str_starts_with((string) $receipt->transaction_reference, 'pay_')
            && (!app()->environment('testing') || filter_var(config('services.razorpay.live_api_in_tests', false), FILTER_VALIDATE_BOOLEAN));

        if ($shouldCallLiveRzp) {
            $rzpRefundRes = Http::withBasicAuth($masterConfig['key_id'], $masterConfig['key_secret'])
                ->timeout(15)
                ->post("https://api.razorpay.com/v1/payments/{$receipt->transaction_reference}/refund", [
                    'amount'      => (int) round($refundAmount * 100),
                    'reverse_all' => $isFullNow ? 1 : 0,
                    'notes'       => [
                        'receipt_no' => (string) $receipt->receipt_no,
                        'reason'     => substr($reason, 0, 200),
                    ],
                ]);

            if (!$rzpRefundRes->successful() || empty($rzpRefundRes->json('id'))) {
                $err = $rzpRefundRes->json('error.description') ?? $rzpRefundRes->body();
                throw new DomainException("Razorpay refund API rejected refund for {$receipt->transaction_reference}: {$err}");
            }
            $gatewayRefundId = (string) $rzpRefundRes->json('id');
        }

        $historicalTransfers = BeneficiaryTransfer::where('receipt_id', $receipt->id)
            ->where('amount', '>', 0)
            ->get();

        if ($historicalTransfers->isEmpty()) {
            return $gatewayRefundId;
        }

        $reversedByType = BeneficiaryTransfer::where('receipt_id', $receipt->id)
            ->where('amount', '<', 0)
            ->selectRaw('beneficiary_type, SUM(amount) as total_reversed')
            ->groupBy('beneficiary_type')
            ->pluck('total_reversed', 'beneficiary_type')
            ->toArray();

        $totalRefundedAfterThis = round($previouslyRefunded + $refundAmount, 2);
        $cumRatio = $originalAmount > 0 ? min(1.0, $totalRefundedAfterThis / $originalAmount) : 0.0;

        foreach ($historicalTransfers as $hTransfer) {
            $type = $hTransfer->beneficiary_type;
            $alreadyReversedForType = abs((float) ($reversedByType[$type] ?? 0));
            $targetCumulativeClawback = round((float) $hTransfer->amount * $cumRatio, 2);
            $clawbackAmount = round(max(0.00, $targetCumulativeClawback - $alreadyReversedForType), 2);
            if ($clawbackAmount > 0) {
                BeneficiaryTransfer::create([
                    'receipt_id'             => $receipt->id,
                    'gateway_order_id'       => $hTransfer->gateway_order_id,
                    'beneficiary_type'       => $type,
                    'amount'                 => -$clawbackAmount,
                    'currency'               => $hTransfer->currency ?: 'INR',
                    'status'                 => 'reversed',
                    'destination_account_id' => $hTransfer->destination_account_id,
                    'gateway_transfer_id'    => 'REV-TRF-' . Str::random(8),
                    'settled_at'             => now(),
                    'reversed_at'            => now(),
                ]);
                $reversedByType[$type] = ((float) ($reversedByType[$type] ?? 0)) - $clawbackAmount;
            }
        }

        return $gatewayRefundId;
    }

    private function restorePaymentRecord(int $paymentRecordId, float $refundAmount): void
    {
        $pr = PaymentRecord::withoutGlobalScopes()
            ->with(['payment' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('id', $paymentRecordId)
            ->lockForUpdate()
            ->first();
        if (!$pr) {
            return;
        }

        $payable = $pr->total_payable;
        $newAmtPaid = max(0, round((float) $pr->amt_paid - $refundAmount, 2));
        $newBalance = max(0, round($payable - $newAmtPaid, 2));
        $isPaid = $newBalance <= 0;

        $pr->update([
            'amt_paid'     => $newAmtPaid,
            'balance'      => $newBalance,
            'paid'         => $isPaid ? 1 : 0,
            'status'       => $isPaid ? 'paid' : ($newAmtPaid > 0 ? 'partial' : 'pending'),
            'exam_cleared' => $isPaid ? 1 : 0,
        ]);
    }
}
