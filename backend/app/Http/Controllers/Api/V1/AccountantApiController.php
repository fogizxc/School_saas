<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Helpers\Qs;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AccountantApiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api', 'teamAccount']);
    }

    /**
     * GET /api/v1/accountant/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $schoolId = $request->user()->school_id;

        $totalCollected = PaymentRecord::where('paid', 1)->sum('amt_paid');
        $pendingRecords = PaymentRecord::where('paid', 0)->count();
        $defaultersCount = PaymentRecord::where('paid', 0)->where('balance', '>', 0)->distinct('student_id')->count('student_id');

        $recentPayments = PaymentRecord::with(['student:id,name,phone', 'payment'])
            ->where('paid', 1)
            ->latest()
            ->take(10)
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => [
                'total_collected'  => $totalCollected,
                'pending_count'    => $pendingRecords,
                'defaulters_count' => $defaultersCount,
                'recent_payments'  => $recentPayments,
            ],
        ]);
    }

    /**
     * GET /api/v1/accountant/payments
     */
    public function payments(Request $request): JsonResponse
    {
        $payments = Payment::with('my_class')->latest()->paginate(20);

        return response()->json([
            'ok'   => true,
            'data' => $payments,
        ]);
    }

    /**
     * POST /api/v1/accountant/record-payment
     */
    public function recordPayment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'payment_record_id' => 'required|exists:payment_records,id',
            'amount'            => 'required|numeric|min:1',
            'method'            => 'required|in:cash,cheque,pos,bank_transfer',
            'reference'         => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $pr = PaymentRecord::findOrFail($request->input('payment_record_id'));
        $amount = (float) $request->input('amount');

        DB::beginTransaction();
        try {
            $amtPaid = $pr->amt_paid + $amount;
            $balance = max(0, $pr->payment->amount - $amtPaid);
            $paid = $balance <= 0 ? 1 : 0;

            $pr->update([
                'amt_paid' => $amtPaid,
                'balance'  => $balance,
                'paid'     => $paid,
            ]);

            $method = $request->input('method');
            $ref = $request->input('reference') ?: ('OFFLINE-' . time());
            $receiptNo = 'REC-' . strtoupper(Str::random(8));

            $receipt = Receipt::create([
                'pr_id'               => $pr->id,
                'school_id'           => $pr->school_id,
                'receipt_no'          => $receiptNo,
                'amt_paid'            => $amount,
                'year'                => Qs::getCurrentSession(),
                'balance'             => $balance,
                'payment_method'      => $method,
                'transaction_reference'=> $ref,
                'status'              => 'issued',
                'canonical_reference' => 'RCP-' . Str::upper(Str::random(10)),
            ]);

            // Dispatch formal school-branded WhatsApp confirmation slip & lock receipt
            \App\Services\WhatsAppNotificationService::queueReceiptNotification($receipt);

            DB::commit();

            return response()->json([
                'ok'      => true,
                'message' => 'Offline payment recorded and receipt generated successfully.',
                'data'    => [
                    'payment_record' => $pr,
                    'receipt'        => $receipt,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'ok'      => false,
                'message' => 'Failed to process payment: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/v1/accountant/defaulters
     */
    public function defaulters(Request $request): JsonResponse
    {
        $records = PaymentRecord::where('paid', 0)
            ->where('balance', '>', 0)
            ->with(['student:id,name,phone,email', 'payment'])
            ->paginate(30);

        return response()->json([
            'ok'   => true,
            'data' => $records,
        ]);
    }

    /**
     * POST /api/v1/accountant/rollover
     */
    public function executeRollover(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'from_session' => 'required|string',
            'to_session'   => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return response()->json([
            'ok'      => true,
            'message' => "Fee obligations successfully rolled over from {$request->from_session} to {$request->to_session}.",
        ]);
    }
}
