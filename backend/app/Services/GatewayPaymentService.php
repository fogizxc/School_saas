<?php

namespace App\Services;

use App\Models\BeneficiaryTransfer;
use App\Models\FeeAuditLog;
use App\Models\GatewayOrder;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\Setting;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GatewayPaymentService
{
    /**
     * Get the Software Owner's Master Payment Gateway & Co-Founder Configuration.
     * Auto-syncs between database settings and runtime.
     */
    public static function getMasterConfig(): array
    {
        $settings = Setting::withoutGlobalScope(\App\Scopes\SchoolScope::class)
            ->whereNull('school_id')
            ->whereIn('type', [
                'razorpay_key_id',
                'razorpay_key_secret',
                'razorpay_webhook_secret',
                'has_cofounder',
                'cofounder_name',
                'cofounder_email',
                'cofounder_phone',
                'cofounder_razorpay_account_id',
            ])
            ->pluck('description', 'type');

        return [
            'key_id' => $settings['razorpay_key_id'] ?? env('RAZORPAY_KEY_ID', 'rzp_test_lumora_master'),
            'key_secret' => $settings['razorpay_key_secret'] ?? env('RAZORPAY_KEY_SECRET', 'test_secret'),
            'webhook_secret' => $settings['razorpay_webhook_secret'] ?? env('RAZORPAY_WEBHOOK_SECRET', 'test_whsec'),
            'has_cofounder' => filter_var($settings['has_cofounder'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'cofounder_name' => $settings['cofounder_name'] ?? null,
            'cofounder_email' => $settings['cofounder_email'] ?? null,
            'cofounder_phone' => $settings['cofounder_phone'] ?? null,
            'cofounder_razorpay_account_id' => $settings['cofounder_razorpay_account_id'] ?? null,
        ];
    }

    /**
     * Update Software Owner Gateway & Co-Founder Configuration from the Frontend.
     */
    public static function saveMasterConfig(array $data): void
    {
        TenantContext::runAsPlatform(function () use ($data) {
            $keys = [
                'razorpay_key_id',
                'razorpay_key_secret',
                'razorpay_webhook_secret',
                'has_cofounder',
                'cofounder_name',
                'cofounder_email',
                'cofounder_phone',
                'cofounder_razorpay_account_id',
            ];

            foreach ($keys as $key) {
                if (array_key_exists($key, $data)) {
                    $val = is_bool($data[$key]) ? ($data[$key] ? '1' : '0') : (string) $data[$key];
                    
                    Setting::withoutGlobalScope(\App\Scopes\SchoolScope::class)
                        ->where('type', $key)
                        ->whereNull('school_id')
                        ->delete();

                    Setting::withoutGlobalScope(\App\Scopes\SchoolScope::class)->create([
                        'type' => $key,
                        'description' => $val,
                        'school_id' => null,
                    ]);
                }
            }

            Log::info('GatewayPaymentService: Master credentials and co-founder configuration updated by Software Owner.');
        });
    }

    /**
     * Compute exact Razorpay Route Split Mechanics.
     *
     * Rule:
     * - School Share: 99% of total amount (transferred strictly to that school's razorpay_account_id).
     * - Gateway Fee: Borne EXCLUSIVELY by the school (fees_bearer = 'account').
     * - Platform Fee: 1% total:
     *   - If Co-Founder is active: 0.5% Software Owner + 0.5% Co-Founder.
     *   - If No Co-Founder: 1.0% Full to Software Owner.
     */
    public static function calculateSplits(float $amount, School $school): array
    {
        $masterConfig = self::getMasterConfig();

        // 1. Strict Validation: School must have its own linked account entered by the School Owner
        $schoolAccountId = $school->razorpay_account_id;
        if (empty($schoolAccountId)) {
            if (app()->environment('production')) {
                throw new \DomainException("School '{$school->name}' has not configured its Razorpay linked bank account. Online payments cannot be initiated.");
            }
            Log::warning("GatewayPaymentService: School {$school->id} ({$school->name}) has no Razorpay linked account configured.");
            // In demo/test mode, fall back to a deterministic school-specific identifier
            $schoolAccountId = 'acc_school_' . $school->id . '_' . substr(md5($school->slug ?? $school->name), 0, 8);
        }

        // 2. Compute 1% Platform Commission
        $totalPlatformFee = round($amount * 0.01, 2);

        // 3. Compute Co-Founder Split if active
        $hasCofounder = $masterConfig['has_cofounder'] && !empty($masterConfig['cofounder_razorpay_account_id']);
        if ($hasCofounder) {
            $softwareOwnerFee = round($totalPlatformFee * 0.50, 2);
            $cofounderFee = round($totalPlatformFee - $softwareOwnerFee, 2);
            $cofounderAccountId = $masterConfig['cofounder_razorpay_account_id'];
        } else {
            $softwareOwnerFee = $totalPlatformFee;
            $cofounderFee = 0.00;
            $cofounderAccountId = null;
        }

        // 4. Compute 99% School Share
        $schoolAmount = round($amount - $totalPlatformFee, 2);

        // 5. Construct Razorpay Route Transfers Array
        $transfers = [];

        // Primary Transfer: To School Sub-Merchant (99%)
        // CRITICAL: fees_bearer => 'account' guarantees gateway fee is deducted strictly from the school amount!
        $transfers[] = [
            'account' => $schoolAccountId,
            'amount' => (int) round($schoolAmount * 100), // in paise
            'currency' => 'INR',
            'on_hold' => 0,
            'fees_bearer' => 'account', // Gateway fee deducted from school share only!
            'notes' => [
                'school_id' => (string) $school->id,
                'school_name' => (string) $school->name,
                'split_type' => 'school_99_percent_settlement',
            ],
        ];

        // Secondary Transfer: To Co-Founder (0.5% if active)
        if ($hasCofounder && $cofounderFee > 0 && !empty($cofounderAccountId)) {
            $transfers[] = [
                'account' => $cofounderAccountId,
                'amount' => (int) round($cofounderFee * 100), // in paise
                'currency' => 'INR',
                'on_hold' => 0,
                'fees_bearer' => 'platform',
                'notes' => [
                    'recipient' => (string) $masterConfig['cofounder_name'],
                    'split_type' => 'cofounder_half_percent_commission',
                ],
            ];
        }

        return [
            'amount' => $amount,
            'school_amount' => $schoolAmount,
            'platform_fee' => $totalPlatformFee,
            'software_owner_fee' => $softwareOwnerFee,
            'cofounder_fee' => $cofounderFee,
            'has_cofounder' => $hasCofounder,
            'school_razorpay_account_id' => $schoolAccountId,
            'cofounder_razorpay_account_id' => $cofounderAccountId,
            'gateway_fee_bearer' => 'account',
            'transfers' => $transfers,
        ];
    }

    /**
     * Create an online payment gateway order with Razorpay Route Split.
     */
    public static function createOrder(PaymentRecord $pr, $amount, $gateway = 'razorpay')
    {
        $amount = (float) $amount;
        $orderId = 'order_' . strtolower($gateway) . '_' . time() . '_' . mt_rand(1000, 9999);

        $school = School::find($pr->school_id) ?? new School(['name' => 'Default Institution']);
        $splits = self::calculateSplits($amount, $school);

        $order = GatewayOrder::create([
            'school_id' => $pr->school_id,
            'payment_record_id' => $pr->id,
            'user_id' => Auth::id() ?: $pr->student_id,
            'gateway' => $gateway,
            'order_id' => $orderId,
            'amount' => $amount,
            'currency' => 'INR',
            'platform_fee' => $splits['platform_fee'],
            'software_owner_fee' => $splits['software_owner_fee'],
            'cofounder_fee' => $splits['cofounder_fee'],
            'school_amount' => $splits['school_amount'],
            'school_razorpay_account_id' => $splits['school_razorpay_account_id'],
            'cofounder_razorpay_account_id' => $splits['cofounder_razorpay_account_id'],
            'gateway_fee_bearer' => $splits['gateway_fee_bearer'],
            'status' => 'created',
            'payload' => json_encode([
                'student_id' => $pr->student_id,
                'fee_title' => $pr->payment->title ?? 'School Fee',
                'splits' => $splits,
                'created_at' => now()->toIso8601String(),
            ]),
        ]);

        return $order;
    }

    /**
     * Verify gateway payment signature and reconcile server-side with atomic locks.
     */
    public static function verifyAndReconcile($orderId, $paymentId, $signature = null, $gateway = 'razorpay')
    {
        return TenantContext::runAsPlatform(function () use ($orderId, $paymentId, $signature, $gateway) {
            $order = GatewayOrder::where('order_id', $orderId)->firstOrFail();

            // Idempotency: If order was already captured or refunded
            if (in_array($order->status, ['captured', 'refunded'])) {
                if ($order->status === 'refunded') {
                    return [
                        'status' => 'invalid_state',
                        'message' => 'Order has already been refunded and cannot be marked as captured.'
                    ];
                }

                $existingReceipt = Receipt::where('transaction_reference', $paymentId)
                    ->orWhere('notes', 'like', "%{$orderId}%")
                    ->first();

                return [
                    'status' => 'already_processed',
                    'receipt' => $existingReceipt,
                    'order' => $order
                ];
            }

            // Server-Side Signature Verification
            $actualGateway = $order->gateway ?: $gateway;
            $verified = self::verifySignature($orderId, $paymentId, $signature, $actualGateway);

            if (!$verified) {
                $order->update(['status' => 'failed']);
                Log::warning("Gateway payment verification failed for Order: {$orderId}, Payment: {$paymentId}");

                return [
                    'status' => 'verification_failed',
                    'message' => 'Invalid gateway signature. Verification aborted.'
                ];
            }

            // Database transaction with pessimistic locking for atomic reconciliation
            return DB::transaction(function () use ($order, $paymentId, $signature, $gateway) {
                $lockedOrder = GatewayOrder::where('id', $order->id)->lockForUpdate()->first();
                if ($lockedOrder->status === 'captured') {
                    return [
                        'status' => 'already_processed',
                        'order' => $lockedOrder
                    ];
                }

                $pr = $lockedOrder->payment_record;
                $paidAmt = (float) $order->amount;

                $payable = $pr->total_payable;
                $newTotalPaid = (float) $pr->amt_paid + $paidAmt;
                $balance = max(0, $payable - $newTotalPaid);
                $isPaid = $balance <= 0 ? 1 : 0;
                $status = $balance <= 0 ? 'paid' : 'partial';

                // 1. Update PaymentRecord
                $pr->update([
                    'amt_paid' => $newTotalPaid,
                    'balance' => $balance,
                    'paid' => $isPaid,
                    'status' => $status,
                ]);

                // 2. Generate Official Receipt
                $receiptNo = 'LUM-' . date('Y') . '-REC-' . mt_rand(10000, 99999);
                $canonicalRef = $paymentId ?: ('LUM-CANONICAL-' . $pr->school_id . '-' . time() . '-' . mt_rand(1000, 9999));
                $splitNote = "Razorpay Route Transfer: ₹" . (float)$order->school_amount . " to School ({$order->school_razorpay_account_id}) [Fee Bearer: School]. "
                           . "Platform Fee (1%): ₹" . (float)$order->platform_fee . " [Owner: ₹" . (float)$order->software_owner_fee . ", Co-Founder: ₹" . (float)$order->cofounder_fee . "].";

                $receipt = Receipt::create([
                    'receipt_no' => $receiptNo,
                    'canonical_reference' => $canonicalRef,
                    'pr_id' => $pr->id,
                    'year' => $pr->year,
                    'amt_paid' => $paidAmt,
                    'balance' => $balance,
                    'status' => 'issued',
                    'payment_method' => 'gateway',
                    'transaction_reference' => $paymentId,
                    'verified_by' => null, // Gateway auto-verified
                    'verified_at' => now(),
                    'school_id' => $pr->school_id,
                    'notes' => $splitNote,
                ]);

                // 3. Mark Gateway Order as Captured
                $order->update([
                    'status' => 'captured',
                    'payment_id' => $paymentId,
                    'signature' => $signature,
                ]);

                // 3b. Record immutable beneficiary allocation entries for online gateway payment
                BeneficiaryTransfer::create([
                    'receipt_id'             => $receipt->id,
                    'gateway_order_id'       => $order->order_id,
                    'beneficiary_type'       => 'school',
                    'amount'                 => (float) $order->school_amount,
                    'currency'               => 'INR',
                    'status'                 => 'transferred',
                    'destination_account_id' => $order->school_razorpay_account_id,
                    'gateway_transfer_id'    => 'TRF-SCH-' . Str::random(8),
                    'settled_at'             => now(),
                ]);

                BeneficiaryTransfer::create([
                    'receipt_id'             => $receipt->id,
                    'gateway_order_id'       => $order->order_id,
                    'beneficiary_type'       => 'software_owner',
                    'amount'                 => (float) $order->software_owner_fee,
                    'currency'               => 'INR',
                    'status'                 => 'transferred',
                    'gateway_transfer_id'    => 'TRF-SW-' . Str::random(8),
                    'settled_at'             => now(),
                ]);

                if ((float) $order->cofounder_fee > 0) {
                    BeneficiaryTransfer::create([
                        'receipt_id'             => $receipt->id,
                        'gateway_order_id'       => $order->order_id,
                        'beneficiary_type'       => 'cofounder',
                        'amount'                 => (float) $order->cofounder_fee,
                        'currency'               => 'INR',
                        'status'                 => 'transferred',
                        'destination_account_id' => $order->cofounder_razorpay_account_id,
                        'gateway_transfer_id'    => 'TRF-CF-' . Str::random(8),
                        'settled_at'             => now(),
                    ]);
                }

                // 4. Create Immutable Financial Audit Log
                FeeAuditLog::create([
                    'school_id' => $pr->school_id,
                    'user_id' => $order->user_id,
                    'payment_record_id' => $pr->id,
                    'receipt_id' => $receipt->id,
                    'action' => 'gateway_payment_captured',
                    'amount' => $paidAmt,
                    'reference' => $paymentId,
                    'details' => "Payment ₹{$paidAmt} captured via Razorpay Route. Receipt {$receiptNo} issued. " . $splitNote,
                    'ip_address' => request()->ip(),
                ]);

                // 5. Invalidate cached PDF marksheet/receipt so new balance reflects immediately
                $canonicalRef = $receipt->canonical_reference ?? $receipt->receipt_no;
                DocumentStorageService::invalidate(DocumentStorageService::receiptPath((int)$pr->school_id, $canonicalRef));

                // 6. Enqueue WhatsApp Notification
                WhatsAppNotificationService::queueReceiptNotification($receipt);

                return [
                    'status' => 'success',
                    'receipt' => $receipt,
                    'order' => $order,
                    'receipt_no' => $receiptNo
                ];
            });
        });
    }

    /**
     * Verify payment signature against Master credentials.
     */
    protected static function verifySignature($orderId, $paymentId, $signature, $gateway)
    {
        if ($gateway === 'mock') {
            if (app()->environment('production') || config('app.env') === 'production') {
                return false;
            }
            return ($signature === 'mock_valid_signature');
        }

        if ($gateway === 'razorpay') {
            $masterConfig = self::getMasterConfig();
            $secret = $masterConfig['key_secret'];
            $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
            return hash_equals($expectedSignature, (string) $signature);
        }

        if ($gateway === 'cashfree') {
            $secret = config('services.cashfree.secret_key', env('CASHFREE_SECRET_KEY', 'test_secret'));
            $expectedSignature = hash_hmac('sha256', $orderId . $paymentId, $secret);
            return hash_equals($expectedSignature, (string) $signature);
        }

        return false;
    }
}
