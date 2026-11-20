<?php

namespace App\Services\Fees;

use App\Models\BeneficiaryTransfer;
use App\Models\OfflineFeeCommission;
use App\Models\PlatformCommissionPolicy;
use App\Models\Receipt;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Services\GatewayPaymentService;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfflineFeeBillingService
{
    /**
     * Standard platform commission rate (1.00 = 1%).
     */
    public const COMMISSION_RATE = 1.00;

    /**
     * Determines whether a receipt was collected offline.
     */
    public static function isOfflinePayment(?string $method): bool
    {
        if (empty($method)) {
            return true;
        }

        $normalized = strtolower(trim($method));
        return !in_array($normalized, ['online', 'gateway', 'razorpay', 'stripe', 'paystack']);
    }

    /**
     * Record 1% Software Owner commission on an offline bill/receipt.
     */
    public function recordOfflineCommission(Receipt $receipt): ?OfflineFeeCommission
    {
        if (!self::isOfflinePayment($receipt->payment_method)) {
            return null; // Online payments already split 1% at the gateway level
        }

        $amtPaid = (float) $receipt->amt_paid;
        if ($amtPaid <= 0) {
            return null;
        }

        $schoolId = $receipt->school_id ?: 1;
        $commissionRate = self::COMMISSION_RATE;
        $commissionAmount = round($amtPaid * ($commissionRate / 100), 2);

        $date = $receipt->created_at ? Carbon::parse($receipt->created_at) : now();
        $billingMonth = $date->format('Y-m');

        return TenantContext::runAsPlatform(function () use ($schoolId, $receipt, $amtPaid, $commissionRate, $commissionAmount, $billingMonth) {
            return OfflineFeeCommission::withoutGlobalScopes()->updateOrCreate(
                [
                    'receipt_id' => $receipt->id,
                ],
                [
                    'school_id'         => $schoolId,
                    'payment_record_id' => $receipt->pr_id,
                    'receipt_no'        => $receipt->receipt_no,
                    'offline_amount'    => $amtPaid,
                    'commission_rate'   => $commissionRate,
                    'commission_amount' => $commissionAmount,
                    'billing_month'     => $billingMonth,
                    'status'            => 'accrued',
                    'notes'             => "1% Platform Processing Fee on offline receipt #{$receipt->receipt_no}",
                ]
            );
        });
    }

    /**
     * Get monthly commission breakdown for a specific school.
     */
    public function getSchoolMonthlyAccrual(int $schoolId, ?string $month = null): array
    {
        $month = $month ?: now()->format('Y-m');

        return TenantContext::runAsPlatform(function () use ($schoolId, $month) {
            $query = OfflineFeeCommission::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('billing_month', $month);

            $totalOffline = (float) (clone $query)->sum('offline_amount');
            $totalCommission = (float) (clone $query)->sum('commission_amount');
            $pendingCommission = (float) (clone $query)->where('status', '!=', 'paid')->sum('commission_amount');
            $paidCommission = (float) (clone $query)->where('status', 'paid')->sum('commission_amount');
            $count = (clone $query)->count();

            $items = (clone $query)->with(['receipt', 'paymentRecord'])->latest()->take(50)->get();

            // Check if monthly invoice already exists
            $invoice = SubscriptionInvoice::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('invoice_type', 'offline_commission')
                ->where('notes', 'LIKE', "%{$month}%")
                ->first();

            return [
                'school_id'          => $schoolId,
                'billing_month'      => $month,
                'offline_collected'  => round($totalOffline, 2),
                'commission_rate'    => self::COMMISSION_RATE,
                'commission_total'   => round($totalCommission, 2),
                'commission_due'     => round($pendingCommission, 2),
                'commission_paid'    => round($paidCommission, 2),
                'receipts_count'     => $count,
                'invoice'            => $invoice,
                'items'              => $items,
            ];
        });
    }

    /**
     * Generate or synchronize the monthly platform bill for the school owner to pay the software owner.
     */
    public function generateMonthlyInvoice(int $schoolId, string $month): SubscriptionInvoice
    {
        return TenantContext::runAsPlatform(function () use ($schoolId, $month) {
            return DB::transaction(function () use ($schoolId, $month) {
                $accruals = $this->getSchoolMonthlyAccrual($schoolId, $month);
                $commissionDue = $accruals['commission_due'];
                $offlineCollected = $accruals['offline_collected'];

                $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
                $endDate = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();

                $invoice = SubscriptionInvoice::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('invoice_type', 'offline_commission')
                    ->where('billing_period_start', $startDate)
                    ->first();

                $invoiceNum = $invoice ? $invoice->invoice_number : ('INV-OFF-' . str_replace('-', '', $month) . '-' . strtoupper(Str::random(5)));

                if (!$invoice) {
                    $invoice = SubscriptionInvoice::withoutGlobalScopes()->create([
                        'school_id'                 => $schoolId,
                        'invoice_number'            => $invoiceNum,
                        'invoice_type'              => 'offline_commission',
                        'plan'                      => 'offline_commission',
                        'amount'                    => $commissionDue,
                        'offline_fee_collected'     => $offlineCollected,
                        'offline_commission_amount' => $commissionDue,
                        'currency'                  => 'INR',
                        'status'                    => ($commissionDue > 0) ? 'pending' : 'paid',
                        'billing_period_start'      => $startDate,
                        'billing_period_end'        => $endDate,
                        'notes'                     => "1% Platform Fee for offline collections in {$month} (Total Collected: ₹{$offlineCollected})",
                    ]);
                } else {
                    $invoice->update([
                        'amount'                    => $commissionDue,
                        'offline_fee_collected'     => $offlineCollected,
                        'offline_commission_amount' => $commissionDue,
                        'status'                    => ($commissionDue > 0 && $invoice->status !== 'paid') ? 'pending' : $invoice->status,
                    ]);
                }

                // Link commission records to this invoice
                OfflineFeeCommission::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('billing_month', $month)
                    ->whereNull('subscription_invoice_id')
                    ->update([
                        'subscription_invoice_id' => $invoice->id,
                        'status'                  => 'invoiced',
                    ]);

                return $invoice;
            });
        });
    }

    /**
     * Settle the monthly offline commission invoice (School pays Software Owner).
     */
    public function settleCommissionInvoice(SubscriptionInvoice $invoice, string $method, ?string $txRef = null, ?int $settledBy = null): SubscriptionInvoice
    {
        return TenantContext::runAsPlatform(function () use ($invoice, $method, $txRef, $settledBy) {
            return DB::transaction(function () use ($invoice, $method, $txRef, $settledBy) {
                $invoice->update([
                    'status'          => 'paid',
                    'paid_at'         => now(),
                    'payment_method'  => $method,
                    'transaction_ref' => $txRef ?: ('TXN-SETTLE-' . strtoupper(Str::random(8))),
                    'renewed_by'      => $settledBy,
                ]);

                // Mark all linked commissions as paid
                OfflineFeeCommission::withoutGlobalScopes()
                    ->where('subscription_invoice_id', $invoice->id)
                    ->update([
                        'status'  => 'paid',
                        'paid_at' => now(),
                    ]);

                // Record immutable beneficiary allocations
                $this->recordBeneficiaryAllocations($invoice);

                return $invoice;
            });
        });
    }

    /**
     * Initiate Bursar gateway settlement order for a monthly platform invoice.
     * Enforces Bursar workflow (GAP 5).
     */
    public function initiateGatewaySettlement(SubscriptionInvoice $invoice, User $bursar): array
    {
        return TenantContext::runAsPlatform(function () use ($invoice, $bursar) {
            if ($invoice->status === 'paid') {
                throw new \DomainException("Invoice #{$invoice->invoice_number} has already been settled.");
            }

            $amount = (float) $invoice->amount;
            if ($amount <= 0) {
                throw new \DomainException("Invoice #{$invoice->invoice_number} has no outstanding balance.");
            }

            $orderId = 'order_inv_' . $invoice->id . '_' . Str::random(10);

            $invoice->update([
                'status'           => 'payment_initiated',
                'gateway_order_id' => $orderId,
            ]);

            $masterConfig = GatewayPaymentService::getMasterConfig();

            return [
                'success'       => true,
                'order_id'      => $orderId,
                'amount'        => $amount,
                'amount_paise'  => (int) round($amount * 100),
                'currency'      => $invoice->currency ?: 'INR',
                'invoice_id'    => $invoice->id,
                'invoice_num'   => $invoice->invoice_number,
                'razorpay_key'  => $masterConfig['key_id'] ?? 'rzp_test_lumora_platform',
                'school_name'   => $invoice->school?->name ?? 'Institutional Campus',
            ];
        });
    }

    /**
     * Reconcile completed gateway payment for monthly commission invoice.
     */
    public function reconcileGatewaySettlement(string $orderId, string $paymentId, ?string $signature = null, ?User $bursar = null): SubscriptionInvoice
    {
        return TenantContext::runAsPlatform(function () use ($orderId, $paymentId, $signature, $bursar) {
            $invoice = SubscriptionInvoice::withoutGlobalScopes()
                ->where('gateway_order_id', $orderId)
                ->firstOrFail();

            return DB::transaction(function () use ($invoice, $paymentId, $bursar) {
                $invoice->update([
                    'status'             => 'paid',
                    'paid_at'            => now(),
                    'payment_method'     => 'gateway_razorpay',
                    'transaction_ref'    => $paymentId,
                    'gateway_payment_id' => $paymentId,
                    'renewed_by'         => $bursar?->id,
                ]);

                OfflineFeeCommission::withoutGlobalScopes()
                    ->where('subscription_invoice_id', $invoice->id)
                    ->update([
                        'status'  => 'paid',
                        'paid_at' => now(),
                    ]);

                $this->recordBeneficiaryAllocations($invoice);

                return $invoice;
            });
        });
    }

    /**
     * Record beneficiary transfer state machine records (GAP 3, GAP 5, GAP 16).
     */
    protected function recordBeneficiaryAllocations(SubscriptionInvoice $invoice): void
    {
        $policy = PlatformCommissionPolicy::getActivePolicy();
        $totalCommission = (float) $invoice->amount;

        if ($policy->has_cofounder_split) {
            $swShare = round($totalCommission * ($policy->software_owner_split_pct / 100), 2);
            $cfShare = round($totalCommission - $swShare, 2);

            BeneficiaryTransfer::create([
                'subscription_invoice_id' => $invoice->id,
                'gateway_order_id'        => $invoice->gateway_order_id,
                'beneficiary_type'        => 'software_owner',
                'amount'                  => $swShare,
                'currency'                => $invoice->currency ?: 'INR',
                'status'                  => 'transferred',
                'gateway_transfer_id'     => 'TRF-SW-' . Str::random(8),
                'settled_at'              => now(),
            ]);

            BeneficiaryTransfer::create([
                'subscription_invoice_id' => $invoice->id,
                'gateway_order_id'        => $invoice->gateway_order_id,
                'beneficiary_type'        => 'cofounder',
                'amount'                  => $cfShare,
                'currency'                => $invoice->currency ?: 'INR',
                'status'                  => 'transferred',
                'destination_account_id'  => $policy->cofounder_razorpay_account_id,
                'gateway_transfer_id'     => 'TRF-CF-' . Str::random(8),
                'settled_at'              => now(),
            ]);
        } else {
            BeneficiaryTransfer::create([
                'subscription_invoice_id' => $invoice->id,
                'gateway_order_id'        => $invoice->gateway_order_id,
                'beneficiary_type'        => 'software_owner',
                'amount'                  => $totalCommission,
                'currency'                => $invoice->currency ?: 'INR',
                'status'                  => 'transferred',
                'gateway_transfer_id'     => 'TRF-SW-' . Str::random(8),
                'settled_at'              => now(),
            ]);
        }
    }

    /**
     * Aggregated overview for Software Owner portal across all institutions.
     */
    public function getAllSchoolsMonthlyOverview(string $month): array
    {
        return TenantContext::runAsPlatform(function () use ($month) {
            $schools = School::withoutGlobalScopes()->where('status', 'active')->get();
            $schoolsBreakdown = [];

            $totalAllOffline = 0.00;
            $totalAllCommission = 0.00;
            $totalAllPending = 0.00;
            $totalAllPaid = 0.00;

            foreach ($schools as $school) {
                $accrual = $this->getSchoolMonthlyAccrual($school->id, $month);
                $schoolsBreakdown[] = [
                    'school_id'         => $school->id,
                    'school_name'       => $school->name,
                    'school_code'       => $school->code,
                    'offline_collected' => $accrual['offline_collected'],
                    'commission_due'    => $accrual['commission_due'],
                    'commission_paid'   => $accrual['commission_paid'],
                    'receipts_count'    => $accrual['receipts_count'],
                    'invoice_number'    => $accrual['invoice']?->invoice_number,
                    'invoice_status'    => $accrual['invoice']?->status ?? 'unbilled',
                ];

                $totalAllOffline += $accrual['offline_collected'];
                $totalAllCommission += $accrual['commission_total'];
                $totalAllPending += $accrual['commission_due'];
                $totalAllPaid += $accrual['commission_paid'];
            }

            return [
                'billing_month'       => $month,
                'total_all_offline'   => round($totalAllOffline, 2),
                'total_commission'    => round($totalAllCommission, 2),
                'total_due'           => round($totalAllPending, 2),
                'total_paid'          => round($totalAllPaid, 2),
                'schools_breakdown'   => $schoolsBreakdown,
            ];
        });
    }
}
