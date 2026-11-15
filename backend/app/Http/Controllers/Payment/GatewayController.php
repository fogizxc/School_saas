<?php

namespace App\Http\Controllers\Payment;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\GatewayOrder;
use App\Models\PaymentRecord;
use App\Services\GatewayPaymentService;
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
        $pr = PaymentRecord::with(['payment', 'student'])->findOrFail($id);

        // Multi-tenant and role ownership check
        $user = Auth::user();
        $userSchoolId = $user ? $user->school_id : null;
        if ($pr->school_id && $userSchoolId && $pr->school_id != $userSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        if ($user && $user->user_type === 'student' && $pr->student_id != $user->id) {
            abort(403, 'SECURITY VIOLATION: Unauthorized checkout access to another student record.');
        }

        if ($user && $user->user_type === 'parent' && !Qs::userIsMyChild($pr->student_id, $user->id) && !Qs::userIsTeamAccount()) {
            abort(403, 'SECURITY VIOLATION: Unauthorized checkout access.');
        }

        $amount = (float) $request->get('amount', $pr->balance ?: $pr->payment->amount);
        $gateway = $request->get('gateway', 'razorpay');

        // Create Gateway Order
        $order = GatewayPaymentService::createOrder($pr, $amount, $gateway);

        $data['pr'] = $pr;
        $data['order'] = $order;
        $data['amount'] = $amount;
        $data['gateway'] = $gateway;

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

        $result = GatewayPaymentService::verifyAndReconcile($orderId, $paymentId, $signature, $gateway);

        if ($result['status'] === 'verification_failed') {
            return redirect()->route('dashboard')->with('flash_danger', $result['message']);
        }

        $receipt = $result['receipt'];

        return redirect()->route('payments.receipts', $receipt->pr_id)
            ->with('flash_success', 'Online payment verified successfully! Receipt ' . ($result['receipt_no'] ?? $receipt->receipt_no) . ' issued.');
    }

    /**
     * Handle Asynchronous Gateway Webhook
     */
    public function webhook(Request $request, $gateway)
    {
        $payload = $request->all();
        $signature = $request->header('X-Razorpay-Signature') ?: $request->header('X-Cashfree-Signature');

        $orderId = $payload['order_id'] ?? ($payload['payload']['payment']['entity']['order_id'] ?? null);
        $paymentId = $payload['payment_id'] ?? ($payload['payload']['payment']['entity']['id'] ?? null);

        if (!$orderId || !$paymentId) {
            return response()->json(['status' => 'ignored', 'message' => 'Missing order/payment ID'], 400);
        }

        $result = GatewayPaymentService::verifyAndReconcile($orderId, $paymentId, $signature, $gateway);

        return response()->json(['status' => 'handled', 'result' => $result]);
    }
}
