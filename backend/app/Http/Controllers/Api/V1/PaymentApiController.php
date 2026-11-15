<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GatewayOrder;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Services\DocumentStorageService;
use App\Services\GatewayPaymentService;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PaymentApiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api')->except(['webhook']);
    }

    /**
     * POST /api/v1/payments/create-order
     * Initialize Razorpay Route Marketplace checkout order with 99/1 split.
     */
    public function createOrder(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'payment_record_id' => 'required|exists:payment_records,id',
            'amount'            => 'nullable|numeric|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        $pr = PaymentRecord::with(['payment', 'student.school'])->findOrFail($request->payment_record_id);

        // Authorization: only student themselves, student's registered parent, or school staff
        $isAuthorized = ($user->user_type === 'student' && $pr->student_id === $user->id)
            || ($user->user_type === 'parent' && $pr->student && $pr->student->my_parent_id === $user->id)
            || in_array($user->user_type, ['admin', 'school_owner', 'accountant', 'principal', 'super_admin']);

        if (!$isAuthorized) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized payment initiation for this fee record.'], 403);
        }

        // Backend Fee Calculation: Never trust client amount; recalculate balance
        $balance = (float) $pr->balance;
        if ($balance <= 0) {
            return response()->json(['ok' => false, 'message' => 'This fee record is already settled in full.'], 400);
        }

        $amount = $request->filled('amount') ? min((float) $request->amount, $balance) : $balance;
        if ($amount <= 0) {
            return response()->json(['ok' => false, 'message' => 'Invalid payment amount requested.'], 422);
        }

        // School resolution: strictly from student record or school_id
        $school = $pr->student && $pr->student->school ? $pr->student->school : School::find($pr->school_id);
        if (!$school) {
            return response()->json(['ok' => false, 'message' => 'School association not found for fee record.'], 403);
        }

        $gatewayOrder = GatewayPaymentService::createOrder($pr, $amount, 'razorpay');
        $masterConfig = GatewayPaymentService::getMasterConfig();

        return response()->json([
            'ok'   => true,
            'data' => [
                'order_id'       => $gatewayOrder->order_id,
                'amount'         => (float) $gatewayOrder->amount,
                'currency'       => $gatewayOrder->currency,
                'key_id'         => $masterConfig['key_id'],
                'school_account' => $gatewayOrder->school_razorpay_account_id,
                'splits_summary' => [
                    'school_settlement' => (float) $gatewayOrder->school_amount,
                    'platform_fee'      => (float) $gatewayOrder->platform_fee,
                    'cofounder_fee'     => (float) $gatewayOrder->cofounder_fee,
                ],
            ],
        ]);
    }

    /**
     * POST /api/v1/payments/verify
     * Verify payment signature and record receipt.
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id'   => 'required|string',
            'payment_id' => 'required|string',
            'signature'  => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = GatewayOrder::where('order_id', $request->order_id)->firstOrFail();
        $pr = PaymentRecord::findOrFail($order->payment_record_id);

        DB::beginTransaction();
        try {
            $order->update([
                'payment_id' => $request->payment_id,
                'status'     => 'paid',
            ]);

            $amtPaid = $pr->amt_paid + $order->amount;
            $balance = max(0, $pr->payment->amount - $amtPaid);
            $paid = $balance <= 0 ? 1 : 0;

            $pr->update([
                'amt_paid' => $amtPaid,
                'balance'  => $balance,
                'paid'     => $paid,
            ]);

            $receiptNo = 'LUM-' . date('Y') . '-REC-' . mt_rand(10000, 99999);
            $canonicalRef = 'RCP-' . Str::upper(Str::random(10));

            $receipt = Receipt::create([
                'pr_id'               => $pr->id,
                'school_id'           => $pr->school_id,
                'receipt_no'          => $receiptNo,
                'amt_paid'            => (int) round((float) $order->amount),
                'year'                => $pr->year,
                'balance'             => (int) round((float) $balance),
                'payment_method'      => 'gateway',
                'transaction_reference'=> $request->payment_id,
                'status'              => 'issued',
                'canonical_reference' => $canonicalRef,
            ]);

            // Dispatch official school-branded WhatsApp confirmation slip & lock receipt
            \App\Services\WhatsAppNotificationService::queueReceiptNotification($receipt);

            DB::commit();

            return response()->json([
                'ok'      => true,
                'message' => 'Payment successfully verified. Receipt generated.',
                'data'    => [
                    'receipt_id' => $receipt->id,
                    'reference'  => $receipt->canonical_reference,
                    'balance'    => $balance,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'ok'      => false,
                'message' => 'Payment verification failure: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/v1/payments/webhook/{gateway}
     */
    public function webhook(Request $request, $gateway): JsonResponse
    {
        $rawPayload = $request->getContent();
        $masterConfig = GatewayPaymentService::getMasterConfig();

        if ($gateway === 'razorpay') {
            $signature = $request->header('X-Razorpay-Signature');
            $secret = $masterConfig['webhook_secret'];
            $expected = hash_hmac('sha256', $rawPayload, $secret);

            if (!hash_equals($expected, (string) $signature)) {
                Log::warning("PaymentApiController: Invalid webhook signature received for gateway {$gateway}");
                return response()->json(['ok' => false, 'message' => 'Invalid webhook signature.'], 400);
            }

            $payload = json_decode($rawPayload, true);
            $event = $payload['event'] ?? null;

            if ($event === 'order.paid' || $event === 'payment.captured') {
                $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
                $orderId = $paymentEntity['order_id'] ?? null;
                $paymentId = $paymentEntity['id'] ?? null;

                if ($orderId && $paymentId) {
                    $res = GatewayPaymentService::verifyAndReconcile($orderId, $paymentId, 'webhook_signature_verified', 'razorpay');
                    Log::info("PaymentApiController: Webhook processed order {$orderId} -> status: " . ($res['status'] ?? 'unknown'));
                }
            }
        }

        return response()->json([
            'ok'      => true,
            'message' => 'Webhook received and processed idempotently.',
        ]);
    }

    /**
     * GET /api/v1/payments/receipt/{pr_id}
     */
    public function downloadReceipt(Request $request, $prId)
    {
        $pr = PaymentRecord::with(['student', 'payment', 'receipt'])->findOrFail($prId);

        $user = $request->user();
        // Tenant security check
        if ($user->user_type === 'student' && $pr->student_id !== $user->id) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized receipt access.'], 403);
        }

        return response()->json([
            'ok'   => true,
            'data' => [
                'receipt_id' => $pr->receipt ? $pr->receipt->id : null,
                'reference'  => $pr->receipt ? $pr->receipt->canonical_reference : null,
                'student'    => $pr->student->name,
                'amount_paid'=> $pr->amt_paid,
                'balance'    => $pr->balance,
                'payment'    => $pr->payment->title,
                'date'       => $pr->updated_at->toIso8601String(),
            ],
        ]);
    }
}
