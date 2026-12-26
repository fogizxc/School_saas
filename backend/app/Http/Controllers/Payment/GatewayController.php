<?php

namespace App\Http\Controllers\Payment;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\GatewayOrder;
use App\Models\PaymentRecord;
use App\Services\GatewayPaymentService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GatewayController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['webhook']);
    }

    /**
     * Show Gateway Checkout Page / Modal
     */
    public function checkout(Request $request, $pr_id)
    {
        $request->validate([
            'amount' => 'nullable|numeric|min:1',
            'gateway' => 'nullable|in:razorpay,cashfree,mock',
        ]);

        $id = is_numeric($pr_id) ? $pr_id : Qs::decodeHash($pr_id);
        $pr = PaymentRecord::with(['payment', 'student.school'])->findOrFail($id);

        // Multi-tenant and role ownership check
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Unauthorized payment checkout.');
        }

        $allowedRoles = ['student', 'parent', 'admin', 'school_owner', 'accountant', 'principal', 'super_admin'];
        if (!in_array($user->user_type, $allowedRoles, true)) {
            abort(403, 'SECURITY VIOLATION: Unauthorized role for fee checkout.');
        }

        if (!Qs::userIsSuperAdmin() && (!$user->school_id || !$pr->school_id || (int) $pr->school_id !== (int) $user->school_id)) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        if ($user->user_type === 'student' && (int) $pr->student_id !== (int) $user->id) {
            abort(403, 'SECURITY VIOLATION: Unauthorized checkout access to another student record.');
        }

        if ($user->user_type === 'parent' && !Qs::userIsMyChild($pr->student_id, $user->id)) {
            abort(403, 'SECURITY VIOLATION: Unauthorized checkout access.');
        }

        $balance = $pr->balance !== null ? (float) $pr->balance : (float) ($pr->payment->amount ?? 0);
        if ($balance <= 0) {
            return redirect()->back()->with('flash_info', 'This fee invoice has already been paid in full.');
        }

        $requestedAmount = $request->filled('amount') ? (float) $request->get('amount') : $balance;
        $amount = min(max(1.0, $requestedAmount), $balance);
        $gateway = $request->get('gateway', 'razorpay');

        if (in_array($gateway, ['mock', 'cashfree'], true) && app()->environment('production')) {
            abort(403, 'Requested payment gateway mode is disabled in production.');
        }

        try {
            $order = GatewayPaymentService::createOrder($pr, $amount, $gateway);
        } catch (DomainException $e) {
            return redirect()->back()->with('flash_danger', $e->getMessage());
        }

        $masterConfig = GatewayPaymentService::getMasterConfig();
        $isRealRazorpay = ($gateway === 'razorpay') && GatewayPaymentService::hasRealRazorpayKeys($masterConfig);

        $data['pr'] = $pr;
        $data['order'] = $order;
        $data['amount'] = $amount;
        $data['gateway'] = $gateway;
        $data['masterKeyId'] = $masterConfig['key_id'] ?? '';
        $data['isRealRazorpay'] = $isRealRazorpay;
        $data['allowSimulatedFallback'] = !$isRealRazorpay && !app()->environment('production');

        return view('pages.payment.checkout', $data);
    }

    /**
     * Process Gateway Callback & Verify Signature
     */
    public function callback(Request $request)
    {
        $this->validate($request, [
            'order_id' => 'required',
            'payment_id' => 'required',
        ]);

        $orderId = $request->order_id;
        $paymentId = $request->payment_id;
        $signature = $request->signature;
        $gateway = $request->get('gateway', 'razorpay');

        $order = GatewayOrder::withoutGlobalScopes()->where('order_id', $orderId)->firstOrFail();
        $user = Auth::user();
        if (!$user) {
            abort(403, 'SECURITY VIOLATION: Authentication required for payment callback.');
        }

        if (!Qs::userIsSuperAdmin()) {
            if (!$user->school_id || (int) $user->school_id !== (int) $order->school_id) {
                abort(403, 'TENANT SECURITY VIOLATION: Unauthorized callback for another institution order.');
            }

            $studentId = $order->payment_record_id
                ? PaymentRecord::withoutGlobalScopes()->where('id', $order->payment_record_id)->value('student_id')
                : null;

            if ($user->user_type === 'student' && (int) $studentId !== (int) $user->id && (int) $order->user_id !== (int) $user->id) {
                abort(403, 'SECURITY VIOLATION: Unauthorized payment callback.');
            }

            if ($user->user_type === 'parent' && (int) $order->user_id !== (int) $user->id && (!$studentId || !Qs::userIsMyChild($studentId, $user->id))) {
                abort(403, 'SECURITY VIOLATION: Unauthorized payment callback.');
            }

            if (!in_array($user->user_type, ['student', 'parent', 'admin', 'school_owner', 'accountant', 'principal'], true)) {
                abort(403, 'SECURITY VIOLATION: Unauthorized role for payment callback.');
            }
        }

        $result = GatewayPaymentService::verifyAndReconcile($orderId, $paymentId, $signature, $gateway);

        if (in_array($result['status'], ['verification_failed', 'invalid_state'])) {
            return redirect()->route('dashboard')->with('flash_danger', $result['message']);
        }

        $receipt = $result['receipt'] ?? null;
        if (!$receipt) {
            return redirect()->route('dashboard')
                ->with('flash_info', 'Payment already reconciled for order ' . $orderId . '.');
        }

        $targetRoute = Qs::userIsParent()
            ? route('parent.fees')
            : (Qs::userIsStudent() ? route('student.fees') : route('payments.receipts', $receipt->pr_id));

        return redirect()->to($targetRoute)
            ->with('flash_success', 'Online payment verified successfully. Receipt ' . ($result['receipt_no'] ?? $receipt->receipt_no) . ' issued.');
    }

    /**
     * Handle Asynchronous Gateway Webhook
     */
    public function webhook(Request $request, $gateway)
    {
        $payload = $request->all();
        $signature = $request->header('X-Razorpay-Signature') ?: $request->header('X-Cashfree-Signature');

        $result = GatewayPaymentService::processWebhookEvent($gateway, $payload, $signature);
        $status = ($result['status'] ?? '') === 'verification_failed' ? 401 : 200;

        return response()->json(['status' => ($status === 200 ? 'handled' : 'verification_failed'), 'result' => $result], $status);
    }
}
