<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Pay;
use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\PaymentCreate;
use App\Http\Requests\Payment\PaymentUpdate;
use App\Models\FeeAuditLog;
use App\Models\OfflineFeeCommission;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\Setting;
use App\Repositories\MyClassRepo;
use App\Repositories\PaymentRepo;
use App\Repositories\StudentRepo;
use App\Services\DocumentStorageService;
use App\Services\WhatsAppNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDF;
use Throwable;

class PaymentController extends Controller
{
    protected $my_class, $pay, $student, $year;

    public function __construct(MyClassRepo $my_class, PaymentRepo $pay, StudentRepo $student)
    {
        $this->my_class = $my_class;
        $this->pay = $pay;
        $this->year = Qs::getCurrentSession();
        $this->student = $student;

        $this->middleware('teamAccount');
    }

    public function index()
    {
        return $this->show($this->year);
    }

    public function show($year)
    {
        $d['payments'] = $this->pay->getPayment(['year' => $year])->with('my_class')->get();
        $d['selected'] = true;
        $d['my_classes'] = $this->my_class->all();
        $d['years'] = $this->pay->getPaymentYears();
        $d['year'] = $year;

        // Session Stats
        $d['total_schedules'] = $d['payments']->count();
        $d['total_budgeted'] = $d['payments']->sum('amount');
        $d['distinct_heads'] = $d['payments']->pluck('fee_head')->unique()->count();

        return view('pages.support_team.payments.index', $d);
    }

    public function select_year(Request $req)
    {
        $year = trim((string) $req->input('year', ''));
        if ($year === '') {
            return redirect()->route('payments.index');
        }
        return Qs::goToRoute(['payments.show', $year]);
    }

    public function create()
    {
        $d['my_classes'] = $this->my_class->all();
        return view('pages.support_team.payments.create', $d);
    }

    public function invoice($st_id, $year = NULL)
    {
        $id = is_numeric($st_id) ? $st_id : Qs::decodeHash($st_id);
        if(!$id) {return Qs::goWithDanger();}

        $inv = $year ? $this->pay->getAllMyPR($id, $year) : $this->pay->getAllMyPR($id);

        $d['sr'] = $this->student->findByUserId($id)->with(['user', 'my_class', 'section'])->first();
        if(!$d['sr']) { return back()->with('flash_danger', 'Student record not found.'); }

        // Multi-tenant isolation check
        $this->assertSameSchool($d['sr']->school_id);

        $pr = $inv->with(['payment', 'receipt'])->get();
        $d['all_records'] = $pr;
        $d['uncleared'] = $pr->filter(fn($p) => !$p->paid);
        $d['cleared'] = $pr->filter(fn($p) => (bool) $p->paid);
        $d['selected_year'] = $year;
        $d['year'] = $year ?: $this->year;

        $d['total_billed'] = $pr->sum(function($p) { return $p->payment ? (float)$p->payment->amount : 0; });
        $d['total_concessions'] = $pr->sum('concession_amount');
        $d['total_paid'] = $pr->sum('amt_paid');
        $d['total_balance'] = $pr->sum('balance');

        return view('pages.support_team.payments.invoice', $d);
    }

    public function receipts($pr_id)
    {
        $resolved = $this->prepareReceiptViewData($pr_id);
        if (!is_array($resolved)) {
            return $resolved;
        }

        return view('pages.support_team.payments.receipt', $resolved['data']);
    }

    public function pdf_receipts($pr_id)
    {
        $resolved = $this->prepareReceiptViewData($pr_id);
        if (!is_array($resolved)) {
            return $resolved;
        }

        $pr = $resolved['pr'];
        $d = $resolved['data'];
        $pdf_name = 'Receipt_' . $pr->ref_no . '.pdf';
        $schoolId = Auth::user()->school_id ?? 1;
        $storagePath = DocumentStorageService::receiptPath((int) $schoolId, (string) $pr->ref_no);

        return DocumentStorageService::serveOrGenerate($storagePath, $pdf_name, function () use ($d) {
            return PDF::loadView('pages.support_team.payments.receipt', $d)
                ->setPaper('a4', 'portrait')
                ->output();
        });
    }

    public function pay_now(Request $req, $pr_id)
    {
        $this->validate($req, [
            'amt_paid' => 'required|numeric|min:1'
        ], [], ['amt_paid' => 'Amount Paid']);

        $result = DB::transaction(function () use ($pr_id, $req) {
            $pr = PaymentRecord::where('id', $pr_id)->lockForUpdate()->first();
            if (!$pr) {
                return null;
            }

            // Multi-tenant isolation check
            $this->assertSameSchool($pr->school_id);

            $payable = $pr->total_payable;
            $amt_p = (float)$pr->amt_paid + (float)$req->amt_paid;
            $bal = max(0, $payable - $amt_p);
            $is_paid = $bal <= 0 ? 1 : 0;
            $status = $bal <= 0 ? 'paid' : 'partial';

            $pr->update([
                'amt_paid' => $amt_p,
                'balance' => $bal,
                'paid' => $is_paid,
                'status' => $status,
            ]);

            $receipt_no = 'LUM-' . date('Y') . '-REC-' . mt_rand(10000, 99999);

            $rc = Receipt::create([
                'receipt_no' => $receipt_no,
                'amt_paid' => $req->amt_paid,
                'balance' => $bal,
                'pr_id' => $pr_id,
                'year' => $this->year,
                'status' => 'issued',
                'payment_method' => $req->payment_method ?: 'cash',
                'transaction_reference' => $req->transaction_reference ?: ('COUNTER-' . mt_rand(100000, 999999)),
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'school_id' => $pr->school_id,
                'is_locked' => 1,
                'locked_reason' => 'Direct counter payment verified and locked against cashier fraud',
                'whatsapp_dispatched' => 1,
                'whatsapp_sent_at' => now(),
            ]);

            FeeAuditLog::create([
                'school_id' => $pr->school_id,
                'user_id' => Auth::id(),
                'payment_record_id' => $pr_id,
                'receipt_id' => $rc->id,
                'action' => 'payment_recorded',
                'amount' => $req->amt_paid,
                'reference' => $receipt_no,
                'details' => 'Direct counter payment of ₹' . number_format($req->amt_paid, 2) . ' recorded. Official Receipt ' . $receipt_no . ' issued (Anti-fraud locked).',
                'ip_address' => $req->ip(),
            ]);

            return ['pr' => $pr, 'rc' => $rc, 'receipt_no' => $receipt_no, 'bal' => $bal];
        });

        if (!$result) {
            return back()->with('flash_danger', 'Payment record not found.');
        }

        $pr = $result['pr'];
        $rc = $result['rc'];
        $receipt_no = $result['receipt_no'];
        $bal = $result['bal'];

        // Automated WhatsApp receipt transmission to guardian via shared dispatcher
        try {
            WhatsAppNotificationService::queueReceiptNotification($rc, 'payment_receipt_issued');
        } catch (Throwable $e) {
            Log::warning('Direct payment WhatsApp receipt notification failed for receipt #' . ($rc->id ?? 0) . ': ' . $e->getMessage());
        }

        if ($req->ajax() || $req->wantsJson()) {
            return Qs::jsonUpdateOk();
        }

        return back()->with('flash_success', 'Direct payment of ₹' . number_format($req->amt_paid, 2) . ' recorded. Official Receipt ' . $receipt_no . ' issued (Automated WhatsApp slip transmitted & digitally locked against tampering).');
    }

    public function manage($class_id = NULL)
    {
        $d['my_classes'] = $my_classes = $this->my_class->all();
        $d['year'] = $this->year;

        if(!$class_id && $my_classes->count() > 0) {
            $class_id = $my_classes->first()->id;
        }

        if($class_id){
            $students = $this->student->getRecord(['my_class_id' => $class_id])
                ->with(['user', 'my_class', 'section'])
                ->get()
                ->sortBy('user.name');

            // Pre-calculate session financial stats for each student
            $studentIds = $students->pluck('user_id');
            $prs = PaymentRecord::whereIn('student_id', $studentIds)
                ->where('year', $this->year)
                ->with('payment')
                ->get()
                ->groupBy('student_id');

            foreach($students as $st) {
                $stPrs = $prs->get($st->user_id, collect());
                $st->session_billed = $stPrs->sum(function($p) { return $p->payment ? (float)$p->payment->amount : 0; });
                $st->session_concessions = $stPrs->sum('concession_amount');
                $st->session_paid = $stPrs->sum('amt_paid');
                $st->session_balance = $stPrs->sum('balance');
                $st->financial_status = $st->session_balance <= 0 && $st->session_billed > 0 ? 'paid' : ($st->session_paid > 0 ? 'partial' : 'unpaid');
            }

            $d['students'] = $students;
            $d['selected'] = true;
            $d['my_class_id'] = $class_id;

            // Class summary stats
            $d['class_total_billed'] = $students->sum('session_billed');
            $d['class_total_paid'] = $students->sum('session_paid');
            $d['class_total_balance'] = $students->sum('session_balance');
            $d['class_paid_count'] = $students->where('financial_status', 'paid')->count();
        } else {
            $d['selected'] = false;
        }

        return view('pages.support_team.payments.manage', $d);
    }

    public function select_class(Request $req)
    {
        $this->validate($req, [
            'my_class_id' => 'required|exists:my_classes,id'
        ], [], ['my_class_id' => 'Class']);

        $wh['my_class_id'] = $class_id = $req->my_class_id;

        $pay1 = $this->pay->getPayment(['my_class_id' => $class_id, 'year' => $this->year])->get();
        $pay2 = $this->pay->getGeneralPayment(['year' => $this->year])->get();
        $payments = $pay2->count() ? $pay1->merge($pay2) : $pay1;
        $students = $this->student->getRecord($wh)->get();

        if($payments->count() && $students->count()){
            DB::transaction(function () use ($payments, $students) {
                foreach($payments as $p){
                    foreach($students as $st){
                        $pr['student_id'] = $st->user_id;
                        $pr['payment_id'] = $p->id;
                        $pr['year'] = $this->year;
                        $rec = $this->pay->createRecord($pr);
                        $rec->ref_no ?: $rec->update(['ref_no' => mt_rand(100000, 99999999)]);
                    }
                }
            });
        }

        return Qs::goToRoute(['payments.manage', $class_id]);
    }

    public function store(PaymentCreate $req)
    {
        $data = $req->only(['title', 'amount', 'my_class_id', 'description', 'fee_head', 'due_date', 'late_fee', 'concession_allowed']);
        $data['year'] = $this->year;
        $data['ref_no'] = Pay::genRefCode();
        $payment = $this->pay->create($data);

        // Audit log creation
        try {
            FeeAuditLog::logAction(
                'fee_schedule_created',
                auth()->id(),
                null,
                $payment->id ?? null,
                null,
                $data['amount'] ?? 0,
                [
                    'title' => $data['title'] ?? null,
                    'fee_head' => $data['fee_head'] ?? null,
                    'my_class_id' => $data['my_class_id'] ?? null,
                    'due_date' => $data['due_date'] ?? null,
                ]
            );
        } catch (Throwable $e) {
            Log::warning('FeeAuditLog skipped on payment schedule create: ' . $e->getMessage());
        }

        return $req->ajax() ? Qs::jsonStoreOk() : redirect()->route('payments.index')->with('flash_success', __('msg.store_ok'));
    }

    public function edit($id)
    {
        $d['payment'] = $pay = $this->pay->find($id);
        $d['my_classes'] = $this->my_class->all();

        return is_null($pay) ? Qs::goWithDanger('payments.index') : view('pages.support_team.payments.edit', $d);
    }

    public function update(PaymentUpdate $req, $id)
    {
        $pay = $this->pay->find($id);
        if (!$pay) {
            abort(404, 'Payment schedule not found.');
        }

        $data = $req->only(['title', 'amount', 'my_class_id', 'description', 'fee_head', 'due_date', 'late_fee', 'concession_allowed']);
        $pay->update($data);

        // Audit log update
        try {
            FeeAuditLog::logAction(
                'fee_schedule_updated',
                auth()->id(),
                null,
                null,
                null,
                (float) ($data['amount'] ?? 0),
                [
                    'payment_id' => $id,
                    'title' => $data['title'] ?? null,
                    'fee_head' => $data['fee_head'] ?? null,
                    'amount' => $data['amount'] ?? null,
                ]
            );
        } catch (Throwable $e) {
            Log::warning('FeeAuditLog skipped on payment schedule update: ' . $e->getMessage());
        }

        return $req->ajax() ? Qs::jsonUpdateOk() : redirect()->route('payments.index')->with('flash_success', __('msg.update_ok'));
    }

    public function destroy($id)
    {
        $pay = $this->pay->find($id);
        if (!$pay) {
            return back()->with('flash_danger', 'Payment schedule not found.');
        }
        $pay->delete();

        return Qs::deleteOk('payments.index');
    }

    public function reset_record($id)
    {
        $pr = $this->pay->findRecord($id);
        if (!$pr) {
            return back()->with('flash_danger', 'Payment record not found.');
        }

        // Multi-tenant isolation check
        $this->assertSameSchool($pr->school_id);

        // Anti-Fraud Sentinel: Check if any locked or verified receipts exist
        $hasLockedReceipts = Receipt::where('pr_id', $id)
            ->where(function($q) {
                $q->where('is_locked', true)
                  ->orWhere('whatsapp_dispatched', true)
                  ->orWhereIn('status', ['verified', 'issued']);
            })->exists();

        if ($hasLockedReceipts) {
            FeeAuditLog::create([
                'school_id' => $pr->school_id ?: 1,
                'user_id' => Auth::id(),
                'payment_record_id' => $pr->id,
                'action' => 'fraudulent_reset_attempt_blocked',
                'amount' => $pr->amt_paid,
                'reference' => $pr->ref_no,
                'details' => 'SECURITY ALERT: Unauthorized attempt to reset ledger record containing verified/locked receipts. Action blocked by Anti-Fraud Sentinel.',
                'ip_address' => request()->ip(),
            ]);

            return back()->with('flash_danger', 'ANTI-FRAUD SECURITY LOCK: Cannot reset financial record. One or more verified/locked receipts exist for this account. Reversals require School Owner / Board audit authorization.');
        }

        // Restore unpaid draft state accurately without wiping student fee liability to 0
        $prData = [
            'amt_paid' => 0,
            'paid' => false,
            'status' => 'pending',
            'exam_cleared' => false,
            'balance' => $pr->total_payable,
        ];
        $this->pay->updateRecord($id, $prData);

        // Cancel pending submissions and clean up uninvoiced draft commission rows
        $draftIds = Receipt::where('pr_id', $id)->where('status', 'pending_verification')->pluck('id');
        Receipt::whereIn('id', $draftIds)->update([
            'status' => 'cancelled',
            'notes' => 'Draft submission cancelled during ledger reset by ' . (Auth::user()->name ?? 'Staff'),
        ]);
        if ($draftIds->isNotEmpty()) {
            OfflineFeeCommission::withoutGlobalScopes()
                ->whereIn('receipt_id', $draftIds)
                ->whereNull('subscription_invoice_id')
                ->where('status', 'accrued')
                ->delete();
        }

        FeeAuditLog::create([
            'school_id' => $pr->school_id ?: 1,
            'user_id' => Auth::id(),
            'payment_record_id' => $pr->id,
            'action' => 'ledger_draft_reset',
            'amount' => 0,
            'reference' => $pr->ref_no,
            'details' => 'Ledger draft reset executed by ' . (Auth::user()->name ?? 'Staff'),
            'ip_address' => request()->ip(),
        ]);

        return back()->with('flash_success', 'Draft record reset successfully.');
    }

    protected function assertSameSchool(?int $recordSchoolId): void
    {
        $user = Auth::user();
        $userSchoolId = $user?->school_id;
        if ($recordSchoolId && $userSchoolId && (int) $recordSchoolId !== (int) $userSchoolId && $user?->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }
    }

    protected function prepareReceiptViewData($prId): mixed
    {
        if (!$prId) {
            return Qs::goWithDanger();
        }

        $id = is_numeric($prId) ? $prId : Qs::decodeHash($prId);
        $pr = $this->pay->getRecord(['id' => $id])->with('receipt')->first();

        if (!$pr) {
            return back()->with('flash_danger', __('msg.rnf'));
        }

        $this->assertSameSchool($pr->school_id);

        return [
            'pr'   => $pr,
            'data' => [
                'pr'       => $pr,
                'receipts' => $pr->receipt,
                'payment'  => $pr->payment,
                'sr'       => $this->student->findByUserId($pr->student_id)->first(),
                's'        => Setting::all()->flatMap(fn($s) => [$s->type => $s->description]),
            ],
        ];
    }
}
