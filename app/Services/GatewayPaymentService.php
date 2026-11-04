<?php

namespace App\Services;

use App\Models\FeeAuditLog;
use App\Models\GatewayOrder;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GatewayPaymentService
{
    /**
     * Create an online payment gateway order (Razorpay / Cashfree / Mock).
     */
    public static function createOrder(PaymentRecord $pr, $amount, $gateway = 'razorpay')
    {
        $amount = (float) $amount;
        $orderId = 'order_' . strtolower($gateway) . '_' . time() . '_' . mt_rand(1000, 9999);

        // Proposed marketplace split: 1% Lumora platform fee, 99% school share
        $platformFee = round($amount * 0.01, 2);
        $schoolAmount = round($amount - $platformFee, 2);

        $order = GatewayOrder::create([
            'school_id' => $pr->school_id,
            'payment_record_id' => $pr->id,
            'user_id' => Auth::id() ?: $pr->student_id,
            'gateway' => $gateway,
            'order_id' => $orderId,
            'amount' => $amount,
            'currency' => 'INR',
            'platform_fee' => $platformFee,
            'school_amount' => $schoolAmount,
            'status' => 'created',
            'payload' => json_encode([
                'student_id' => $pr->student_id,
                'fee_title' => $pr->payment->title ?? 'School Fee',
                'created_at' => now()->toIso8601String(),
            ]),
        ]);

        return $order;
    }

    /**
     * Verify gateway payment signature and reconcile server-side.
     */
    public static function verifyAndReconcile($orderId, $paymentId, $signature = null, $gateway = 'razorpay')
    {
        $order = GatewayOrder::where('order_id', $orderId)->firstOrFail();

        // Idempotency: If order was already captured, return the existing receipt
        if ($order->status === 'captured') {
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
        $verified = self::verifySignature($orderId, $paymentId, $signature, $gateway);

        if (!$verified) {
            $order->update(['status' => 'failed']);
            Log::warning("Gateway payment verification failed for Order: {$orderId}, Payment: {$paymentId}");

            return [
                'status' => 'verification_failed',
                'message' => 'Invalid gateway signature. Verification aborted.'
            ];
        }

        // Database transaction for atomic reconciliation
        return DB::transaction(function () use ($order, $paymentId, $signature, $gateway) {
            $pr = $order->payment_record;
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
            $receipt = Receipt::create([
                'receipt_no' => $receiptNo,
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
                'notes' => strtoupper($gateway) . " online checkout (Order: {$order->order_id} | 1% Platform Fee: ₹{$order->platform_fee} | School Settlement: ₹{$order->school_amount})"
            ]);

            // 3. Mark Gateway Order as Captured
            $order->update([
                'status' => 'captured',
                'payment_id' => $paymentId,
                'signature' => $signature,
            ]);

            // 4. Create Immutable Financial Audit Log
            FeeAuditLog::create([
                'school_id' => $pr->school_id,
                'user_id' => $order->user_id,
                'payment_record_id' => $pr->id,
                'receipt_id' => $receipt->id,
                'action' => 'gateway_payment_captured',
                'amount' => $paidAmt,
                'reference' => $paymentId,
                'details' => strtoupper($gateway) . " payment of ₹{$paidAmt} captured server-side. Receipt {$receiptNo} issued. Platform Commission (1%): ₹{$order->platform_fee}.",
                'ip_address' => request()->ip(),
            ]);

            // 5. Enqueue WhatsApp Notification
            WhatsAppNotificationService::queueReceiptNotification($receipt);

            return [
                'status' => 'success',
                'receipt' => $receipt,
                'order' => $order,
                'receipt_no' => $receiptNo
            ];
        });
    }

    /**
     * Verify payment signature
     */
    protected static function verifySignature($orderId, $paymentId, $signature, $gateway)
    {
        if ($gateway === 'mock') {
            // Mock gateway is strictly disabled in production environments
            if (config('app.env') === 'production') {
                return false;
            }
            return ($signature === 'mock_valid_signature' || config('app.env') === 'testing');
        }

        if ($gateway === 'razorpay') {
            $secret = config('services.razorpay.key_secret', env('RAZORPAY_KEY_SECRET', 'test_secret'));
            $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
            return hash_equals($expectedSignature, (string) $signature);
        }

        if ($gateway === 'cashfree') {
            // Cashfree signature verification algorithm
            $secret = config('services.cashfree.secret_key', env('CASHFREE_SECRET_KEY', 'test_secret'));
            $expectedSignature = hash_hmac('sha256', $orderId . $paymentId, $secret);
            return hash_equals($expectedSignature, (string) $signature);
        }

        return false;
    }
}
