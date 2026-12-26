<?php

namespace App\Http\Controllers\Accountant;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\ClassFeeStructure;
use App\Models\FeeAuditLog;
use App\Models\FeeStructureInstalment;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\SchoolExpense;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\SubscriptionInvoice;
use App\Models\WhatsAppNotification;
use App\Repositories\MyClassRepo;
use App\Services\AutoPromotionService;
use App\Services\DocumentStorageService;
use App\Services\Fees\BursarFeePublishingService;
use App\Services\Fees\OfflineFeeBillingService;
use App\Services\Fees\ParentContactResolutionService;
use App\Services\OfflinePaymentService;
use App\Services\SpreadsheetExportService;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use App\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AccountantController extends Controller
{
    protected MyClassRepo $my_class;
    protected ?string $year;

    public function __construct(MyClassRepo $my_class)
    {
        $this->my_class = $my_class;
        $this->year = Qs::getCurrentSession();

        $this->middleware('teamAccount')->except(['receiptVoucher', 'receiptVoucherPdf', 'downloadEvidence']);
    }

    /**
     * Accountant Desk Financial Dashboard
     */
    public function dashboard()
    {
        $data['year'] = $this->year;

        // Financial KPIs for the active academic session
        $methodsBreakdown = Receipt::where('year', $this->year)
            ->whereIn('status', ['verified', 'issued'])
            ->select('payment_method', DB::raw('SUM(amt_paid) as total'), DB::raw('COUNT(id) as count'))
            ->groupBy('payment_method')
            ->get();
        $data['total_collected'] = (float) $methodsBreakdown->sum('total');

        $data['today_collected'] = (float) Receipt::where('year', $this->year)
            ->whereIn('status', ['verified', 'issued'])
            ->whereDate('created_at', today())
            ->sum('amt_paid');

        $pendingStats = Receipt::where('status', 'pending_verification')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amt_paid), 0) as total')
            ->first();
        $data['pending_verifications_count'] = (int) ($pendingStats->count ?? 0);
        $data['pending_verifications_sum'] = (float) ($pendingStats->total ?? 0);

        $prTotals = PaymentRecord::where('year', $this->year)
            ->selectRaw('COALESCE(SUM(balance), 0) as total_outstanding, COALESCE(SUM(concession_amount), 0) as total_concessions')
            ->toBase()
            ->first();
        $data['total_outstanding'] = (float) ($prTotals->total_outstanding ?? 0);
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

        // Payment Methods Breakdown (reuses aggregated collection query above)
        $data['methods_breakdown'] = $methodsBreakdown;
        $data['cash_collected'] = (float) $methodsBreakdown->where('payment_method', 'cash')->sum('total');
        $data['pos_collected'] = (float) $methodsBreakdown->where('payment_method', 'pos')->sum('total');
        $data['bank_collected'] = (float) $methodsBreakdown->whereIn('payment_method', ['bank_transfer', 'online'])->sum('total');
        $data['total_concessions'] = (float) ($prTotals->total_concessions ?? 0);

        // Recent Audit Logs
        $data['recent_audit_logs'] = FeeAuditLog::with(['user', 'payment_record.student'])
            ->latest()
            ->take(8)
            ->get();

        // Breakdown by fee head with billed vs collected (single aggregated query)
        $paymentsByHead = Payment::where('year', $this->year)->get();
        $collectedByPaymentId = $paymentsByHead->isNotEmpty()
            ? Receipt::where('receipts.year', $this->year)
                ->whereIn('receipts.status', ['verified', 'issued'])
                ->join('payment_records', 'receipts.pr_id', '=', 'payment_records.id')
                ->whereIn('payment_records.payment_id', $paymentsByHead->pluck('id'))
                ->selectRaw('payment_records.payment_id, COALESCE(SUM(receipts.amt_paid), 0) as collected')
                ->groupBy('payment_records.payment_id')
                ->pluck('collected', 'payment_records.payment_id')
            : collect();

        $data['fee_heads_summary'] = $paymentsByHead->groupBy('fee_head')->map(function ($group, $head) use ($collectedByPaymentId) {
            $headBilled = $group->sum('amount');
            $headCollected = (float) $group->sum(fn ($payment) => (float) ($collectedByPaymentId[$payment->id] ?? 0));

            return (object) [
                'fee_head' => $head ?: 'tuition',
                'count' => $group->count(),
                'total_amount' => $headBilled,
                'collected_amount' => $headCollected,
                'collection_pct' => $headBilled > 0 ? min(100, round(($headCollected / $headBilled) * 100, 1)) : 0,
            ];
        })->values();

        // Classes for Quick Filters & Modals
        $data['my_classes'] = $this->my_class->all();
        $data['fee_structures'] = $paymentsByHead;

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

        if (ctype_digit((string) $request->input('class_id'))) {
            $classId = (int) $request->input('class_id');
            $query->whereHas('pr.student.student_record', function ($sq) use ($classId) {
                $sq->where('my_class_id', $classId);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('transaction_reference', $like, "%{$search}%")
                    ->orWhere('receipt_no', $like, "%{$search}%")
                    ->orWhere('notes', $like, "%{$search}%")
                    ->orWhereHas('pr.student', function ($sq) use ($search, $like) {
                        $sq->where('name', $like, "%{$search}%")
                            ->orWhere('username', $like, "%{$search}%");
                    })
                    ->orWhereHas('pr.student.student_record', function ($sq) use ($search, $like) {
                        $sq->where('adm_no', $like, "%{$search}%");
                    });
            });
        }

        $statusCounts = Receipt::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $data['receipts'] = $query->paginate(20);
        $data['status'] = $status;
        $data['pending_count'] = (int) ($statusCounts['pending_verification'] ?? 0);
        $data['verified_count'] = (int) (($statusCounts['verified'] ?? 0) + ($statusCounts['issued'] ?? 0));
        $data['rejected_count'] = (int) ($statusCounts['rejected'] ?? 0);
        $data['reversed_count'] = (int) ($statusCounts['reversed'] ?? 0);
        $data['total_count'] = (int) $statusCounts->sum();

        $data['my_classes'] = $this->my_class->all();

        // Cross-wiring: Disciplinary fines imposed by Principal awaiting Bursary clearance
        $data['pending_disciplinary_fines'] = StudentDisciplinaryRecord::with(['student.user', 'student.my_class'])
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
        $result = OfflinePaymentService::verifyReceipt(Auth::user(), (int) $id, $request->notes, $request->ip());
        if ($result['status_code'] === 403) {
            abort(403, $result['message']);
        }
        if (!empty($result['warning'])) {
            return back()->with('flash_warning', $result['message']);
        }
        if (!$result['ok']) {
            return back()->with('flash_danger', $result['message']);
        }
        return back()->with('flash_success', $result['message']);
    }

    /**
     * Reject an offline submission with mandatory reason
     */
    public function reject(Request $request, $id)
    {
        $this->validate($request, [
            'rejection_reason' => 'required|string|min:3',
        ]);

        $result = OfflinePaymentService::rejectReceipt(Auth::user(), (int) $id, (string) $request->rejection_reason, $request->ip());
        if ($result['status_code'] === 403) {
            abort(403, $result['message']);
        }
        if (!$result['ok']) {
            return back()->with('flash_danger', $result['message']);
        }
        return back()->with('flash_success', $result['message']);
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
        $this->assertSameSchool($receipt->school_id);

        // Anti-Fraud Sentinel Lock: Once accepted and WhatsApp slip sent, cashier cannot unilaterally reverse
        if ($receipt->is_locked || $receipt->whatsapp_dispatched || in_array($receipt->status, ['verified', 'issued'])) {
            $receipt->update([
                'reversal_requested' => 1,
                'reversal_request_reason' => $request->reversal_reason,
                'reversal_requested_by' => Auth::id(),
            ]);

            FeeAuditLog::create([
                'school_id' => $receipt->school_id ?: Auth::user()?->school_id,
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
    protected function lockAndNotifyReceipt(Receipt $receipt, ?string $receiptNo = null)
    {
        try {
            if (empty($receipt->receipt_no) && $receiptNo) {
                $receipt->update(['receipt_no' => $receiptNo]);
            }
            WhatsAppNotificationService::queueReceiptNotification($receipt, 'payment_receipt_issued');
        } catch (Throwable $e) {
            Log::warning('lockAndNotifyReceipt WhatsApp enqueue failed for receipt #' . $receipt->id . ': ' . $e->getMessage());
            $receipt->update([
                'is_locked' => true,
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
        $this->assertSameSchool($pr->school_id);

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
                'school_id' => $pr->school_id ?: Auth::user()?->school_id,
                'user_id' => Auth::id(),
                'payment_record_id' => $pr->id,
                'action' => 'concession_requested',
                'amount' => $concession,
                'reference' => $pr->ref_no,
                'details' => 'ANTI-FRAUD CONTROL: Accountant submitted concession requisition of ₹' . number_format($concession, 2) . '. Student ledger balance frozen without modification pending Principal/Owner dual authorization. Notes: ' . ($request->notes ?: 'Administrative request'),
                'ip_address' => $request->ip(),
            ]);

            return back()->with('flash_success', 'Concession requisition of ₹' . number_format($concession, 2) . ' submitted for Principal / School Owner authorization. Student ledger balance remains unchanged until co-signed.');
        }

        DB::transaction(function () use ($pr, $concession, $request) {
            $lockedPr = PaymentRecord::where('id', $pr->id)->lockForUpdate()->firstOrFail();
            $lockedPr->concession_amount = $concession;
            $lockedPr->concession_status = 'approved';
            $lockedPr->concession_approved_by = Auth::id();

            $payable = max(0, ($lockedPr->payment ? (float) $lockedPr->payment->amount : 0) - $concession + (float) $lockedPr->late_fee_amount);
            $total_paid = (float) $lockedPr->amt_paid;
            $balance = max(0, $payable - $total_paid);

            $lockedPr->balance = $balance;
            $lockedPr->paid = $balance <= 0 ? 1 : 0;
            $lockedPr->status = $balance <= 0 ? 'paid' : ($total_paid > 0 ? 'partial' : 'pending');
            $lockedPr->save();

            FeeAuditLog::create([
                'school_id' => $lockedPr->school_id ?: Auth::user()?->school_id,
                'user_id' => Auth::id(),
                'payment_record_id' => $lockedPr->id,
                'action' => 'concession_applied',
                'amount' => $concession,
                'reference' => $lockedPr->ref_no,
                'details' => 'Administrative concession/scholarship of ₹' . number_format($concession, 2) . ' authorized by ' . Auth::user()->name . '. Notes: ' . ($request->notes ?: 'Scholarship authorization'),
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

        $schoolId = TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        $studentUser = User::where('id', $request->student_id)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->firstOrFail();

        $studentId = $studentUser->id;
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
                $firstPayment = Payment::where('year', $this->year)
                    ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                    ->first();
                if (!$firstPayment) {
                    return back()->with('flash_danger', 'No fee schedule found for this school and session.');
                }
                $paymentId = $firstPayment->id;
            }
        }

        $payment = Payment::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->findOrFail($paymentId);

        $pr = PaymentRecord::firstOrCreate(
            [
                'student_id' => $studentId,
                'payment_id' => $paymentId,
                'year' => $this->year,
            ],
            [
                'school_id' => $payment->school_id ?: $schoolId,
                'amt_paid' => 0,
                'balance' => $payment->amount,
                'paid' => 0,
                'concession_amount' => 0,
                'status' => 'pending',
                'ref_no' => 'PR-' . strtoupper(substr(md5(uniqid()), 0, 10)),
            ]
        );

        $receiptNo = $this->generateUniqueReceiptNumber();
        $txRef = $request->transaction_reference ?: ($request->reference_no ?: ('COUNTER-' . strtoupper(Str::random(8))));

        $overpaid = false;
        DB::transaction(function () use ($pr, $amtPaid, $receiptNo, $txRef, $method, $request, $schoolId, &$overpaid) {
            $lockedPr = PaymentRecord::where('id', $pr->id)->lockForUpdate()->firstOrFail();
            $currentBal = (float) $lockedPr->balance;
            if ($currentBal <= 0 || $amtPaid > ($currentBal + 0.01)) {
                $overpaid = true;
                return;
            }
            $newPaid = (float) $lockedPr->amt_paid + $amtPaid;
            $payable = $lockedPr->total_payable;
            $newBalance = max(0, $payable - $newPaid);
            $isPaid = $newBalance <= 0 ? 1 : 0;
            $status = $newBalance <= 0 ? 'paid' : 'partial';

            $lockedPr->update([
                'amt_paid' => $newPaid,
                'balance' => $newBalance,
                'paid' => $isPaid,
                'status' => $status,
                'exam_cleared' => $isPaid ? 1 : (int) ($lockedPr->exam_cleared ?? 0),
            ]);

            $rc = Receipt::create([
                'school_id' => $lockedPr->school_id ?: Auth::user()?->school_id,
                'pr_id' => $lockedPr->id,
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
                'school_id' => $lockedPr->school_id ?: $schoolId,
                'user_id' => Auth::id(),
                'payment_record_id' => $lockedPr->id,
                'receipt_id' => $rc->id,
                'action' => 'payment_recorded',
                'amount' => $amtPaid,
                'reference' => $receiptNo,
                'details' => 'Direct counter payment of ₹' . number_format($amtPaid, 2) . ' received via ' . strtoupper($request->payment_method ?: $method) . '. Official receipt ' . $receiptNo . ' issued.',
                'ip_address' => $request->ip(),
            ]);

            // Dispatch automated WhatsApp digital receipt and lock against cashier fraud
            $this->lockAndNotifyReceipt($rc, $receiptNo);
        });

        if ($overpaid) {
            return back()->with('flash_danger', 'Payment amount cannot exceed outstanding fee balance for this student.');
        }

        return back()->with('flash_success', 'Payment of ₹' . number_format($amtPaid, 2) . ' recorded successfully. Official receipt issued: ' . $receiptNo . ' (Automated WhatsApp slip transmitted to guardian & digitally locked against tampering).');
    }

    /**
     * Resolve and authorize receipt access across tenant & role boundaries.
     */
    protected function authorizeReceipt($id): Receipt
    {
        $receipt = Receipt::withoutGlobalScopes()->with([
            'pr.student.student_record.my_class',
            'pr.student.student_record.section',
            'pr.payment',
            'verifier',
        ])->find($id);

        if (!$receipt) {
            abort(404, 'Receipt not found.');
        }

        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        if (!Qs::userIsSuperAdmin()) {
            $userSchoolId = $user->school_id;
            if (!$userSchoolId || ((int) $receipt->school_id !== (int) $userSchoolId)) {
                abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
            }
        }

        if ($user->user_type === 'student') {
            if (!$receipt->pr || (int) $receipt->pr->student_id !== (int) $user->id) {
                abort(403, 'SECURITY VIOLATION: Unauthorized access to another student receipt voucher.');
            }
        } elseif ($user->user_type === 'parent') {
            if (!$receipt->pr || !Qs::userIsMyChild($receipt->pr->student_id, $user->id)) {
                abort(403, 'SECURITY VIOLATION: Unauthorized access to receipt voucher.');
            }
        } elseif (!Qs::userIsTeamAccount() && !in_array($user->user_type, ['school_owner', 'admin', 'principal', 'super_admin', 'software_owner'], true)) {
            abort(403, 'SECURITY VIOLATION: Unauthorized role for receipt voucher access.');
        }

        return $receipt;
    }

    public function downloadEvidence($id)
    {
        $receipt = $this->authorizeReceipt($id);
        $path = $receipt->evidence_file;
        if (empty($path) || str_contains($path, '..')) {
            abort(404, 'Payment evidence file not found.');
        }

        if (Storage::disk('local')->exists($path)) {
            return response()->file(Storage::disk('local')->path($path));
        }
        if (Storage::disk('public')->exists($path)) {
            return response()->file(Storage::disk('public')->path($path));
        }
        $pubCandidate = public_path($path);
        if (file_exists($pubCandidate)) {
            return response()->file($pubCandidate);
        }

        abort(404, 'Payment evidence file not found.');
    }

    /**
     * Return receipt details for voucher modal or print
     */
    public function receiptVoucher($id)
    {
        $receipt = $this->authorizeReceipt($id);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'receipt' => [
                    'id' => $receipt->id,
                    'receipt_no' => $receipt->receipt_no ?: ('REC-' . str_pad($receipt->id, 5, '0', STR_PAD_LEFT)),
                    'date' => $receipt->verified_at ? Carbon::parse($receipt->verified_at)->format('M d, Y h:i A') : $receipt->created_at->format('M d, Y'),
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
     * Download Official Fee Receipt Voucher as A4 PDF.
     */
    public function receiptVoucherPdf($id)
    {
        $receipt = $this->authorizeReceipt($id);
        $receiptNo = $receipt->receipt_no ?: ('REC-' . str_pad($receipt->id, 5, '0', STR_PAD_LEFT));
        $filename = 'Receipt_Voucher_' . $receiptNo . '.pdf';

        return DocumentStorageService::downloadPdf('pages.accountant.receipt_voucher', compact('receipt'), $filename);
    }

    /**
     * Search students for counter payment modal
     */
    public function searchStudents(Request $request)
    {
        $q = $request->get('q', '');
        $activeSchoolId = $this->currentSchoolId();
        $studentQuery = User::where('user_type', 'student');
        if ($activeSchoolId) {
            $studentQuery->where('school_id', $activeSchoolId);
        }

        $like = Qs::likeOperator();
        $students = $studentQuery
            ->where(function ($query) use ($q, $like) {
                $query->where('name', $like, "%{$q}%")
                    ->orWhere('username', $like, "%{$q}%")
                    ->orWhereHas('student_record', function ($sq) use ($q, $like) {
                        $sq->where('adm_no', $like, "%{$q}%");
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
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('reference', $like, "%{$search}%")
                    ->orWhere('details', $like, "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search, $like) {
                        $uq->where('name', $like, "%{$search}%");
                    })
                    ->orWhereHas('payment_record.student', function ($sq) use ($search, $like) {
                        $sq->where('name', $like, "%{$search}%");
                    });
            });
        }

        $data['logs'] = $query->paginate(25);
        $data['actions'] = FeeAuditLog::select('action')->distinct()->pluck('action');

        // Audit Trail Stats
        $data['total_events'] = FeeAuditLog::count();
        $data['total_volume'] = FeeAuditLog::where('amount', '>', 0)->sum('amount');
        $data['total_reversals'] = FeeAuditLog::whereIn('action', ['payment_reversed', 'receipt_reversed', 'reversal_approved'])->count();
        $data['total_concessions'] = FeeAuditLog::where('action', 'concession_applied')->sum('amount');

        return view('pages.accountant.audit_trail', $data);
    }

    /**
     * Real-World Daily Till Reconciliation Sheet
     */
    public function dailyReport(Request $request)
    {
        $request->validate(['date' => 'nullable|date']);
        $date = Carbon::parse($request->input('date') ?: date('Y-m-d'))->toDateString();
        $receipts = $this->getDailyReceiptsForDate($date);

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

    public function exportDailyReport(Request $request)
    {
        $request->validate(['date' => 'nullable|date']);
        $date = Carbon::parse($request->input('date') ?: date('Y-m-d'))->toDateString();
        $format = strtolower((string) $request->get('format', 'xlsx'));
        $receipts = $this->getDailyReceiptsForDate($date);

        if ($format === 'tally_xml') {
            return response($this->buildTallyDaybookXml($receipts, $this->currentSchoolId()), 200, [
                'Content-Type' => 'application/xml; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="tally_daybook_' . $date . '.xml"',
            ]);
        }

        $headers = ['Receipt No', 'Timestamp', 'Scholar Name', 'Admission No', 'Class', 'Fee Head', 'Method', 'Transaction Ref', 'Amount Paid (INR)', 'Remaining Balance (INR)', 'Verified By'];
        $rows = $receipts->map(function ($rc) use ($date) {
            $sr = $rc->pr?->student?->student_record;
            return [
                $rc->receipt_no ?: ('REC-' . $rc->id),
                $rc->created_at ? $rc->created_at->format('d M Y H:i') : $date,
                $rc->pr?->student?->name ?? 'Scholar',
                $sr?->adm_no ?? 'N/A',
                trim(($sr?->my_class?->name ?? '') . ' ' . ($sr?->section?->name ?? '')),
                $rc->pr?->payment?->title ?? 'School Fees',
                strtoupper(str_replace('_', ' ', (string) $rc->payment_method)),
                $rc->transaction_reference ?: '-',
                (float) $rc->amt_paid,
                (float) $rc->balance,
                $rc->verifier?->name ?? 'Accounts Desk',
            ];
        })->all();

        $filename = 'daily_collection_register_' . $date;
        return $format === 'csv'
            ? SpreadsheetExportService::downloadCsv($filename, $headers, $rows)
            : SpreadsheetExportService::downloadXlsx($filename, 'Daily Collection', $headers, $rows);
    }

    protected function getDailyReceiptsForDate(string $date)
    {
        return Receipt::with(['pr.student.student_record.my_class', 'pr.student.student_record.section', 'pr.payment', 'verifier'])
            ->whereDate('created_at', $date)
            ->whereIn('status', ['verified', 'issued'])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Batch Approve All Pending Offline Slips
     */
    public function verifyAllPending(Request $request)
    {
        $schoolId = $this->currentSchoolId();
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
            foreach ($pending as $pendingReceipt) {
                $receipt = Receipt::where('id', $pendingReceipt->id)
                    ->where('status', 'pending_verification')
                    ->lockForUpdate()
                    ->first();
                if (!$receipt) {
                    continue;
                }
                $canonRef = Receipt::canonicalizeReference($receipt->transaction_reference);
                if ($canonRef) {
                    if (in_array($canonRef, $seenBatchRefs, true)) {
                        $skippedDuplicates++;
                        continue;
                    }
                    $isDuplicate = Receipt::where('id', '!=', $receipt->id)
                        ->where('school_id', $receipt->school_id ?: $schoolId)
                        ->where(function ($q) use ($receipt, $canonRef) {
                            $q->where('canonical_reference', $canonRef)
                              ->orWhere('transaction_reference', $receipt->transaction_reference);
                        })
                        ->whereIn('status', ['verified', 'issued'])
                        ->exists();

                    if ($isDuplicate) {
                        $skippedDuplicates++;
                        continue;
                    }
                    $seenBatchRefs[] = $canonRef;
                }

                $receipt_no = $receipt->receipt_no ?: ('LUM-' . date('Y') . '-REC-' . str_pad($receipt->id, 5, '0', STR_PAD_LEFT));
                $receipt->update([
                    'receipt_no' => $receipt_no,
                    'status' => 'issued',
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                    'notes' => ($receipt->notes ? $receipt->notes . ' | ' : '') . 'Batch verified during bursar reconciliation',
                ]);

                if (OfflineFeeBillingService::isOfflinePayment($receipt->payment_method)) {
                    app(OfflineFeeBillingService::class)->recordOfflineCommission($receipt);
                }

                if ($receipt->pr_id) {
                    $pr = PaymentRecord::where('id', $receipt->pr_id)->lockForUpdate()->first();
                    if ($pr) {
                        $fullPaid = (float) Receipt::where('pr_id', $pr->id)
                            ->whereIn('status', ['verified', 'issued'])
                            ->sum('amt_paid');
                        $partialPaid = (float) Receipt::where('pr_id', $pr->id)
                            ->where('status', 'partially_reversed')
                            ->with(['reversals' => fn ($q) => $q->withoutGlobalScopes()->where('status', 'completed')])
                            ->get()
                            ->sum(fn ($r) => max(0.0, (float) $r->amt_paid - (float) $r->reversals->sum('refunded_amount')));
                        $newPaid = round($fullPaid + $partialPaid, 2);
                        $payable = $pr->total_payable;
                        $newBal = max(0, $payable - $newPaid);
                        $isPaid = $newBal <= 0 ? 1 : 0;

                        $pr->update([
                            'amt_paid' => $newPaid,
                            'balance' => $newBal,
                            'paid' => $isPaid,
                            'status' => $isPaid ? 'paid' : ($newPaid > 0 ? 'partial' : 'pending'),
                            'exam_cleared' => $isPaid ? 1 : (int) ($pr->exam_cleared ?? 0),
                        ]);
                        $receipt->update(['balance' => $newBal]);

                        FeeAuditLog::logAction(
                            'payment_verified',
                            Auth::id(),
                            $pr->student_id,
                            $pr->id,
                            $receipt->id,
                            $receipt->amt_paid,
                            ['batch' => true, 'receipt_no' => $receipt_no]
                        );

                        $this->lockAndNotifyReceipt($receipt, $receipt_no);
                    }
                }
                $count++;
            }
        });

        $message = "Successfully verified {$count} payment submissions. Official receipts issued, automated WhatsApp slips dispatched to guardians, and bills locked against alteration.";
        if ($skippedDuplicates > 0) {
            $message .= " ({$skippedDuplicates} duplicate reference submission(s) skipped.)";
        }

        return back()->with('flash_success', $message);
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

        $schoolId = $this->currentSchoolId();
        $studentBaseQuery = StudentRecord::with(['user', 'my_parent', 'my_class'])
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->where('grad', 0)
            ->where(function ($q) {
                $q->whereNull('student_status')
                    ->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            });

        if ($class_id === 'all') {
            $className = 'All Campus Classes';
            $students = $studentBaseQuery->get();
        } else {
            $class = $this->my_class->find($class_id);
            $className = $class ? $class->name : 'Class';
            $students = $studentBaseQuery->where('my_class_id', $class_id)->get();
        }

        $school = WhatsAppNotificationService::resolveSchool($schoolId);
        $schoolName = $school ? $school->name : config('app.name', 'School');

        $groupedFamilies = $this->resolveReminderFamilies($students, $schoolId, $className);

        $count = 0;
        foreach ($groupedFamilies as $family) {
            $notif = WhatsAppNotification::create([
                'school_id' => $school?->id ?: $schoolId,
                'user_id' => $family['user_id'],
                'recipient_phone' => $family['phone'],
                'recipient_name' => $family['recipient_name'],
                'template_name' => 'fee_due_reminder',
                'message_body' => $this->buildFeeDueReminderMessage($schoolName, $family),
                'status' => 'queued',
                'attempts' => 0,
            ]);

            WhatsAppNotificationService::queueDispatch($notif);
            $count++;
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
        $this->assertSameSchool($pr->school_id);

        $notif = WhatsAppNotificationService::queueDunningNotification($pr, 0);

        $student = $pr->student;
        $parent = $student ? ($student->student_record->my_parent ?? null) : null;
        $recipientPhone = $parent?->phone ?: ($student?->phone ?: 'N/A');
        $recipientName = $parent->name ?? ($student->name ?? 'Parent / Guardian');

        FeeAuditLog::create([
            'school_id' => $pr->school_id ?: Auth::user()?->school_id,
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
    public function toggleExamClearance(Request $request, $pr_id)
    {
        $pr = PaymentRecord::with(['student.student_record.my_class'])->findOrFail($pr_id);
        $this->assertSameSchool($pr->school_id);

        $newStatus = !$pr->exam_cleared;

        // Anti-Fraud Sentinel: Restrict cashiers from granting exam clearance for heavy fee arrears (> ₹5,000)
        if ($newStatus && (float)$pr->balance > 5000 && !in_array(Auth::user()->user_type, ['admin', 'super_admin'])) {
            return back()->with('flash_danger', 'ANTI-FRAUD RESTRICTION: Student outstanding balance (₹' . number_format($pr->balance, 2) . ') exceeds cashier discretionary limit (₹5,000). Emergency Admit Card clearance for heavy arrears requires Principal or School Owner authorization.');
        }

        $pr->update([
            'exam_cleared' => $newStatus,
            'exam_cleared_by' => $newStatus ? Auth::id() : null,
        ]);

        FeeAuditLog::create([
            'school_id' => $pr->school_id ?: Auth::user()?->school_id,
            'user_id' => Auth::id(),
            'payment_record_id' => $pr->id,
            'action' => $newStatus ? 'exam_clearance_granted' : 'exam_clearance_revoked',
            'amount' => $pr->balance,
            'reference' => 'EXAM-CLR-' . $pr->id,
            'details' => ($newStatus ? 'Exam Admit Card Clearance GRANTED' : 'Exam Admit Card Clearance REVOKED') . ' for student ' . ($pr->student->name ?? 'Student') . ' (Outstanding: ₹' . number_format($pr->balance, 2) . ') by Accountant ' . (Auth::user()->name ?? 'Accountant'),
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
        $fine = StudentDisciplinaryRecord::with(['student.user'])->findOrFail($id);
        $this->assertSameSchool($fine->school_id);

        if (in_array($fine->fine_status, ['paid', 'waived'], true)) {
            return back()->with('flash_warning', "Disciplinary fine #{$fine->id} has already been settled or waived.");
        }

        $receipt_no = $this->generateUniqueReceiptNumber();

        $alreadyHandled = false;
        DB::transaction(function () use ($fine, $receipt_no, $request, &$alreadyHandled) {
            $lockedFine = StudentDisciplinaryRecord::with(['student.user'])->where('id', $fine->id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedFine->fine_status, ['paid', 'waived'], true)) {
                $alreadyHandled = true;
                return;
            }

            $schoolId = $lockedFine->school_id ?: $this->currentSchoolId();
            $lockedFine->update([
                'fine_status' => 'paid',
                'paid_at' => now(),
            ]);

            $studentUserId = $lockedFine->student?->user_id ?? $lockedFine->student_id;
            $classId = $lockedFine->student?->my_class_id
                ?: MyClass::withoutGlobalScopes()->where('school_id', $schoolId)->value('id');

            // Create a dedicated isolated disciplinary Payment/PaymentRecord so tuition fee receipt sums are never polluted
            $finePayment = Payment::create([
                'title'       => 'Disciplinary Fine: ' . ($lockedFine->offense_title ?: 'Sanction'),
                'amount'      => (float) ($lockedFine->fine_amount ?: 0),
                'ref_no'      => 'PAY-FINE-' . $lockedFine->id . '-' . strtoupper(Str::random(5)),
                'my_class_id' => $classId,
                'year'        => $this->year,
                'school_id'   => $schoolId,
                'fee_head'    => 'disciplinary',
            ]);

            $pr = PaymentRecord::create([
                'school_id'  => $schoolId,
                'student_id' => $studentUserId,
                'payment_id' => $finePayment->id,
                'year'       => $this->year,
                'amt_paid'   => (float) ($lockedFine->fine_amount ?: 0),
                'balance'    => 0,
                'paid'       => 1,
                'status'     => 'paid',
                'ref_no'     => 'PR-FINE-' . $lockedFine->id . '-' . strtoupper(Str::random(4)),
            ]);

            $rc = Receipt::create([
                'school_id' => $schoolId,
                'pr_id' => $pr->id,
                'receipt_no' => $receipt_no,
                'year' => $this->year,
                'balance' => 0,
                'amt_paid' => (float) $lockedFine->fine_amount,
                'status' => 'issued',
                'payment_method' => 'cash',
                'transaction_reference' => 'FINE-' . $lockedFine->id,
                'notes' => "Official Bursary Disciplinary Fine Collection for offense: {$lockedFine->offense_title}",
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'is_locked' => true,
                'locked_reason' => 'Disciplinary sanction payment receipt issued & locked against tampering',
                'whatsapp_dispatched' => true,
                'whatsapp_sent_at' => now(),
            ]);

            FeeAuditLog::create([
                'school_id' => $schoolId,
                'user_id' => Auth::id(),
                'payment_record_id' => $pr->id,
                'receipt_id' => $rc->id,
                'action' => 'disciplinary_fine_collected',
                'amount' => $lockedFine->fine_amount,
                'reference' => 'FINE-' . $lockedFine->id,
                'details' => "Accountant collected disciplinary fine of ₹{$lockedFine->fine_amount} for [{$lockedFine->offense_title}] from scholar " . ($lockedFine->student->user->name ?? 'Student') . ". Official Receipt {$receipt_no} issued.",
                'ip_address' => $request->ip(),
            ]);

            try {
                WhatsAppNotificationService::queueDisciplinaryFineNotification($rc, $lockedFine);
            } catch (Throwable $e) {
                Log::warning('Disciplinary fine WhatsApp dispatch skipped for receipt #' . $rc->id . ': ' . $e->getMessage());
            }
        });

        if ($alreadyHandled) {
            return back()->with('flash_warning', "Disciplinary fine #{$fine->id} has already been settled.");
        }

        return back()->with('flash_success', "Disciplinary fine of ₹{$fine->fine_amount} collected. Official receipt {$receipt_no} issued, locked in cash drawer, and WhatsApp slip transmitted to guardian.");
    }

    /**
     * Tuition Defaulters Ledger & Recovery Command
     */
    public function feeDefaulters(Request $request)
    {
        $year = Qs::getCurrentSession();
        $schoolId = TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);

        $defaulters = $this->getDefaultersCollection($year, $schoolId);

        $total_overdue = (float) $defaulters->sum('balance');
        $defaulters_count = $defaulters->count();

        // Count active sibling family networks in the school
        $parentCounts = StudentRecord::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('grad', false)
            ->where(function ($sub) {
                $sub->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            })
            ->whereNotNull('my_parent_id')
            ->select('my_parent_id', DB::raw('count(*) as total'))
            ->groupBy('my_parent_id')
            ->havingRaw('COUNT(*) >= 2')
            ->get();

        $sibling_groups_count = $parentCounts->count();

        return view('pages.accountant.defaulters', compact('defaulters', 'total_overdue', 'defaulters_count', 'sibling_groups_count', 'year'));
    }

    public function exportDefaulters(Request $request)
    {
        $year = Qs::getCurrentSession();
        $schoolId = TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        $format = strtolower((string) $request->get('format', 'xlsx'));
        $defaulters = $this->getDefaultersCollection($year, $schoolId);

        $headers = ['Admission No', 'Scholar Name', 'Class & Section', 'Fee Head', 'Guardian Name', 'Guardian Phone', 'Total Amount (INR)', 'Paid (INR)', 'Overdue Balance (INR)', 'Session'];
        $rows = [];
        foreach ($defaulters as $d) {
            $sr = $d->student?->student_record;
            $rows[] = [
                $sr?->adm_no ?? ($d->student?->username ?? 'N/A'),
                $d->student?->name ?? 'Scholar',
                trim(($sr?->my_class?->name ?? '') . ' ' . ($sr?->section?->name ?? '')),
                $d->payment?->title ?? 'School Fees',
                $sr?->father_name ?: ($sr?->my_parent?->name ?? 'Guardian'),
                $sr?->father_phone ?: ($sr?->my_parent?->phone ?? 'N/A'),
                (float) ($d->payment?->amount ?? ($d->amt_paid + $d->balance)),
                (float) $d->amt_paid,
                (float) $d->balance,
                $d->year ?: $year,
            ];
        }

        $filename = 'fee_defaulters_' . date('Y-m-d');
        return $format === 'csv'
            ? SpreadsheetExportService::downloadCsv($filename, $headers, $rows)
            : SpreadsheetExportService::downloadXlsx($filename, 'Fee Defaulters', $headers, $rows);
    }

    public function batchDemandNoticesPdf(Request $request)
    {
        $year = Qs::getCurrentSession();
        $schoolId = $this->currentSchoolId();
        $school = $schoolId ? School::find($schoolId) : null;

        $defaulters = $this->getDefaultersCollection($year, $schoolId);
        $notices = $defaulters->groupBy('student_id')->map(function ($records) {
            $first = $records->first();
            $stUser = $first->student;
            $sr = $stUser?->student_record;
            return [
                'student_name'   => $stUser?->name ?? 'Scholar',
                'adm_no'         => $sr?->adm_no ?? ($stUser?->username ?? 'N/A'),
                'class_name'     => trim(($sr?->my_class?->name ?? 'Class') . ' - ' . ($sr?->section?->name ?? '')),
                'guardian_name'  => $sr?->father_name ?: ($sr?->my_parent?->name ?? 'Parent / Guardian'),
                'guardian_phone' => $sr?->father_phone ?: ($sr?->my_parent?->phone ?? ''),
                'total_overdue'  => (float) $records->sum('balance'),
                'items'          => $records->map(fn ($r) => [
                    'title'   => $r->payment?->title ?? 'Institutional Fee',
                    'amount'  => (float) ($r->payment?->amount ?? ($r->amt_paid + $r->balance)),
                    'paid'    => (float) $r->amt_paid + (float) $r->concession_amount,
                    'balance' => (float) $r->balance,
                ])->values()->all(),
            ];
        })->values()->all();

        return DocumentStorageService::downloadPdf(
            'pages.accountant.demand_notices_pdf',
            ['notices' => $notices, 'school' => $school, 'session' => $year],
            'Batch_Fee_Demand_Notices_' . date('Y-m-d') . '.pdf'
        );
    }

    protected function getDefaultersCollection(string $year, ?int $schoolId)
    {
        return PaymentRecord::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('year', $year)
            ->where('balance', '>', 0)
            ->whereHas('student.student_record', function ($q) {
                $q->withoutGlobalScopes()
                    ->where('grad', false)
                    ->where(function ($sub) {
                        $sub->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
                    });
            })
            ->with(['payment', 'student.student_record.my_class', 'student.student_record.section', 'student.student_record.my_parent'])
            ->get();
    }

    /**
     * Automated Sibling Concession Discount Engine
     */
    public function applySiblingConcession(Request $request)
    {
        $year = $this->year;
        $schoolId = $this->currentSchoolId();
        $appliedCount = 0;
        $totalConcession = 0;

        $families = StudentRecord::withoutGlobalScopes()
            ->with('user')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('grad', 0)
            ->where(function ($sub) {
                $sub->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            })
            ->whereNotNull('my_parent_id')
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('my_parent_id');

        DB::transaction(function () use ($families, $schoolId, $year, $request, &$appliedCount, &$totalConcession) {
            foreach ($families as $parentId => $children) {
                $uniqueChildren = $children->unique('user_id');
                if ($uniqueChildren->count() < 2) {
                    continue;
                }

                // Apply 15% concession on 2nd child onwards for the active session
                $subsequentChildren = $uniqueChildren->slice(1);
                foreach ($subsequentChildren as $child) {
                    $pr = PaymentRecord::withoutGlobalScopes()
                        ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                        ->where('student_id', $child->user_id)
                        ->where('year', $year)
                        ->where('balance', '>', 0)
                        ->lockForUpdate()
                        ->with('payment')
                        ->first();

                    if (
                        $pr
                        && $pr->balance > 0
                        && ((float) ($pr->concession_amount ?? 0) <= 0)
                        && (!$pr->payment || ($pr->payment->concession_allowed ?? true))
                    ) {
                        $discount = round($pr->balance * 0.15, 2);
                        $newBal = max(0, round($pr->balance - $discount, 2));
                        $isPaid = $newBal <= 0 ? 1 : 0;

                        $pr->balance = $newBal;
                        $pr->concession_amount = ($pr->concession_amount ?? 0) + $discount;
                        $pr->concession_status = 'approved';
                        $pr->concession_approved_by = Auth::id();
                        $pr->concession_reason = 'Automated 15% Sibling Concession';
                        $pr->paid = $isPaid;
                        $pr->status = $isPaid ? 'paid' : ($pr->amt_paid > 0 ? 'partial' : 'pending');
                        if ($isPaid) {
                            $pr->exam_cleared = 1;
                        }
                        $pr->save();

                        $appliedCount++;
                        $totalConcession += $discount;

                        FeeAuditLog::create([
                            'school_id' => $pr->school_id ?: $schoolId,
                            'user_id' => Auth::id(),
                            'payment_record_id' => $pr->id,
                            'action' => 'sibling_concession_applied',
                            'amount' => $discount,
                            'reference' => 'SIBLING-' . $pr->id,
                            'details' => "Automated 15% Sibling Concession of ₹{$discount} applied to scholar " . ($child->user->name ?? 'Scholar') . " (Family Account #{$parentId}).",
                            'ip_address' => $request->ip(),
                        ]);
                    }
                }
            }
        });

        return back()->with('flash_success', "Sibling Concession Engine evaluated {$families->count()} family networks. Successfully applied 15% institutional discount across {$appliedCount} qualifying scholars (Total Concession: ₹{$totalConcession}).");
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

        $result = AutoPromotionService::executeFeeRollover($schoolId, $targetSession);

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
        } catch (Exception $e) {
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
     * Platform Commission Settlement (GAP 5)
     */
    public function platformCommission(Request $request)
    {
        $schoolId = $this->currentSchoolId();
        $month = $request->get('month', now()->format('Y-m'));

        $billingService = app(OfflineFeeBillingService::class);
        $accruals = $billingService->getSchoolMonthlyAccrual($schoolId, $month);

        $historicalInvoices = SubscriptionInvoice::withoutGlobalScopes()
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
        $schoolId = $this->currentSchoolId();
        $invoice = SubscriptionInvoice::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('id', $invoiceId)
            ->firstOrFail();

        $orderData = app(OfflineFeeBillingService::class)->initiateGatewaySettlement($invoice, Auth::user());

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

        $schoolId = $this->currentSchoolId();
        $targetInvoice = SubscriptionInvoice::withoutGlobalScopes()
            ->where('gateway_order_id', $request->order_id)
            ->firstOrFail();

        if (!$schoolId || (int) $targetInvoice->school_id !== (int) $schoolId) {
            abort(403, 'Unauthorized cross-school commission settlement blocked.');
        }

        $invoice = app(OfflineFeeBillingService::class)->reconcileGatewaySettlement(
            $request->order_id,
            $request->payment_id,
            $request->signature,
            Auth::user()
        );

        return back()->with('flash_success', "Platform Commission Invoice #{$invoice->invoice_number} successfully settled via Gateway! Payment ID: {$request->payment_id}");
    }

    /**
     * Institutional Expenses & Petty Cash Ledger (SchoolExpense)
     */
    public function expenses(Request $request)
    {
        $schoolId = $this->requireSchoolId();
        $categories = ['Utilities', 'Staff & Payroll', 'Maintenance', 'Academics & Lab', 'Events & Sports', 'IT & Software', 'Transport', 'Other'];

        $query = SchoolExpense::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $expenses = $query->paginate(20)->appends($request->query());

        $baseSummary = SchoolExpense::withoutGlobalScopes()
            ->where('school_id', $schoolId);

        $totalExpenses = (float) (clone $baseSummary)->sum('amount');
        $expenseCount = (int) (clone $baseSummary)->count();
        $monthlyExpenses = (float) (clone $baseSummary)
            ->whereYear('expense_date', now()->year)
            ->whereMonth('expense_date', now()->month)
            ->sum('amount');

        return view('pages.accountant.expenses', compact(
            'expenses',
            'categories',
            'totalExpenses',
            'expenseCount',
            'monthlyExpenses'
        ));
    }

    /**
     * Record a new school operating expense voucher
     */
    public function storeExpense(Request $request)
    {
        $validated = $request->validate([
            'category'       => 'required|string|max:80',
            'title'          => 'required|string|max:190',
            'vendor_name'    => 'nullable|string|max:150',
            'amount'         => 'required|numeric|min:1',
            'expense_date'   => 'required|date',
            'payment_method' => 'required|in:cash,bank_transfer,upi,cheque',
            'reference_no'   => 'nullable|string|max:80',
            'notes'          => 'nullable|string|max:500',
        ]);

        $schoolId = $this->requireSchoolId();

        SchoolExpense::create([
            'school_id'      => $schoolId,
            'category'       => $validated['category'],
            'title'          => $validated['title'],
            'vendor_name'    => $validated['vendor_name'] ?? null,
            'amount'         => $validated['amount'],
            'expense_date'   => $validated['expense_date'],
            'payment_method' => $validated['payment_method'],
            'reference_no'   => $validated['reference_no'] ?? null,
            'notes'          => $validated['notes'] ?? null,
            'recorded_by'    => Auth::id(),
        ]);

        return back()->with('flash_success', 'Expense voucher "' . $validated['title'] . '" (₹' . number_format((float) $validated['amount'], 2) . ') recorded in ledger.');
    }

    /**
     * Delete an expense entry from ledger
     */
    public function destroyExpense($id)
    {
        $schoolId = $this->requireSchoolId();
        $expense = SchoolExpense::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->findOrFail($id);

        $title = $expense->title;
        $expense->delete();

        return back()->with('flash_success', 'Expense voucher "' . $title . '" removed from ledger.');
    }

    public function exportExpenses(Request $request)
    {
        $schoolId = $this->requireSchoolId();

        $format = strtolower((string) $request->get('format', 'xlsx'));
        $query = SchoolExpense::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $headers = ['Date', 'Category', 'Title', 'Vendor / Payee', 'Payment Mode', 'Reference No', 'Amount (INR)', 'Notes'];
        $rows = $query->get()->map(fn ($exp) => [
            $exp->expense_date ? Carbon::parse($exp->expense_date)->format('d M Y') : '-',
            $exp->category,
            $exp->title,
            $exp->vendor_name ?: '-',
            strtoupper(str_replace('_', ' ', (string) $exp->payment_method)),
            $exp->reference_no ?: '-',
            (float) $exp->amount,
            $exp->notes ?: '',
        ])->all();

        $filename = 'school_expenses_' . date('Y-m-d');
        return $format === 'csv'
            ? SpreadsheetExportService::downloadCsv($filename, $headers, $rows)
            : SpreadsheetExportService::downloadXlsx($filename, 'Expenses Ledger', $headers, $rows);
    }

    // ------------------------------------------------------------------
    // Internal Controller Helpers
    // ------------------------------------------------------------------

    private function currentSchoolId(): ?int
    {
        $schoolId = TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        return $schoolId ? (int) $schoolId : null;
    }

    private function requireSchoolId(): int
    {
        $schoolId = $this->currentSchoolId();
        if (!$schoolId) {
            abort(403, 'TENANT SECURITY VIOLATION: No academic institution context assigned.');
        }

        return $schoolId;
    }

    private function assertSameSchool(?int $recordSchoolId): void
    {
        $user = Auth::user();
        if ($user?->user_type === 'super_admin') {
            return;
        }
        $userSchoolId = $user?->school_id;
        if (!$userSchoolId || ($recordSchoolId && (int) $recordSchoolId !== (int) $userSchoolId)) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }
    }

    private function generateUniqueReceiptNumber(): string
    {
        do {
            $receiptNo = 'LUM-' . date('Y') . '-REC-' . random_int(100000, 999999);
        } while (Receipt::withoutGlobalScopes()->where('receipt_no', $receiptNo)->exists());

        return $receiptNo;
    }

    private function buildTallyDaybookXml(Collection $receipts, ?int $schoolId): string
    {
        $school = $schoolId ? School::find($schoolId) : null;
        $companyName = htmlspecialchars($school?->name ?? 'School Institution', ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<ENVELOPE>\n <HEADER>\n  <TALLYREQUEST>Import Data</TALLYREQUEST>\n </HEADER>\n <BODY>\n  <IMPORTDATA>\n   <REQUESTDESC>\n    <REPORTNAME>Vouchers</REPORTNAME>\n    <STATICVARIABLES><SVCURRENTCOMPANY>{$companyName}</SVCURRENTCOMPANY></STATICVARIABLES>\n   </REQUESTDESC>\n   <REQUESTDATA>\n";
        foreach ($receipts as $rc) {
            $vDate = ($rc->created_at ?? now())->format('Ymd');
            $vNo = htmlspecialchars((string) ($rc->receipt_no ?: ('REC-' . $rc->id)), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $studentName = htmlspecialchars((string) ($rc->pr?->student?->name ?? 'Scholar'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $feeHead = htmlspecialchars((string) ($rc->pr?->payment?->title ?? 'School Fees'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $methodLabel = htmlspecialchars((string) $rc->payment_method, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $amt = number_format((float) $rc->amt_paid, 2, '.', '');
            $ledgerDr = ($rc->payment_method === 'cash') ? 'Cash' : 'Bank Account';
            $xml .= "    <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">\n"
                . "     <VOUCHER VCHTYPE=\"Receipt\" ACTION=\"Create\">\n"
                . "      <DATE>{$vDate}</DATE>\n"
                . "      <VOUCHERTYPENAME>Receipt</VOUCHERTYPENAME>\n"
                . "      <VOUCHERNUMBER>{$vNo}</VOUCHERNUMBER>\n"
                . "      <NARRATION>{$studentName} - {$feeHead} ({$methodLabel})</NARRATION>\n"
                . "      <ALLLEDGERENTRIES.LIST>\n       <LEDGERNAME>{$ledgerDr}</LEDGERNAME>\n       <ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE>\n       <AMOUNT>-{$amt}</AMOUNT>\n      </ALLLEDGERENTRIES.LIST>\n"
                . "      <ALLLEDGERENTRIES.LIST>\n       <LEDGERNAME>{$feeHead}</LEDGERNAME>\n       <ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE>\n       <AMOUNT>{$amt}</AMOUNT>\n      </ALLLEDGERENTRIES.LIST>\n"
                . "     </VOUCHER>\n    </TALLYMESSAGE>\n";
        }
        return $xml . "   </REQUESTDATA>\n  </IMPORTDATA>\n </BODY>\n</ENVELOPE>\n";
    }

    private function resolveReminderFamilies(Collection $students, ?int $schoolId, string $fallbackClassName): array
    {
        $studentUserIds = $students->pluck('user_id')->filter()->unique()->values();
        $prsByStudent = $studentUserIds->isNotEmpty()
            ? PaymentRecord::where('school_id', $schoolId)
                ->whereIn('student_id', $studentUserIds)
                ->where('year', $this->year)
                ->get()
                ->groupBy('student_id')
            : collect();

        $contactResolver = app(ParentContactResolutionService::class);
        $groupedFamilies = [];

        foreach ($students as $studentRecord) {
            $balance = (float) $prsByStudent->get($studentRecord->user_id, collect())->sum('balance');
            if ($balance <= 0) {
                continue;
            }

            $contact = $contactResolver->resolveContact($studentRecord);
            if ($contact['status'] === 'opted_out') {
                continue;
            }

            $recipientPhone = ($contact['status'] === 'valid' && !empty($contact['phone']))
                ? $contact['phone']
                : ($studentRecord->father_phone ?: ($studentRecord->mother_phone ?: ($studentRecord->my_parent?->phone ?: ($studentRecord->user?->phone ?: null))));
            if (empty($recipientPhone)) {
                continue;
            }

            $cleanPhone = WhatsAppNotificationService::normalizePhoneNumber($recipientPhone);
            if ($cleanPhone === '') {
                continue;
            }

            $recipientName = $contact['recipient_name']
                ?: ($studentRecord->father_name ?: ($studentRecord->my_parent?->name ?? ($studentRecord->user?->name ?? 'Parent / Guardian')));
            $stClass = $studentRecord->my_class?->name ?? $fallbackClassName;

            $groupedFamilies[$cleanPhone] ??= [
                'phone' => $cleanPhone,
                'user_id' => $studentRecord->my_parent_id ?? $studentRecord->user_id,
                'recipient_name' => $recipientName,
                'total_balance' => 0.0,
                'wards' => [],
            ];
            $groupedFamilies[$cleanPhone]['total_balance'] += $balance;
            $groupedFamilies[$cleanPhone]['wards'][] = "{$studentRecord->user?->name} ({$stClass}): ₹" . number_format($balance, 2);
        }

        return $groupedFamilies;
    }

    private function buildFeeDueReminderMessage(string $schoolName, array $family): string
    {
        $wardSummary = count($family['wards']) === 1
            ? "- *Student & Dues:* {$family['wards'][0]}"
            : "- *Enrolled Wards:*\n  • " . implode("\n  • ", $family['wards']);

        return "*{$schoolName}*\n"
            . "*OFFICIAL FEE PAYMENT NOTICE*\n"
            . "------------------------------\n"
            . "Dear *{$family['recipient_name']}*,\n\n"
            . "Official statement regarding outstanding tuition fee balance for your ward(s):\n\n"
            . "{$wardSummary}\n"
            . '- *Total Outstanding Balance:* ₹' . number_format($family['total_balance'], 2) . "\n"
            . "- *Academic Session:* {$this->year}\n\n"
            . "*Payment Channel:*\n"
            . "Please log in to the Parent Portal to clear this balance or visit the school accounts desk.\n"
            . "------------------------------\n"
            . "*Office of Finance & Accounts*\n"
            . "*{$schoolName}*";
    }
}
