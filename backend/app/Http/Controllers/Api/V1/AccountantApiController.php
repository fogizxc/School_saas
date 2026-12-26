<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\ClassFeeStructure;
use App\Models\FeeAuditLog;
use App\Models\FeeStructureInstalment;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Services\AutoPromotionService;
use App\Services\Fees\BursarFeePublishingService;
use App\Services\OfflinePaymentService;
use App\Services\WhatsAppNotificationService;
use Exception;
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
        $totalCollected = PaymentRecord::where('paid', true)->sum('amt_paid');
        $pendingRecords = PaymentRecord::where('paid', false)->count();
        $defaultersCount = PaymentRecord::where('paid', false)->where('balance', '>', 0)->distinct('student_id')->count('student_id');

        $recentPayments = PaymentRecord::with(['student:id,name,phone', 'payment'])
            ->where('paid', true)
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
        if ($invalid = $this->validateJson($request, [
            'payment_record_id' => 'required|exists:payment_records,id',
            'amount'            => 'required|numeric|min:1',
            'method'            => 'required|in:cash,cheque,pos,bank_transfer',
            'reference'         => 'nullable|string|max:100',
        ])) {
            return $invalid;
        }

        $user = $request->user();
        $pr = PaymentRecord::when($user->school_id, fn($q) => $q->where('school_id', $user->school_id))
            ->findOrFail($request->input('payment_record_id'));
        $amount = (float) $request->input('amount');

        DB::beginTransaction();
        try {
            $lockedPr = PaymentRecord::where('id', $pr->id)->lockForUpdate()->firstOrFail();
            if ((float) $lockedPr->balance <= 0 || $amount > ((float) $lockedPr->balance + 0.01)) {
                DB::rollBack();
                return response()->json([
                    'ok'      => false,
                    'message' => (float) $lockedPr->balance <= 0
                        ? 'This fee record is already settled in full.'
                        : 'Payment amount exceeds remaining fee balance.',
                ], 422);
            }

            $amtPaid = (float) $lockedPr->amt_paid + $amount;
            $payable = $lockedPr->total_payable;
            $balance = max(0, $payable - $amtPaid);
            $paid = $balance <= 0;

            $lockedPr->update([
                'amt_paid'     => $amtPaid,
                'balance'      => $balance,
                'paid'         => $paid,
                'status'       => $paid ? 'paid' : 'partial',
                'exam_cleared' => $paid ? true : (bool) ($lockedPr->exam_cleared ?? false),
            ]);

            $method = $request->input('method');
            $ref = $request->input('reference') ?: ('OFFLINE-' . time() . '-' . strtoupper(Str::random(4)));
            do {
                $receiptNo = 'LUM-' . date('Y') . '-REC-' . random_int(100000, 999999);
            } while (Receipt::withoutGlobalScopes()->where('receipt_no', $receiptNo)->exists());

            $receipt = Receipt::create([
                'pr_id'               => $lockedPr->id,
                'school_id'           => $lockedPr->school_id,
                'receipt_no'          => $receiptNo,
                'amt_paid'            => $amount,
                'year'                => Qs::getCurrentSession(),
                'balance'             => $balance,
                'payment_method'      => $method,
                'transaction_reference'=> $ref,
                'status'              => 'issued',
                'verified_by'         => $user->id,
                'verified_at'         => now(),
                'canonical_reference' => 'RCP-' . Str::upper(Str::random(10)),
            ]);

            FeeAuditLog::create([
                'school_id'         => $lockedPr->school_id,
                'user_id'           => $user->id,
                'payment_record_id' => $lockedPr->id,
                'receipt_id'        => $receipt->id,
                'action'            => 'payment_recorded',
                'amount'            => $amount,
                'reference'         => $receiptNo,
                'details'           => "API counter payment of ₹{$amount} recorded.",
                'ip_address'        => $request->ip(),
            ]);

            // Dispatch formal school-branded WhatsApp confirmation slip & lock receipt
            WhatsAppNotificationService::queueReceiptNotification($receipt);

            DB::commit();

            return response()->json([
                'ok'      => true,
                'message' => 'Offline payment recorded and receipt generated successfully.',
                'data'    => [
                    'payment_record' => $lockedPr->fresh(),
                    'receipt'        => $receipt,
                ],
            ]);
        } catch (Exception $e) {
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
        if ($invalid = $this->validateJson($request, [
            'from_session' => 'required|string',
            'to_session'   => 'required|string',
        ])) {
            return $invalid;
        }

        $result = AutoPromotionService::executeFeeRollover(
            $request->user()?->school_id,
            $request->input('to_session')
        );

        return response()->json([
            'ok'      => true,
            'message' => "Fee obligations rolled over from {$request->from_session} to {$request->to_session}.",
            'data'    => $result,
        ]);
    }

    /**
     * GET /api/v1/accountant/fee-structures
     * Bursar views published class fee structures ready for term payment publishing.
     */
    public function getPublishedFeeStructures(Request $request): JsonResponse
    {
        $schoolId = $request->user()->school_id;
        $year = $request->query('year', \App\Helpers\Qs::getCurrentSession() ?: '2026-2027');

        $structures = ClassFeeStructure::where('school_id', $schoolId)
            ->where('status', 'published')
            ->where('year', $year)
            ->with(['my_class', 'instalments', 'publisher:id,name'])
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $structures,
        ]);
    }

    /**
     * GET /api/v1/accountant/fee-structures/{id}/instalments
     */
    public function getInstalments(Request $request, $structureId): JsonResponse
    {
        $schoolId = $request->user()->school_id;
        $structure = ClassFeeStructure::where('school_id', $schoolId)->findOrFail($structureId);

        $instalments = $structure->instalments()->with(['publisher:id,name', 'payment'])->get();

        return response()->json([
            'ok'   => true,
            'data' => [
                'structure'   => $structure,
                'instalments' => $instalments,
            ],
        ]);
    }

    /**
     * POST /api/v1/accountant/fee-instalments/{id}/publish
     * Bursar publishes an individual term instalment for payment:
     * - Generates student payables.
     * - Applies Father-First contact routing.
     * - Dispatches automated notifications.
     */
    public function publishInstalment(Request $request, $instalmentId, BursarFeePublishingService $publishingService): JsonResponse
    {
        $schoolId = $request->user()->school_id;
        $instalment = FeeStructureInstalment::whereHas('structure', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->findOrFail($instalmentId);

        if ($invalid = $this->validateJson($request, [
            'due_date'              => 'required|date|after_or_equal:today',
            'grace_period_days'     => 'nullable|integer|min:0|max:60',
            'late_fee_daily_amount' => 'nullable|numeric|min:0',
        ])) {
            return $invalid;
        }

        try {
            $result = $publishingService->publishTerm(
                $instalment,
                $request->user()->id,
                $request->only(['due_date', 'grace_period_days', 'late_fee_daily_amount'])
            );

            return response()->json([
                'ok'      => true,
                'message' => "{$instalment->title} for {$result['class_name']} successfully published for payment. {$result['students_billed']} students billed, {$result['notifications_sent']} WhatsApp notifications dispatched.",
                'data'    => $result,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Failed to publish fee instalment: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/v1/accountant/fee-instalments/{id}/exceptions
     * Missing parent contact exception report for Bursar audit.
     */
    public function getInstalmentExceptions(Request $request, $instalmentId): JsonResponse
    {
        $schoolId = $request->user()->school_id;
        $instalment = FeeStructureInstalment::whereHas('structure', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->findOrFail($instalmentId);

        $exceptions = PaymentRecord::where('fee_structure_instalment_id', $instalment->id)
            ->where('notification_status', 'skipped_no_contact')
            ->with(['student:id,name,phone,email'])
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => [
                'instalment' => $instalment,
                'count'      => $exceptions->count(),
                'records'    => $exceptions,
            ],
        ]);
    }

    /**
     * GET /api/v1/accountant/verifications
     */
    public function verifications(Request $request): JsonResponse
    {
        $status = $request->query('status', 'pending_verification');
        $query = Receipt::with([
            'pr.student.student_record.my_class',
            'pr.payment.my_class',
            'verifier:id,name',
        ])->latest();

        if ($status !== 'all') {
            if ($status === 'issued') {
                $query->whereIn('status', ['issued', 'verified']);
            } else {
                $query->where('status', $status);
            }
        }

        $statusCounts = Receipt::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'ok'   => true,
            'data' => [
                'counts' => [
                    'pending'  => (int) ($statusCounts['pending_verification'] ?? 0),
                    'verified' => (int) (($statusCounts['verified'] ?? 0) + ($statusCounts['issued'] ?? 0)),
                    'rejected' => (int) ($statusCounts['rejected'] ?? 0),
                ],
                'receipts' => $query->take(40)->get()->map(fn($r) => [
                    'id'                    => $r->id,
                    'receipt_no'            => $r->receipt_no,
                    'amt_paid'              => (float) $r->amt_paid,
                    'payment_method'        => $r->payment_method,
                    'transaction_reference' => $r->transaction_reference,
                    'status'                => $r->status,
                    'student_name'          => $r->pr?->student?->name,
                    'adm_no'                => $r->pr?->student?->student_record?->adm_no,
                    'class_name'            => $r->pr?->student?->student_record?->my_class?->name,
                    'payment_title'         => $r->pr?->payment?->title,
                    'notes'                 => $r->notes,
                    'rejection_reason'      => $r->rejection_reason,
                    'created_at'            => optional($r->created_at)->toIso8601String(),
                ]),
            ],
        ]);
    }

    /**
     * POST /api/v1/accountant/receipts/{id}/verify
     */
    public function verifyReceipt(Request $request, int $id): JsonResponse
    {
        $res = OfflinePaymentService::verifyReceipt(
            $request->user(),
            $id,
            $request->input('notes'),
            $request->ip()
        );

        return response()->json([
            'ok'      => $res['ok'],
            'message' => $res['message'],
            'data'    => $res['receipt'],
        ], $res['status_code']);
    }

    /**
     * POST /api/v1/accountant/receipts/{id}/reject
     */
    public function rejectReceipt(Request $request, int $id): JsonResponse
    {
        if ($invalid = $this->validateJson($request, [
            'rejection_reason' => 'required|string|min:3|max:500',
        ])) {
            return $invalid;
        }

        $res = OfflinePaymentService::rejectReceipt(
            $request->user(),
            $id,
            trim((string) $request->input('rejection_reason')),
            $request->ip()
        );

        return response()->json([
            'ok'      => $res['ok'],
            'message' => $res['message'],
            'data'    => $res['receipt'],
        ], $res['status_code']);
    }

    /**
     * GET /api/v1/accountant/student-records
     * Search student fee balances for direct counter collection on mobile.
     */
    public function studentRecords(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $like = Qs::likeOperator();

        $records = PaymentRecord::with(['student.student_record.my_class', 'payment'])
            ->where('paid', 0)
            ->when($q !== '', function ($query) use ($q, $like) {
                $query->whereHas('student', function ($sq) use ($q, $like) {
                    $sq->where('name', $like, "%{$q}%")
                       ->orWhereHas('student_record', fn($sr) => $sr->where('adm_no', $like, "%{$q}%"));
                });
            })
            ->latest()
            ->take(30)
            ->get()
            ->map(fn($pr) => [
                'payment_record_id' => $pr->id,
                'student_name'      => $pr->student?->name,
                'adm_no'            => $pr->student?->student_record?->adm_no,
                'class_name'        => $pr->student?->student_record?->my_class?->name,
                'title'             => $pr->payment?->title,
                'balance'           => (float) $pr->balance,
                'amt_paid'          => (float) $pr->amt_paid,
            ]);

        return response()->json([
            'ok'   => true,
            'data' => $records,
        ]);
    }

    protected function validateJson(Request $request, array $rules): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return null;
    }
}
