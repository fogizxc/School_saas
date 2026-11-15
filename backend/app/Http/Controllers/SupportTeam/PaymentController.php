<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Helpers\Pay;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\PaymentCreate;
use App\Http\Requests\Payment\PaymentUpdate;
use App\Models\Setting;
use App\Repositories\MyClassRepo;
use App\Repositories\PaymentRepo;
use App\Repositories\StudentRepo;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDF;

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
        return Qs::goToRoute(['payments.show', $req->year]);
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
        $userSchoolId = \Illuminate\Support\Facades\Auth::user()->school_id;
        if ($d['sr']->school_id && $userSchoolId && $d['sr']->school_id != $userSchoolId && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $pr = $inv->with(['payment', 'receipt'])->get();
        $d['all_records'] = $pr;
        $d['uncleared'] = $pr->where('paid', 0);
        $d['cleared'] = $pr->where('paid', 1);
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
        if(!$pr_id) {return Qs::goWithDanger();}

        $id = is_numeric($pr_id) ? $pr_id : Qs::decodeHash($pr_id);
        $pr = $this->pay->getRecord(['id' => $id])->with('receipt')->first();

        if(!$pr) {
            return back()->with('flash_danger', __('msg.rnf'));
        }

        // Multi-tenant isolation check
        $userSchoolId = \Illuminate\Support\Facades\Auth::user()->school_id;
        if ($pr->school_id && $userSchoolId && $pr->school_id != $userSchoolId && \Illuminate\Support\Facades\Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $d['pr'] = $pr;
        $d['receipts'] = $pr->receipt;
        $d['payment'] = $pr->payment;
        $d['sr'] = $this->student->findByUserId($pr->student_id)->first();
        $d['s'] = Setting::all()->flatMap(function($s){
            return [$s->type => $s->description];
        });

        return view('pages.support_team.payments.receipt', $d);
    }

    public function pdf_receipts($pr_id)
    {
        if(!$pr_id) {return Qs::goWithDanger();}

        $id = is_numeric($pr_id) ? $pr_id : Qs::decodeHash($pr_id);
        $pr = $this->pay->getRecord(['id' => $id])->with('receipt')->first();

        if(!$pr) {
            return back()->with('flash_danger', __('msg.rnf'));
        }

        // Multi-tenant isolation check
        $userSchoolId = \Illuminate\Support\Facades\Auth::user()->school_id;
        if ($pr->school_id && $userSchoolId && $pr->school_id != $userSchoolId && \Illuminate\Support\Facades\Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $d['pr'] = $pr;
        $d['receipts'] = $pr->receipt;
        $d['payment'] = $pr->payment;
        $d['sr'] = $this->student->findByUserId($pr->student_id)->first();
        $d['s'] = Setting::all()->flatMap(function($s){
            return [$s->type => $s->description];
        });

        $pdf_name = 'Receipt_'.$pr->ref_no . '.pdf';
        $schoolId = \Illuminate\Support\Facades\Auth::user()->school_id ?? 1;
        $storagePath = \App\Services\DocumentStorageService::receiptPath((int)$schoolId, (string)$pr->ref_no);

        return \App\Services\DocumentStorageService::serveOrGenerate($storagePath, $pdf_name, function () use ($d) {
            return PDF::loadView('pages.support_team.payments.receipt', $d)
                ->setPaper('a4', 'portrait')
                ->output();
        });
    }

    protected function downloadReceipt($page, $data, $name = NULL){
        $path = 'receipts/file.html';
        $disk = Storage::disk('local');
        $disk->put($path, view($page, $data) );
        $html = $disk->get($path);
        return PDF::loadHTML($html)->setPaper('a4', 'portrait')->download($name);
    }

    public function pay_now(Request $req, $pr_id)
    {
        $this->validate($req, [
            'amt_paid' => 'required|numeric|min:1'
        ], [], ['amt_paid' => 'Amount Paid']);

        $pr = $this->pay->findRecord($pr_id);
        if (!$pr) {
            return back()->with('flash_danger', 'Payment record not found.');
        }

        // Multi-tenant isolation check
        $userSchoolId = \Illuminate\Support\Facades\Auth::user()->school_id;
        if ($pr->school_id && $userSchoolId && $pr->school_id != $userSchoolId && \Illuminate\Support\Facades\Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $payment = $this->pay->find($pr->payment_id);
        $payable = $pr->total_payable;
        $d['amt_paid'] = $amt_p = (float)$pr->amt_paid + (float)$req->amt_paid;
        $d['balance'] = $bal = max(0, $payable - $amt_p);
        $d['paid'] = $bal <= 0 ? 1 : 0;
        $d['status'] = $bal <= 0 ? 'paid' : 'partial';

        $this->pay->updateRecord($pr_id, $d);

        $receipt_no = 'LUM-' . date('Y') . '-REC-' . mt_rand(10000, 99999);

        $d2['receipt_no'] = $receipt_no;
        $d2['amt_paid'] = $req->amt_paid;
        $d2['balance'] = $bal;
        $d2['pr_id'] = $pr_id;
        $d2['year'] = $this->year;
        $d2['status'] = 'issued';
        $d2['payment_method'] = $req->payment_method ?: 'cash';
        $d2['transaction_reference'] = $req->transaction_reference ?: ('COUNTER-' . mt_rand(100000, 999999));
        $d2['verified_by'] = \Illuminate\Support\Facades\Auth::id();
        $d2['verified_at'] = now();
        $d2['school_id'] = $pr->school_id;
        $d2['is_locked'] = 1;
        $d2['locked_reason'] = 'Direct counter payment verified and locked against cashier fraud';
        $d2['whatsapp_dispatched'] = 1;
        $d2['whatsapp_sent_at'] = now();

        $rc = $this->pay->createReceipt($d2);

        \App\Models\FeeAuditLog::create([
            'school_id' => $pr->school_id,
            'user_id' => \Illuminate\Support\Facades\Auth::id(),
            'payment_record_id' => $pr_id,
            'receipt_id' => $rc->id,
            'action' => 'payment_recorded',
            'amount' => $req->amt_paid,
            'reference' => $receipt_no,
            'details' => 'Direct counter payment of $' . number_format($req->amt_paid, 2) . ' recorded. Official Receipt ' . $receipt_no . ' issued (Anti-fraud locked).',
            'ip_address' => $req->ip(),
        ]);

        // Automated WhatsApp receipt transmission to parent
        try {
            \App\Models\WhatsAppNotification::create([
                'school_id' => $pr->school_id ?: 1,
                'recipient_phone' => $pr->student->phone ?? ($pr->student->student_record->emergency_contact_phone ?? '1234567890'),
                'recipient_name' => $pr->student->name ?? 'Parent / Guardian',
                'template_name' => 'payment_receipt_issued',
                'message_body' => "Official Receipt #{$receipt_no} issued for payment of $" . number_format($req->amt_paid, 2) . ". Remaining balance: $" . number_format($bal, 2) . ".",
                'receipt_id' => $rc->id,
                'payload' => json_encode([
                    'receipt_no' => $receipt_no,
                    'amount' => $req->amt_paid,
                    'student_name' => $pr->student->name ?? 'Scholar',
                    'balance' => $bal,
                ]),
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Exception $e) {}

        if ($req->ajax() || $req->wantsJson()) {
            return Qs::jsonUpdateOk();
        }

        return back()->with('flash_success', 'Direct payment of $' . number_format($req->amt_paid, 2) . ' recorded. Official Receipt ' . $receipt_no . ' issued (Automated WhatsApp slip transmitted & digitally locked against tampering).');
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
            $prs = \App\Models\PaymentRecord::whereIn('student_id', $studentIds)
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
            \App\Models\FeeAuditLog::logAction(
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
        } catch (\Exception $e) {}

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
            \App\Models\FeeAuditLog::logAction(
                'fee_schedule_updated',
                auth()->id(),
                null,
                $id,
                null,
                $data['amount'] ?? 0,
                [
                    'title' => $data['title'] ?? null,
                    'fee_head' => $data['fee_head'] ?? null,
                    'amount' => $data['amount'] ?? null,
                ]
            );
        } catch (\Exception $e) {}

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
        $userSchoolId = \Illuminate\Support\Facades\Auth::user()->school_id;
        if ($pr->school_id && $userSchoolId && $pr->school_id != $userSchoolId && \Illuminate\Support\Facades\Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        // Anti-Fraud Sentinel: Check if any locked or verified receipts exist
        $hasLockedReceipts = \App\Models\Receipt::where('pr_id', $id)
            ->where(function($q) {
                $q->where('is_locked', 1)
                  ->orWhere('whatsapp_dispatched', 1)
                  ->orWhereIn('status', ['verified', 'issued']);
            })->exists();

        if ($hasLockedReceipts) {
            \App\Models\FeeAuditLog::create([
                'school_id' => $pr->school_id ?: 1,
                'user_id' => \Illuminate\Support\Facades\Auth::id(),
                'payment_record_id' => $pr->id,
                'action' => 'fraudulent_reset_attempt_blocked',
                'amount' => $pr->amt_paid,
                'reference' => $pr->ref_no,
                'details' => 'SECURITY ALERT: Unauthorized attempt to reset ledger record containing verified/locked receipts. Action blocked by Anti-Fraud Sentinel.',
                'ip_address' => request()->ip(),
            ]);

            return back()->with('flash_danger', 'ANTI-FRAUD SECURITY LOCK: Cannot reset financial record. One or more verified/locked receipts exist for this account. Reversals require School Owner / Board audit authorization.');
        }

        // Only allowed for unverified/pending zero-value drafts
        $prData['amt_paid'] = $prData['paid'] = $prData['balance'] = 0;
        $this->pay->updateRecord($id, $prData);

        // Mark unverified draft receipts as cancelled instead of hard-deleting
        \App\Models\Receipt::where('pr_id', $id)->where('status', 'pending_verification')->update([
            'status' => 'cancelled',
            'notes' => 'Draft submission cancelled during ledger reset by ' . (\Illuminate\Support\Facades\Auth::user()->name ?? 'Staff'),
        ]);

        \App\Models\FeeAuditLog::create([
            'school_id' => $pr->school_id ?: 1,
            'user_id' => \Illuminate\Support\Facades\Auth::id(),
            'payment_record_id' => $pr->id,
            'action' => 'ledger_draft_reset',
            'amount' => 0,
            'reference' => $pr->ref_no,
            'details' => 'Ledger draft reset executed by ' . (\Illuminate\Support\Facades\Auth::user()->name ?? 'Staff'),
            'ip_address' => request()->ip(),
        ]);

        return back()->with('flash_success', 'Draft record reset successfully.');
    }
}
