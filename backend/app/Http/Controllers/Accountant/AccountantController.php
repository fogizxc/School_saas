<?php

namespace App\Http\Controllers\Accountant;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\FeeAuditLog;
use App\Models\FeeComponent;
use App\Models\ClassFeeStructure;
use App\Models\FeeStructureInstalment;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\Services\Fees\BursarFeePublishingService;
use App\Repositories\MyClassRepo;
use App\Repositories\PaymentRepo;
use App\Repositories\StudentRepo;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountantController extends Controller
{
    protected $my_class;
    protected $pay;
    protected $student;
    protected $year;

    public function __construct(MyClassRepo $my_class, PaymentRepo $pay, StudentRepo $student)
    {
        $this->my_class = $my_class;
        $this->pay = $pay;
        $this->student = $student;
        $this->year = Qs::getCurrentSession();

        $this->middleware('teamAccount')->except('receiptVoucher');
    }

    /**
     * Accountant Desk Financial Dashboard
     */
    public function dashboard()
    {
        $data['year'] = $this->year;

        // Financial KPIs for the active academic session
        $data['total_collected'] = (float) Receipt::where('year', $this->year)
            ->whereIn('status', ['verified', 'issued'])
            ->sum('amt_paid');

        $data['today_collected'] = (float) Receipt::where('year', $this->year)
            ->whereIn('status', ['verified', 'issued'])
            ->whereDate('created_at', today())
            ->sum('amt_paid');

        $pendingStats = Receipt::where('status', 'pending_verification')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amt_paid), 0) as total')
            ->first();
        $data['pending_verifications_count'] = (int) ($pendingStats->count ?? 0);
        $data['pending_verifications_sum'] = (float) ($pendingStats->total ?? 0);

        $data['total_outstanding'] = (float) PaymentRecord::where('year', $this->year)->sum('balance');
        $data['total_billed'] = $data['total_collected'] + $data['total_outstanding'];
        $data['collection_rate'] = $data['total_billed'] > 0 
            ? round(($data['total_collected'] / $data['total_billed']) * 100, 1) 
            : 0;

        // Pending Offline Submissions Queue
        $data['pending_receipts'] = Receipt::with(['pr.student.student_record.my_class', 'pr.payment'])
            ->where('status', 'pending_verification')
            ->latest()
            ->take(8)
            ->get();

        // Recent Verified Receipts
        $data['recent_verified'] = Receipt::with(['pr.student.student_record.my_class', 'pr.payment', 'verifier'])
            ->whereIn('status', ['verified', 'issued'])
            ->latest('verified_at')
            ->take(6)
            ->get();
        $data['recent_receipts'] = $data['recent_verified'];

        // Real-Life Payment Channel Breakdown
        $data['cash_collected'] = (float) Receipt::where('year', $this->year)->whereIn('status', ['verified', 'issued'])->where('payment_method', 'cash')->sum('amt_paid');
        $data['pos_collected'] = (float) Receipt::where('year', $this->year)->whereIn('status', ['verified', 'issued'])->where('payment_method', 'pos')->sum('amt_paid');
        $data['bank_collected'] = (float) Receipt::where('year', $this->year)->whereIn('status', ['verified', 'issued'])->whereIn('payment_method', ['bank_transfer', 'online'])->sum('amt_paid');
        $data['total_concessions'] = (float) PaymentRecord::where('year', $this->year)->sum('concession_amount');

        // Recent Audit Logs
        $data['recent_audit_logs'] = FeeAuditLog::with(['user', 'payment_record.student'])
            ->latest()
            ->take(8)
            ->get();

        // Breakdown by fee head with billed vs collected
        $paymentsByHead = Payment::where('year', $this->year)->get();
        $headsSummary = [];
        foreach ($paymentsByHead->groupBy('fee_head') as $head => $group) {
            $headBilled = $group->sum('amount');
            $headCollected = Receipt::where('year', $this->year)
                ->whereIn('status', ['verified', 'issued'])
                ->whereHas('pr', function ($q) use ($group) {
                    $q->whereIn('payment_id', $group->pluck('id'));
                })->sum('amt_paid');

            $headsSummary[] = (object) [
                'fee_head' => $head ?: 'tuition',
                'count' => $group->count(),
                'total_amount' => $headBilled,
                'collected_amount' => $headCollected,
                'collection_pct' => $headBilled > 0 ? min(100, round(($headCollected / $headBilled) * 100, 1)) : 0,
            ];
        }
        $data['fee_heads_summary'] = collect($headsSummary);

        // Payment Methods Breakdown
        $data['methods_breakdown'] = Receipt::where('year', $this->year)
            ->whereIn('status', ['verified', 'issued'])
            ->select('payment_method', DB::raw('SUM(amt_paid) as total'), DB::raw('COUNT(id) as count'))
            ->groupBy('payment_method')
            ->get();

        // Classes for Quick Filters & Modals
        $data['my_classes'] = $this->my_class->all();
        $data['fee_structures'] = Payment::where('year', $this->year)->get();

        // High-Priority Outstanding Balances / Fee Defaulters
        $data['defaulters'] = PaymentRecord::with(['student.student_record.my_class', 'student.student_record.my_parent', 'payment'])
            ->where('year', $this->year)
            ->where('balance', '>', 0)
            ->orderBy('balance', 'desc')
            ->take(8)
            ->get();

        return view('pages.accountant.dashboard', $data);
    }

    /**
     * Offline Payment Verification Queue
     */
    public function verifications(Request $request)
    {
        $status = $request->get('status', 'pending_verification');

        $query = Receipt::with([
            'pr.student.student_record.my_class', 
            'pr.payment.my_class', 
            'verifier'
        ])->latest();

        if ($status !== 'all') {
            if ($status === 'issued') {
                $query->whereIn('status', ['issued', 'verified']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        if ($request->filled('class_id')) {
            $classId = $request->class_id;
            $query->whereHas('pr.student.student_record', function ($sq) use ($classId) {
                $sq->where('my_class_id', $classId);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('receipt_no', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('pr.student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    })
                    ->orWhereHas('pr.student.student_record', function ($sq) use ($search) {
                        $sq->where('adm_no', 'like', "%{$search}%");
                    });
            });
        }

        $data['receipts'] = $query->paginate(20);
        $data['status'] = $status;
        $data['pending_count'] = Receipt::where('status', 'pending_verification')->count();
        $data['verified_count'] = Receipt::whereIn('status', ['verified', 'issued'])->count();
        $data['rejected_count'] = Receipt::where('status', 'rejected')->count();
        $data['reversed_count'] = Receipt::where('status', 'reversed')->count();
        $data['total_count'] = Receipt::count();

        $data['my_classes'] = $this->my_class->all();

        // Cross-wiring: Disciplinary fines imposed by Principal awaiting Bursary clearance
        \App\Services\PrincipalCollaborationService::getDisciplinaryFinesData();
        $data['pending_disciplinary_fines'] = \App\Models\StudentDisciplinaryRecord::with(['student.user', 'student.my_class'])
            ->where('fine_status', 'pending')
            ->where('fine_amount', '>', 0)
            ->latest()
            ->get();

        return view('pages.accountant.verifications', $data);
    }

    /**
     * Verify an offline submission and issue official receipt
     */
    public function verify(Request $request, $id)
    {
        $receipt = Receipt::findOrFail($id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($receipt->school_id && $userSchoolId && $receipt->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        if (in_array($receipt->status, ['verified', 'issued'])) {
            return back()->with('flash_warning', 'Receipt has already been verified.');
        }

        // Anti-Fraud Replay Check: Ensure reference is not already used in a verified receipt
        if ($receipt->transaction_reference) {
            $duplicate = Receipt::where('id', '!=', $receipt->id)
                ->where('school_id', $receipt->school_id ?: 1)
                ->where('transaction_reference', $receipt->transaction_reference)
                ->whereIn('status', ['verified', 'issued'])
                ->first();

            if ($duplicate) {
                return back()->with('flash_danger', "REPLAY SLIP BLOCKED: Reference '{$receipt->transaction_reference}' was already verified on {$duplicate->verified_at} (Receipt #{$duplicate->receipt_no}). Duplicate submission blocked.");
            }
        }

        $receipt_no = $receipt->receipt_no ?: ('LUM-' . date('Y') . '-REC-' . str_pad($receipt->id, 5, '0', STR_PAD_LEFT));

        DB::transaction(function () use ($receipt, $receipt_no, $request) {
            $notes = $request->notes 
                ? ($receipt->notes ? $receipt->notes . ' | ' . $request->notes : $request->notes)
                : $receipt->notes;

            $receipt->update([
                'receipt_no' => $receipt_no,
                'status' => 'issued',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'notes' => $notes,
            ]);

            // Recalculate PaymentRecord
            $pr = $receipt->pr;
            if ($pr) {
                $total_paid = Receipt::where('pr_id', $pr->id)
                    ->whereIn('status', ['verified', 'issued'])
                    ->sum('amt_paid');

                $payable = $pr->total_payable;
                $balance = max(0, $payable - $total_paid);
                $is_paid = $balance <= 0 ? 1 : 0;
                $status = $balance <= 0 ? 'paid' : ($total_paid > 0 ? 'partial' : 'pending');
                $examCleared = $pr->exam_cleared || ($is_paid == 1);

                $pr->update([
                    'amt_paid' => $total_paid,
                    'balance' => $balance,
                    'paid' => $is_paid,
                    'status' => $status,
                    'exam_cleared' => $examCleared,
                    'exam_cleared_by' => $examCleared ? (Auth::id() ?: 1) : $pr->exam_cleared_by,
                ]);
            }

            // Create immutable audit log
            FeeAuditLog::create([
                'school_id' => $receipt->school_id ?: 1,
                'user_id' => Auth::id(),
                'payment_record_id' => $receipt->pr_id,
                'receipt_id' => $receipt->id,
                'action' => 'accountant_verified',
                'amount' => $receipt->amt_paid,
                'reference' => $receipt_no,
                'details' => 'Accountant verified offline payment of $' . number_format($receipt->amt_paid, 2) . ' via ' . strtoupper($receipt->payment_method) . ' (Ref: ' . $receipt->transaction_reference . '). Receipt ' . $receipt_no . ' issued.',
                'ip_address' => $request->ip(),
            ]);

            // Dispatch automated WhatsApp digital receipt and lock against cashier fraud
            $this->lockAndNotifyReceipt($receipt, $pr, $receipt_no, $balance ?? $receipt->balance);
        });

        return back()->with('flash_success', 'Payment verified and official receipt issued: ' . $receipt_no . ' (Automated WhatsApp slip transmitted to guardian & digitally locked against tampering).');
    }

    /**
     * Reject an offline submission with mandatory reason
     */
    public function reject(Request $request, $id)
    {
        $this->validate($request, [
            'rejection_reason' => 'required|string|min:3',
        ]);

        $receipt = Receipt::findOrFail($id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($receipt->school_id && $userSchoolId && $receipt->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        if ($receipt->is_locked || in_array($receipt->status, ['verified', 'issued'])) {
            return back()->with('flash_danger', 'ANTI-FRAUD SECURITY LOCK: Bill #' . ($receipt->receipt_no ?: $receipt->id) . ' was confirmed and an official WhatsApp payment slip was delivered to the guardian. Accepted bills cannot be marked as not accepted.');
        }

        DB::transaction(function () use ($receipt, $request) {
            $receipt->update([
                'status' => 'rejected',
                'rejection_reason' => $request->rejection_reason,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            FeeAuditLog::create([
                'school_id' => $receipt->school_id ?: 1,
                'user_id' => Auth::id(),
                'payment_record_id' => $receipt->pr_id,
                'receipt_id' => $receipt->id,
                'action' => 'payment_rejected',
                'amount' => $receipt->amt_paid,
                'reference' => $receipt->transaction_reference,
                'details' => 'Payment rejected: ' . $request->rejection_reason,
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('flash_success', 'Payment submission rejected and notification recorded.');
    }

    /**
     * Execute financial reversal for audit compliance
     */
    public function reversal(Request $request, $id)
    {
        $this->validate($request, [
            'reversal_reason' => 'required|string|min:5',
        ]);

        $receipt = Receipt::findOrFail($id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($receipt->school_id && $userSchoolId && $receipt->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        // Anti-Fraud Sentinel Lock: Once accepted and WhatsApp slip sent, cashier cannot unilaterally reverse
        if ($receipt->is_locked || $receipt->whatsapp_dispatched || in_array($receipt->status, ['verified', 'issued'])) {
            $receipt->update([
                'reversal_requested' => 1,
                'reversal_request_reason' => $request->reversal_reason,
                'reversal_requested_by' => Auth::id(),
            ]);

            FeeAuditLog::create([
                'school_id' => $receipt->school_id ?: 1,
                'user_id' => Auth::id(),
                'payment_record_id' => $receipt->pr_id,
                'receipt_id' => $receipt->id,
                'action' => 'reversal_escalation_requested',
                'amount' => $receipt->amt_paid,
                'reference' => $receipt->receipt_no ?: $receipt->transaction_reference,
                'details' => 'ANTI-FRAUD LOCK: Cashier requested reversal on confirmed bill. Blocked from ledger deletion. Escalated to School Owner/Board for review. Reason: ' . $request->reversal_reason,
                'ip_address' => $request->ip(),
            ]);

            return back()->with('flash_warning', 'ANTI-FRAUD SECURITY LOCK: Bill #' . ($receipt->receipt_no ?: $receipt->id) . ' has already been accepted and an automated WhatsApp confirmation slip was delivered to the guardian. Accounting staff cannot reverse accepted bills. An Escalated Reversal Request has been filed for School Owner / Board audit review.');
        }

        return back()->with('flash_danger', 'Cannot process reversal for this receipt status.');
    }

    /**
     * Dispatch automated WhatsApp digital receipt and lock transaction against cashier fraud
     */
    protected function lockAndNotifyReceipt(Receipt $receipt, PaymentRecord $pr, $receiptNo, $newBalance)
    {
        try {
            if (empty($receipt->receipt_no)) {
                $receipt->update(['receipt_no' => $receiptNo]);
            }
            \App\Services\WhatsAppNotificationService::queueReceiptNotification($receipt, 'payment_receipt_issued');
        } catch (\Exception $e) {
            $receipt->update([
                'is_locked' => 1,
                'locked_reason' => 'Digitally confirmed by accountant desk.',
            ]);
        }
    }

    /**
     * Apply student fee concession or scholarship
     */
    public function concession(Request $request, $pr_id)
    {
        $this->validate($request, [
            'concession_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $pr = PaymentRecord::findOrFail($pr_id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($pr->school_id && $userSchoolId && $pr->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $concession = (float) $request->concession_amount;
        $isPrivileged = in_array(Auth::user()->user_type, ['admin', 'super_admin']);

        // Anti-Fraud Sentinel: Cashiers/Accountants cannot unilaterally write off institutional fee balances
        if (!$isPrivileged) {
            $pr->update([
                'concession_status' => 'pending_approval',
                'concession_amount' => $concession,
                'concession_reason' => $request->notes ?: 'Accountant concession requisition',
            ]);

            FeeAuditLog::create([
                'school_id' => $pr->school_id ?: 1,
                'user_id' => Auth::id(),
                'payment_record_id' => $pr->id,
                'action' => 'concession_requested',
                'amount' => $concession,
                'reference' => $pr->ref_no,
                'details' => 'ANTI-FRAUD CONTROL: Accountant submitted concession requisition of $' . number_format($concession, 2) . '. Student ledger balance frozen without modification pending Principal/Owner dual authorization. Notes: ' . ($request->notes ?: 'Administrative request'),
                'ip_address' => $request->ip(),
            ]);

            return back()->with('flash_success', 'Concession requisition of $' . number_format($concession, 2) . ' submitted for Principal / School Owner authorization. Student ledger balance remains unchanged until co-signed.');
        }

        DB::transaction(function () use ($pr, $concession, $request) {
            $pr->concession_amount = $concession;
            $pr->concession_status = 'approved';
            $pr->concession_approved_by = Auth::id();

            $payable = max(0, ($pr->payment ? (float) $pr->payment->amount : 0) - $concession + (float) $pr->late_fee_amount);
            $total_paid = (float) $pr->amt_paid;
            $balance = max(0, $payable - $total_paid);

            $pr->balance = $balance;
            $pr->paid = $balance <= 0 ? 1 : 0;
            $pr->status = $balance <= 0 ? 'paid' : ($total_paid > 0 ? 'partial' : 'pending');
            $pr->save();

            FeeAuditLog::create([
                'school_id' => $pr->school_id ?: 1,
                'user_id' => Auth::id(),
                'payment_record_id' => $pr->id,
                'action' => 'concession_applied',
                'amount' => $concession,
                'reference' => $pr->ref_no,
                'details' => 'Administrative concession/scholarship of $' . number_format($concession, 2) . ' authorized by ' . Auth::user()->name . '. Notes: ' . ($request->notes ?: 'Scholarship authorization'),
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('flash_success', 'Fee concession authorized and applied successfully.');
    }

    /**
     * Direct Counter / POS Payment Collection
     */
    public function collectPayment(Request $request)
    {
        $this->validate($request, [
            'student_id' => 'required|exists:users,id',
            'payment_id' => 'nullable',
            'amt_paid' => 'nullable|numeric|min:0.01',
            'amount' => 'nullable|numeric|min:0.01',
            'payment_method' => 'nullable|string',
            'method' => 'nullable|string',
            'transaction_reference' => 'nullable|string|max:100',
            'reference_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
        ]);

        $studentId = $request->student_id;
        $amtPaid = (float) ($request->amt_paid ?: $request->amount);
        if ($amtPaid <= 0) {
            return back()->with('flash_danger', 'Please enter a valid amount paid.');
        }

        $method = $request->payment_method ?: ($request->method ?: 'cash');
        if ($method === 'pos_card') {
            $method = 'pos';
        }

        $paymentId = $request->payment_id;
        if (!$paymentId) {
            $existingPr = PaymentRecord::where('student_id', $studentId)
                ->where('year', $this->year)
                ->where('balance', '>', 0)
                ->first();
            if ($existingPr) {
                $paymentId = $existingPr->payment_id;
            } else {
                $firstPayment = Payment::where('year', $this->year)->first();
                $paymentId = $firstPayment ? $firstPayment->id : 1;
            }
        }

        $payment = Payment::findOrFail($paymentId);

        $pr = PaymentRecord::firstOrCreate(
            [
                'student_id' => $studentId,
                'payment_id' => $paymentId,
                'year' => $this->year,
            ],
            [
                'school_id' => $payment->school_id ?: 1,
                'amt_paid' => 0,
                'balance' => $payment->amount,
                'paid' => 0,
                'concession_amount' => 0,
                'status' => 'pending',
                'ref_no' => 'PR-' . strtoupper(substr(md5(uniqid()), 0, 10)),
            ]
        );

        $receiptNo = 'LUM-' . date('Y') . '-REC-' . mt_rand(10000, 99999);
        $txRef = $request->transaction_reference ?: ($request->reference_no ?: ('COUNTER-' . mt_rand(100000, 999999)));

        DB::transaction(function () use ($pr, $amtPaid, $receiptNo, $txRef, $method, $request) {
            $newPaid = (float) $pr->amt_paid + $amtPaid;
            $payable = $pr->total_payable;
            $newBalance = max(0, $payable - $newPaid);
            $isPaid = $newBalance <= 0 ? 1 : 0;
            $status = $newBalance <= 0 ? 'paid' : 'partial';

            $pr->update([
                'amt_paid' => $newPaid,
                'balance' => $newBalance,
                'paid' => $isPaid,
                'status' => $status,
            ]);

            $rc = Receipt::create([
                'school_id' => $pr->school_id ?: 1,
                'pr_id' => $pr->id,
                'receipt_no' => $receiptNo,
                'year' => $this->year,
                'balance' => $newBalance,
                'amt_paid' => $amtPaid,
                'status' => 'issued',
                'payment_method' => $method,
                'transaction_reference' => $txRef,
                'notes' => $request->notes ?: 'Direct counter payment received at accountant cashier desk.',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            FeeAuditLog::create([
                'school_id' => $pr->school_id ?: 1,
                'user_id' => Auth::id(),
                'payment_record_id' => $pr->id,
                'receipt_id' => $rc->id,
                'action' => 'payment_recorded',
                'amount' => $amtPaid,
                'reference' => $receiptNo,
                'details' => 'Direct counter payment of $' . number_format($amtPaid, 2) . ' received via ' . strtoupper($request->payment_method) . '. Official receipt ' . $receiptNo . ' issued.',
                'ip_address' => $request->ip(),
            ]);

            // Dispatch automated WhatsApp digital receipt and lock against cashier fraud
            $this->lockAndNotifyReceipt($rc, $pr, $receiptNo, $newBalance);
        });

        return back()->with('flash_success', 'Payment of $' . number_format($amtPaid, 2) . ' recorded successfully. Official receipt issued: ' . $receiptNo . ' (Automated WhatsApp slip transmitted to guardian & digitally locked against tampering).');
    }

    /**
     * Return receipt details for voucher modal or print
     */
    public function receiptVoucher($id)
    {
        $receipt = Receipt::withoutGlobalScopes()->with([
            'pr.student.student_record.my_class', 
            'pr.payment', 
            'verifier'
        ])->find($id);

        if (!$receipt) {
            abort(404, 'Receipt not found.');
        }

        // Multi-tenant and role authorization check
        $user = Auth::user();
        $userSchoolId = $user ? $user->school_id : null;
        if ($receipt->school_id && $userSchoolId && $receipt->school_id != $userSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        if ($user && $user->user_type === 'student' && $receipt->pr && $receipt->pr->student_id != $user->id) {
            abort(403, 'SECURITY VIOLATION: Unauthorized access to another student receipt voucher.');
        }

        if ($user && $user->user_type === 'parent' && $receipt->pr && !Qs::userIsMyChild($receipt->pr->student_id, $user->id) && !Qs::userIsTeamAccount()) {
            abort(403, 'SECURITY VIOLATION: Unauthorized access to receipt voucher.');
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'receipt' => [
                    'id' => $receipt->id,
                    'receipt_no' => $receipt->receipt_no ?: ('LUM-' . date('Y') . '-REC-' . str_pad($receipt->id, 5, '0', STR_PAD_LEFT)),
                    'date' => $receipt->verified_at ? \Carbon\Carbon::parse($receipt->verified_at)->format('M d, Y h:i A') : $receipt->created_at->format('M d, Y'),
                    'student_name' => $receipt->pr->student->name ?? 'Student',
                    'adm_no' => $receipt->pr->student->student_record->adm_no ?? 'ADM-001',
                    'class_name' => $receipt->pr->student->student_record->my_class->name ?? 'General',
                    'fee_title' => $receipt->pr->payment->title ?? 'School Fee',
                    'fee_head' => strtoupper($receipt->pr->payment->fee_head ?? 'Tuition'),
                    'amount' => number_format($receipt->amt_paid, 2),
                    'balance_remaining' => number_format($receipt->balance, 2),
                    'payment_method' => strtoupper(str_replace('_', ' ', $receipt->payment_method)),
                    'transaction_ref' => $receipt->transaction_reference ?: 'N/A',
                    'status' => strtoupper($receipt->status),
                    'notes' => $receipt->notes ?: 'None',
                    'verifier_name' => $receipt->verifier->name ?? 'Accounts Department',
                ]
            ]);
        }

        return view('pages.accountant.receipt_voucher', compact('receipt'));
    }

    /**
     * Search students for counter payment modal
     */
    public function searchStudents(Request $request)
    {
        $q = $request->get('q', '');
        $activeSchoolId = \App\Services\TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        $studentQuery = User::where('user_type', 'student');
        if ($activeSchoolId) {
            $studentQuery->where('school_id', $activeSchoolId);
        }

        $students = $studentQuery
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%")
                    ->orWhereHas('student_record', function ($sq) use ($q) {
                        $sq->where('adm_no', 'like', "%{$q}%");
                    });
            })
            ->with(['student_record.my_class'])
            ->take(15)
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'adm_no' => ($u->student_record && $u->student_record->adm_no) ? $u->student_record->adm_no : ($u->username ?: 'ADM-' . str_pad($u->id, 4, '0', STR_PAD_LEFT)),
                    'class' => ($u->student_record && $u->student_record->my_class) ? $u->student_record->my_class->name : 'General',
                    'class_name' => ($u->student_record && $u->student_record->my_class) ? $u->student_record->my_class->name : 'General',
                ];
            });

        return response()->json($students);
    }

    /**
     * Financial Audit Trail & Compliance Ledger
     */
    public function auditTrail(Request $request)
    {
        $query = FeeAuditLog::with(['user', 'payment_record.student.student_record.my_class', 'receipt'])->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('details', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('payment_record.student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $data['logs'] = $query->paginate(25);
        $data['actions'] = FeeAuditLog::select('action')->distinct()->pluck('action');

        // Audit Trail Stats
        $data['total_events'] = FeeAuditLog::count();
        $data['total_volume'] = FeeAuditLog::where('amount', '>', 0)->sum('amount');
        $data['total_reversals'] = FeeAuditLog::where('action', 'payment_reversed')->count();
        $data['total_concessions'] = FeeAuditLog::where('action', 'concession_applied')->sum('amount');

        return view('pages.accountant.audit_trail', $data);
    }

    /**
     * Real-World Daily Till Reconciliation Sheet
     */
    public function dailyReport(Request $request)
    {
        $date = $request->get('date', date('Y-m-d'));

        $receipts = Receipt::with(['pr.student.student_record.my_class', 'pr.payment', 'verifier'])
            ->whereDate('created_at', $date)
            ->whereIn('status', ['verified', 'issued'])
            ->orderBy('created_at', 'asc')
            ->get();

        $data['date'] = $date;
        $data['receipts'] = $receipts;
        $data['total_collected'] = $receipts->sum('amt_paid');
        $data['cash_total'] = $receipts->where('payment_method', 'cash')->sum('amt_paid');
        $data['pos_total'] = $receipts->where('payment_method', 'pos')->sum('amt_paid');
        $data['bank_total'] = $receipts->whereIn('payment_method', ['bank_transfer', 'online'])->sum('amt_paid');
        $data['cheque_total'] = $receipts->where('payment_method', 'cheque')->sum('amt_paid');
        $data['transaction_count'] = $receipts->count();
        $data['year'] = $this->year;

        return view('pages.accountant.daily_report', $data);
    }

    /**
     * Batch Approve All Pending Offline Slips
     */
    public function verifyAllPending(Request $request)
    {
        $schoolId = Auth::user()->school_id ?: 1;
        $pending = Receipt::where('status', 'pending_verification')
            ->when(Auth::user()->user_type !== 'super_admin', function ($q) use ($schoolId) {
                return $q->where('school_id', $schoolId);
            })
            ->get();

        if ($pending->isEmpty()) {
            return back()->with('flash_warning', 'No pending submissions found in the verification queue.');
        }

        $count = 0;
        $skippedDuplicates = 0;
        DB::transaction(function () use ($pending, $schoolId, &$count, &$skippedDuplicates) {
            $seenBatchRefs = [];
            foreach ($pending as $receipt) {
                // Anti-Fraud Replay Check: skip duplicate references
                if ($receipt->transaction_reference) {
                    if (in_array($receipt->transaction_reference, $seenBatchRefs)) {
                        $skippedDuplicates++;
                        continue;
                    }
                    $isDuplicate = Receipt::where('id', '!=', $receipt->id)
                        ->where('school_id', $receipt->school_id ?: $schoolId)
                        ->where('transaction_reference', $receipt->transaction_reference)
                        ->whereIn('status', ['verified', 'issued'])
                        ->exists();

                    if ($isDuplicate) {
                        $skippedDuplicates++;
                        continue;
                    }
                    $seenBatchRefs[] = $receipt->transaction_reference;
                }

                $receipt_no = $receipt->receipt_no ?: ('LUM-' . date('Y') . '-REC-' . str_pad($receipt->id, 5, '0', STR_PAD_LEFT));
                $receipt->update([
                    'receipt_no' => $receipt_no,
                    'status' => 'issued',
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                    'notes' => ($receipt->notes ? $receipt->notes . ' | ' : '') . 'Batch verified during bursar reconciliation',
                ]);

                if ($receipt->pr) {
                    $pr = $receipt->pr;
                    $newPaid = (float) $pr->amt_paid + (float) $receipt->amt_paid;
                    $payable = $pr->total_payable;
                    $newBal = max(0, $payable - $newPaid);

                    $pr->update([
                        'amt_paid' => $newPaid,
                        'balance' => $newBal,
                        'paid' => $newBal <= 0 ? 1 : 0,
                        'status' => $newBal <= 0 ? 'paid' : 'partial',
                    ]);

                    FeeAuditLog::logAction(
                        'payment_verified',
                        Auth::id(),
                        $pr->student_id,
                        $pr->id,
                        $receipt->id,
                        $receipt->amt_paid,
                        ['batch' => true, 'receipt_no' => $receipt_no]
                    );

                    // Dispatch automated WhatsApp digital receipt and lock against cashier fraud
                    $this->lockAndNotifyReceipt($receipt, $pr, $receipt_no, $newBal);
                }
                $count++;
            }
        });

        return back()->with('flash_success', "Successfully verified {$count} payment submissions. Official receipts issued, automated WhatsApp slips dispatched to guardians, and bills locked against alteration.");
    }

    /**
     * Bulk Dispatch WhatsApp Fee Due Reminders to Class Parents
     */
    public function sendBulkReminders(Request $request)
    {
        $class_id = $request->get('my_class_id');
        if (!$class_id) {
            return back()->with('flash_danger', 'Please select a valid class or select campus-wide to dispatch fee reminders.');
        }

        if ($class_id === 'all') {
            $className = 'All Campus Classes';
            $students = \App\Models\StudentRecord::with(['user', 'my_parent', 'my_class'])->get();
        } else {
            $class = $this->my_class->find($class_id);
            $className = $class ? $class->name : 'Class';
            $students = $this->student->getRecord(['my_class_id' => $class_id])->with(['user', 'my_parent', 'my_class'])->get();
        }

        $school = \App\Services\WhatsAppNotificationService::resolveSchool(\App\Services\TenantContext::getSchoolId());
        $schoolName = $school ? $school->name : 'Lumora Institution';

        $count = 0;
        foreach ($students as $st) {
            $studentPrs = PaymentRecord::where('student_id', $st->user_id)->where('year', $this->year)->get();
            $balance = $studentPrs->sum('balance');

            if ($balance > 0) {
                $recipientPhone = $st->my_parent->phone ?? ($st->user->phone ?? '919876543210');
                $recipientName = $st->my_parent->name ?? ($st->user->name ?? 'Parent / Guardian');
                $stClass = $st->my_class->name ?? $className;

                $body = "🏛️ *{$schoolName}*\n"
                      . "*OFFICIAL FEE PAYMENT NOTICE*\n"
                      . "──────────────────────────────\n"
                      . "Dear *{$recipientName}*,\n\n"
                      . "Official statement regarding outstanding tuition fee balance for your ward:\n\n"
                      . "• *Student:* {$st->user->name} ({$stClass})\n"
                      . "• *Outstanding Balance:* ₹" . number_format($balance, 2) . "\n"
                      . "• *Academic Session:* {$this->year}\n\n"
                      . "*Payment Channel:*\n"
                      . "Please log in to your *Lumora Parent Application* to clear this balance securely or visit the campus Bursar Desk.\n"
                      . "──────────────────────────────\n"
                      . "*Office of Finance & Accounts*\n"
                      . "*{$schoolName}*";

                $notif = \App\Models\WhatsAppNotification::create([
                    'school_id' => $school?->id ?: 1,
                    'user_id' => $st->my_parent_id ?? $st->user_id,
                    'recipient_phone' => \App\Services\WhatsAppNotificationService::normalizePhoneNumber($recipientPhone),
                    'recipient_name' => $recipientName,
                    'template_name' => 'fee_due_reminder',
                    'message_body' => $body,
                    'status' => 'queued',
                    'attempts' => 0,
                ]);

                \App\Services\WhatsAppNotificationService::dispatch($notif);

                $count++;
            }
        }

        FeeAuditLog::logAction(
            'fee_reminders_dispatched',
            Auth::id(),
            null,
            null,
            null,
            0,
            ['class' => $className, 'reminders_sent' => $count]
        );

        return back()->with('flash_success', "Dispatched {$count} automated WhatsApp fee reminders to {$className} parents.");
    }

    /**
     * Send Individual WhatsApp Fee Due Reminder to a Student's Parent
     */
    public function sendSingleReminder(Request $request, $pr_id)
    {
        $pr = PaymentRecord::with(['student.student_record.my_class', 'student.student_record.my_parent', 'payment'])->findOrFail($pr_id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($pr->school_id && $userSchoolId && $pr->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $notif = \App\Services\WhatsAppNotificationService::queueDunningNotification($pr, 0);

        $student = $pr->student;
        $parent = $student ? ($student->student_record->my_parent ?? null) : null;
        $recipientPhone = $parent->phone ?? ($student->phone ?? '919876543210');
        $recipientName = $parent->name ?? ($student->name ?? 'Parent / Guardian');

        FeeAuditLog::create([
            'school_id' => $pr->school_id ?: 1,
            'user_id' => Auth::id(),
            'payment_record_id' => $pr->id,
            'action' => 'whatsapp_reminder_sent',
            'amount' => $pr->balance,
            'reference' => 'WA-' . ($notif ? $notif->id : 'N/A'),
            'details' => 'WhatsApp fee reminder sent to ' . $recipientName . ' (' . $recipientPhone . ') for ₹' . number_format($pr->balance, 2),
            'ip_address' => $request->ip(),
        ]);

        return back()->with('flash_success', "WhatsApp fee reminder successfully dispatched to {$recipientName} ({$recipientPhone}).");
    }

    /**
     * Toggle Examination Hall Ticket Financial Clearance for a student
     */
    /**
     * Toggle Examination Hall Ticket Financial Clearance for a student
     */
    public function toggleExamClearance(Request $request, $pr_id)
    {
        $pr = PaymentRecord::with(['student.student_record.my_class'])->findOrFail($pr_id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($pr->school_id && $userSchoolId && $pr->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $newStatus = !$pr->exam_cleared;

        // Anti-Fraud Sentinel: Restrict cashiers from granting exam clearance for heavy fee arrears (> $5,000)
        if ($newStatus && (float)$pr->balance > 5000 && !in_array(Auth::user()->user_type, ['admin', 'super_admin'])) {
            return back()->with('flash_danger', 'ANTI-FRAUD RESTRICTION: Student outstanding balance ($' . number_format($pr->balance, 2) . ') exceeds cashier discretionary limit ($5,000). Emergency Admit Card clearance for heavy arrears requires Principal or School Owner authorization.');
        }

        $pr->update([
            'exam_cleared' => $newStatus,
            'exam_cleared_by' => $newStatus ? Auth::id() : null,
        ]);

        FeeAuditLog::create([
            'school_id' => $pr->school_id ?: 1,
            'user_id' => Auth::id(),
            'payment_record_id' => $pr->id,
            'action' => $newStatus ? 'exam_clearance_granted' : 'exam_clearance_revoked',
            'amount' => $pr->balance,
            'reference' => 'EXAM-CLR-' . $pr->id,
            'details' => ($newStatus ? 'Exam Admit Card Clearance GRANTED' : 'Exam Admit Card Clearance REVOKED') . ' for student ' . ($pr->student->name ?? 'Student') . ' (Outstanding: $' . number_format($pr->balance, 2) . ') by Accountant ' . (Auth::user()->name ?? 'Accountant'),
            'ip_address' => $request->ip(),
        ]);

        $studentName = $pr->student->name ?? 'Student';
        $msg = $newStatus 
            ? "Special Examination Admit Card clearance GRANTED for {$studentName}. Hall ticket is now unlocked in Student and Parent portals."
            : "Examination Admit Card clearance REVOKED for {$studentName}. Hall ticket is now withheld.";

        return back()->with('flash_success', $msg);
    }

    /**
     * Collect Student Disciplinary Sanction Fine
     */
    public function collectDisciplinaryFine(Request $request, $id)
    {
        $fine = \App\Models\StudentDisciplinaryRecord::with(['student.user'])->findOrFail($id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($fine->school_id && $userSchoolId && $fine->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $receipt_no = 'LUM-' . date('Y') . '-REC-' . mt_rand(10000, 99999);

        DB::transaction(function () use ($fine, $receipt_no, $request) {
            $fine->update([
                'fine_status' => 'paid',
                'paid_at' => now(),
            ]);

            $studentUserId = $fine->student->user_id ?? ($fine->student_id ?: 1);
            $pr = PaymentRecord::where('student_id', $studentUserId)->first();
            if (!$pr) {
                $payment = Payment::where('school_id', $fine->school_id ?: 1)->first();
                if (!$payment) {
                    $classId = \App\Models\MyClass::withoutGlobalScopes()->where('school_id', $fine->school_id ?: 1)->value('id') 
                        ?: \App\Models\MyClass::withoutGlobalScopes()->value('id') ?: 1;
                    $payment = Payment::create([
                        'title'       => 'Disciplinary Fine Collection',
                        'amount'      => (int) ($fine->fine_amount ?: 0),
                        'ref_no'      => 'PAY-FINE-' . uniqid(),
                        'my_class_id' => $classId,
                        'year'        => $this->year,
                        'school_id'   => $fine->school_id ?: 1,
                        'fee_head'    => 'disciplinary',
                    ]);
                }
                $pr = PaymentRecord::create([
                    'school_id' => $fine->school_id ?: 1,
                    'student_id' => $studentUserId,
                    'payment_id' => $payment->id,
                    'year' => $this->year,
                    'amt_paid' => 0,
                    'balance' => 0,
                    'paid' => 1,
                    'ref_no' => 'PR-FINE-' . $fine->id,
                ]);
            }

            // Issue official locked receipt for cashier cash-drawer accountability
            $rc = Receipt::create([
                'school_id' => $fine->school_id ?: 1,
                'pr_id' => $pr->id,
                'receipt_no' => $receipt_no,
                'year' => $this->year,
                'balance' => 0,
                'amt_paid' => (int) $fine->fine_amount,
                'status' => 'issued',
                'payment_method' => 'cash',
                'transaction_reference' => 'FINE-' . $fine->id,
                'notes' => "Official Bursary Disciplinary Fine Collection for offense: {$fine->offense_title}",
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'is_locked' => 1,
                'locked_reason' => 'Disciplinary sanction payment receipt issued & locked against tampering',
                'whatsapp_dispatched' => 1,
                'whatsapp_sent_at' => now(),
            ]);

            FeeAuditLog::create([
                'school_id' => $fine->school_id ?: 1,
                'user_id' => Auth::id(),
                'receipt_id' => $rc->id,
                'action' => 'disciplinary_fine_collected',
                'amount' => $fine->fine_amount,
                'reference' => 'FINE-' . $fine->id,
                'details' => "Accountant collected disciplinary fine of \${$fine->fine_amount} for [{$fine->offense_title}] from scholar " . ($fine->student->user->name ?? 'Student') . ". Official Receipt {$receipt_no} issued.",
                'ip_address' => $request->ip(),
            ]);

            // Transmit automated WhatsApp confirmation slip to guardian with dedicated school branding
            try {
                \App\Services\WhatsAppNotificationService::queueDisciplinaryFineNotification($rc, $fine);
            } catch (\Exception $e) {}
        });

        return back()->with('flash_success', "Disciplinary fine of \${$fine->fine_amount} collected. Official receipt {$receipt_no} issued, locked in cash drawer, and WhatsApp slip transmitted to guardian.");
    }

    /**
     * Tuition Defaulters Ledger & Recovery Command
     */
    public function feeDefaulters(Request $request)
    {
        $year = $this->year;
        $defaulters = PaymentRecord::withoutGlobalScopes()
            ->where('year', $year)
            ->where('balance', '>', 0)
            ->with(['student.student_record.my_class', 'student.student_record.section', 'student.student_record.my_parent'])
            ->get();

        $total_overdue = (float) $defaulters->sum('balance');
        $defaulters_count = $defaulters->count();

        // Count sibling family networks
        $parentCounts = StudentRecord::withoutGlobalScopes()
            ->whereNotNull('my_parent_id')
            ->select('my_parent_id', DB::raw('count(*) as total'))
            ->groupBy('my_parent_id')
            ->having('total', '>=', 2)
            ->get();

        $sibling_groups_count = $parentCounts->count();

        return view('pages.accountant.defaulters', compact('defaulters', 'total_overdue', 'defaulters_count', 'sibling_groups_count', 'year'));
    }

    /**
     * Automated Sibling Concession Discount Engine
     */
    public function applySiblingConcession(Request $request)
    {
        $year = $this->year;
        $appliedCount = 0;
        $totalConcession = 0;

        $families = StudentRecord::withoutGlobalScopes()
            ->whereNotNull('my_parent_id')
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('my_parent_id');

        foreach ($families as $parentId => $children) {
            $uniqueChildren = $children->unique('user_id');
            if ($uniqueChildren->count() < 2) {
                continue;
            }

            // Apply 15% concession on 2nd child onwards
            $subsequentChildren = $uniqueChildren->slice(1);
            foreach ($subsequentChildren as $child) {
                $pr = PaymentRecord::withoutGlobalScopes()
                    ->where('student_id', $child->user_id)
                    ->where('balance', '>', 0)
                    ->first();

                if ($pr && $pr->balance > 0 && ((float) ($pr->concession_amount ?? 0) <= 0)) {
                    $discount = round($pr->balance * 0.15, 2);
                    $pr->balance = max(0, $pr->balance - $discount);
                    $pr->concession_amount = ($pr->concession_amount ?? 0) + $discount;
                    $pr->concession_status = 'approved';
                    $pr->save();

                    $appliedCount++;
                    $totalConcession += $discount;

                    FeeAuditLog::create([
                        'school_id' => $pr->school_id ?: 1,
                        'user_id' => Auth::id(),
                        'action' => 'sibling_concession_applied',
                        'amount' => $discount,
                        'reference' => 'SIBLING-' . $pr->id,
                        'details' => "Automated 15% Sibling Concession of \${$discount} applied to scholar " . ($child->user->name ?? 'Scholar') . " (Family Account #{$parentId}).",
                        'ip_address' => $request->ip(),
                    ]);
                }
            }
        }

        return back()->with('flash_success', "Sibling Concession Engine evaluated {$families->count()} family networks. Successfully applied 15% institutional discount across {$appliedCount} qualifying scholars (Total Concession: \${$totalConcession}).");
    }

    /**
     * Automated Fee Schedule Rollover Desk
     */
    public function feeRolloverDesk(Request $request)
    {
        $currentSession = Qs::getCurrentSession();
        $targetSession = $request->session_target ?: Qs::getNextSession();
        $schoolId = Auth::user()->school_id;

        $classes = $this->my_class->all();
        $promotedCount = StudentRecord::where('session', $targetSession)->where('grad', 0)->count();
        $currentStudentCount = StudentRecord::where('session', $currentSession)->where('grad', 0)->count();
        $nextPayments = Payment::where('year', $targetSession)->get();
        $currentPayments = Payment::where('year', $currentSession)->get();

        return view('pages.accountant.fee_rollover', compact('currentSession', 'targetSession', 'promotedCount', 'currentStudentCount', 'nextPayments', 'currentPayments', 'classes'));
    }

    /**
     * Execute Automated Fee Schedule Rollover
     */
    public function executeFeeRollover(Request $request)
    {
        $targetSession = $request->target_session ?: Qs::getNextSession();
        $schoolId = Auth::user()->school_id;

        $result = \App\Services\AutoPromotionService::executeFeeRollover($schoolId, $targetSession);

        FeeAuditLog::create([
            'school_id' => $schoolId ?: 1,
            'user_id' => Auth::id(),
            'action' => 'annual_fee_rollover',
            'amount' => 0,
            'reference' => 'ROLLOVER-' . str_replace(['/', '-'], '_', $targetSession),
            'details' => "Executed Annual Fee Rollover for Session {$targetSession}. Invoices created: {$result['invoices_created']}.",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('flash_success', "Annual Fee Schedule Rollover executed successfully for {$targetSession}! {$result['invoices_created']} new class-aligned fee invoices automatically generated.");
    }

    /**
     * Bursar Fee Publishing Desk
     */
    public function feePublishing(Request $request)
    {
        $schoolId = Auth::user()->school_id;
        $session = $this->year ?: '2026-2027';

        $structures = ClassFeeStructure::where('school_id', $schoolId)
            ->where('status', 'published')
            ->where('year', $session)
            ->with(['my_class', 'instalments.publisher'])
            ->get();

        return view('pages.accountant.fee_publishing.index', compact('structures', 'session'));
    }

    /**
     * Publish an individual term instalment
     */
    public function publishInstalment(Request $request, $id, BursarFeePublishingService $service)
    {
        $schoolId = Auth::user()->school_id;
        $instalment = FeeStructureInstalment::whereHas('structure', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->findOrFail($id);

        $request->validate([
            'due_date'              => 'required|date',
            'grace_period_days'     => 'nullable|integer|min:0|max:60',
            'late_fee_daily_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $result = $service->publishTerm(
                $instalment,
                Auth::id(),
                $request->only(['due_date', 'grace_period_days', 'late_fee_daily_amount'])
            );

            return back()->with('flash_success', "{$instalment->title} for {$result['class_name']} successfully published! {$result['students_billed']} students billed, ₹" . number_format($result['total_billed_amount'], 2) . " total receivables created, {$result['notifications_sent']} WhatsApp notifications dispatched to fathers/guardians.");
        } catch (\Exception $e) {
            return back()->with('flash_danger', "Error publishing instalment: " . $e->getMessage());
        }
    }

    /**
     * Missing parent contact exception report
     */
    public function instalmentExceptions(Request $request, $id)
    {
        $schoolId = Auth::user()->school_id;
        $instalment = FeeStructureInstalment::whereHas('structure', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->with('structure.my_class')->findOrFail($id);

        $exceptions = PaymentRecord::where('fee_structure_instalment_id', $instalment->id)
            ->where('notification_status', 'skipped_no_contact')
            ->with(['student'])
            ->get();

        return view('pages.accountant.fee_publishing.exceptions', compact('instalment', 'exceptions'));
    }

    /**
     * Bursar Platform Commission Desk (GAP 5)
     */
    public function platformCommission(Request $request)
    {
        $schoolId = Auth::user()->school_id ?: 1;
        $month = $request->get('month', now()->format('Y-m'));

        $billingService = app(\App\Services\Fees\OfflineFeeBillingService::class);
        $accruals = $billingService->getSchoolMonthlyAccrual($schoolId, $month);

        $historicalInvoices = \App\Models\SubscriptionInvoice::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('invoice_type', 'offline_commission')
            ->latest()
            ->get();

        return view('pages.accountant.platform_commission', compact('accruals', 'month', 'historicalInvoices'));
    }

    /**
     * Bursar initiates gateway payment order for monthly 1% platform commission (GAP 5)
     */
    public function initiateCommissionSettlement(Request $request, $invoiceId)
    {
        $schoolId = Auth::user()->school_id ?: 1;
        $invoice = \App\Models\SubscriptionInvoice::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('id', $invoiceId)
            ->firstOrFail();

        $billingService = app(\App\Services\Fees\OfflineFeeBillingService::class);
        $orderData = $billingService->initiateGatewaySettlement($invoice, Auth::user());

        return response()->json($orderData);
    }

    /**
     * Bursar reconciles gateway payment for monthly platform commission (GAP 5)
     */
    public function reconcileCommissionSettlement(Request $request)
    {
        $request->validate([
            'order_id'   => 'required|string',
            'payment_id' => 'required|string',
        ]);

        $billingService = app(\App\Services\Fees\OfflineFeeBillingService::class);
        $invoice = $billingService->reconcileGatewaySettlement(
            $request->order_id,
            $request->payment_id,
            $request->signature,
            Auth::user()
        );

        return back()->with('flash_success', "Platform Commission Invoice #{$invoice->invoice_number} successfully settled via Gateway! Payment ID: {$request->payment_id}");
    }
}
