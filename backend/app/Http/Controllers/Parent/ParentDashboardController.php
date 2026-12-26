<?php

namespace App\Http\Controllers\Parent;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceExcuse;
use App\Models\Book;
use App\Models\ClassFeeStructure;
use App\Models\HelpdeskTicket;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\ParentPrincipalInquiry;
use App\Models\ParentTeacherMessage;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\PrincipalHonor;
use App\Models\PtmSlot;
use App\Models\Receipt;
use App\Models\School;
use App\Models\StudentDailyAttendance;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\StudentTransferCertificate;
use App\Models\Subject;
use App\Models\TimeTable;
use App\Scopes\SchoolScope;
use App\Services\AcademicCollaborationService;
use App\Services\AttendanceDataService;
use App\Services\AutoPromotionService;
use App\Services\DocumentStorageService;
use App\Services\OfflinePaymentService;
use App\Services\PrincipalCollaborationService;
use App\Services\PtmAndMessagingService;
use App\Services\ReportCardService;
use App\Services\StudentMarksheetDataService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ParentDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show mobile-first Parent Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $schoolId = $school?->id ?: $user?->school_id;

        // Fetch all linked children for this parent
        $children = $this->scopeToSchoolOrShared(
                StudentRecord::withoutGlobalScopes()->where('my_parent_id', $user->id),
                $schoolId
            )
            ->with(['user', 'my_class', 'section.teacher', 'transportAllocation.route'])
            ->get();

        foreach ($children as $idx => $ch) {
            if ($ch->user && (!$ch->user->photo || str_contains($ch->user->photo, 'localhost'))) {
                $ch->user->photo = asset('global_assets/images/placeholders/placeholder.jpg');
            }
        }

        $selectedChildId = $request->query('child', $children->first()?->id);
        $selectedChild = $children->firstWhere('id', $selectedChildId) ?? $children->first();

        $childPayments = collect();
        $recentMarks = collect();
        $totalPaid = 0;
        $totalOutstanding = 0;
        $attendance = ['rate' => 0, 'present' => 0, 'absent' => 0, 'excused' => 0];
        $overallGrade = 'Pending';
        $behaviorPoints = 0;
        $recentGrades = collect();
        $eventsAndHomework = collect();

        if ($selectedChild) {
            $childPayments = PaymentRecord::withoutGlobalScopes()
                ->where('student_id', $selectedChild->user_id)
                ->with(['payment', 'receipt'])
                ->latest()
                ->get();

            $totalPaid = (float) $childPayments->sum('amt_paid');
            $totalOutstanding = (float) $childPayments->sum('balance');
            if ($childPayments->isEmpty() && $selectedChild->my_class_id) {
                $allFees = $this->scopeToSchoolOrShared(
                        Payment::withoutGlobalScopes()->where('my_class_id', $selectedChild->my_class_id),
                        $schoolId
                    )
                    ->get();
                $totalOutstanding = max(0, (float) $allFees->sum('amount') - $totalPaid);
            }

            $recentMarks = Mark::withoutGlobalScopes()
                ->whereIn('student_id', array_filter([$selectedChild->user_id, $selectedChild->id]))
                ->with(['subject', 'exam', 'grade'])
                ->latest()
                ->take(5)
                ->get();

            $attRows = StudentDailyAttendance::withoutGlobalScopes()
                ->where('student_id', $selectedChild->user_id)
                ->get();
            if ($attRows->isNotEmpty()) {
                $presentCnt = $attRows->where('status', 'present')->count();
                $absentCnt = $attRows->where('status', 'absent')->count();
                $excusedCnt = $attRows->where('status', 'excused')->count();
                $totalAtt = $attRows->count();
                $attendance = [
                    'rate'    => (int) round((($presentCnt + $excusedCnt) / max(1, $totalAtt)) * 100),
                    'present' => $presentCnt,
                    'absent'  => $absentCnt,
                    'excused' => $excusedCnt,
                ];
            }

            if ($recentMarks->isNotEmpty()) {
                $avgScore = (float) $recentMarks->avg(fn($m) => $m->tex1 ?? $m->exm ?? 0);
                $overallGrade = StudentMarksheetDataService::gradeFromScore($avgScore)['grade'];
                foreach ($recentMarks->take(4) as $m) {
                    $score = $m->tex1 ?? $m->exm ?? null;
                    $recentGrades->push([
                        'assignment' => ($m->subject->name ?? 'Subject') . ' (' . ($m->exam->name ?? 'Assessment') . ')',
                        'stats'      => $m->grade->name ?? ($score !== null ? StudentMarksheetDataService::gradeFromScore((float) $score)['grade'] : 'Evaluated'),
                    ]);
                }
            }

            $activeAssignments = $this->scopeToSchoolOrShared(Assignment::withoutGlobalScopes(), $schoolId)
                ->where(function ($q) use ($selectedChild) {
                    $q->where('my_class_id', $selectedChild->my_class_id)->orWhereNull('my_class_id');
                })
                ->where('status', 'active')
                ->latest()
                ->take(3)
                ->get();

            foreach ($activeAssignments as $asg) {
                $eventsAndHomework->push([
                    'title' => $asg->title,
                    'time'  => $asg->due_date ? Carbon::parse($asg->due_date)->format('M d') : 'Open',
                    'type'  => 'homework',
                    'color' => '#10223D',
                ]);
            }
        }

        $notices = $this->scopeToSchoolOrShared(Notice::withoutGlobalScopes(), $schoolId)
            ->where('is_active', true)
            ->whereIn('audience', ['all', 'parents'])
            ->latest()
            ->take(5)
            ->get();

        foreach ($notices->take(3) as $ntc) {
            $eventsAndHomework->push([
                'title' => $ntc->title,
                'time'  => $ntc->created_at ? $ntc->created_at->format('M d') : 'Notice',
                'type'  => 'notice',
                'color' => '#4E0D1B',
            ]);
        }

        $latestDirective = $this->scopeToSchoolOrShared(PrincipalAnnouncement::withoutGlobalScopes(), $schoolId)
            ->where('is_active', true)
            ->whereIn('audience', ['all', 'parents'])
            ->latest()
            ->first();

        $classTeacherName = $selectedChild?->section?->teacher?->name ?: 'Class Teacher';
        $teacherAnnouncement = [
            'teacher_name' => $latestDirective?->author_name ?: $classTeacherName,
            'role'         => $latestDirective ? 'Campus Circular' : ('Class Teacher (' . ($selectedChild?->my_class?->name ?? 'Assigned Class') . ')'),
            'message'      => $latestDirective?->message ?: 'No active class circulars posted today.',
            'avatar'       => asset('global_assets/images/placeholders/placeholder.jpg'),
        ];

        $childRecordIds = $children->pluck('id')->toArray();
        $childDisciplinaryRecords = StudentDisciplinaryRecord::withoutGlobalScopes()
            ->whereIn('student_id', $childRecordIds)
            ->with(['student.user'])
            ->latest()
            ->get();

        $childCertificates = StudentTransferCertificate::withoutGlobalScopes()
            ->whereIn('student_id', $childRecordIds)
            ->with(['student.user'])
            ->latest()
            ->get();

        return view('pages.parent.dashboard', compact(
            'user',
            'school',
            'children',
            'selectedChild',
            'childPayments',
            'totalPaid',
            'totalOutstanding',
            'recentMarks',
            'notices',
            'attendance',
            'overallGrade',
            'behaviorPoints',
            'recentGrades',
            'eventsAndHomework',
            'teacherAnnouncement',
            'childDisciplinaryRecords',
            'childCertificates'
        ));
    }

    /**
     * Submit offline payment (Bank Transfer / UPI / Cash) for accountant verification.
     */
    public function submitOfflinePayment(Request $request)
    {
        $this->validate($request, [
            'payment_record_id' => 'required|exists:payment_records,id',
            'amt_paid' => 'required|numeric|min:1',
            'payment_method' => 'required|in:upi,bank_transfer,cash',
            'transaction_reference' => 'required|string|min:3|max:150',
            'notes' => 'nullable|string|max:500',
            'evidence_file' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $result = OfflinePaymentService::submit(
            Auth::user(),
            (int) $request->payment_record_id,
            (float) $request->amt_paid,
            (string) $request->payment_method,
            (string) $request->transaction_reference,
            $request->notes,
            $request->file('evidence_file'),
            $request->ip()
        );

        if (!$result['ok'] && $result['status_code'] === 404) {
            abort(404, $result['message']);
        }
        if (!$result['ok'] && $result['status_code'] === 403) {
            abort(403, $result['message']);
        }
        if (!$result['ok']) {
            return back()->with('flash_danger', $result['message']);
        }

        return back()->with('flash_success', $result['message']);
    }

    /**
     * Shared helper to get parent context and selected child.
     */
    private function getParentContext(Request $request)
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $children = StudentRecord::where('my_parent_id', $user->id)
            ->with(['user', 'my_class', 'section'])
            ->get();

        foreach ($children as $ch) {
            if ($ch->user && (!$ch->user->photo || str_contains($ch->user->photo, 'localhost'))) {
                $ch->user->photo = Qs::getDefaultUserImage();
            }
        }

        $selectedChildId = $request->query('child', $children->first()?->id);
        $selectedChild = $children->firstWhere('id', $selectedChildId) ?? $children->first();

        return [$user, $school, $children, $selectedChild];
    }

    /**
     * 1. Dedicated Attendance Feature Page
     */
    public function attendance(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);

        $childUserId = $selectedChild ? ($selectedChild->user_id ?? $selectedChild->id) : null;
        $childRecordId = $selectedChild ? $selectedChild->id : 0;
        $attendanceData = AttendanceDataService::getStudentAttendanceData(
            $selectedChild?->user?->name ?? 'Student',
            $childUserId,
            $childRecordId ?: null,
            $school?->id ?: ($selectedChild?->school_id ?: $user?->school_id)
        );
        $attendanceStats = $attendanceData['attendanceStats'];
        $dailyLogs = $attendanceData['dailyLogs'];
        $absentDetails = $attendanceData['absentDetails'];
        $excusedDetails = $attendanceData['excusedDetails'];

        AcademicCollaborationService::ensureBaselineExcuses();
        $leaveRequests = AttendanceExcuse::where(function ($q) use ($childUserId, $childRecordId) {
                $q->where('student_id', $childUserId)
                  ->orWhere('student_id', $childRecordId);
            })
            ->orderBy('id', 'desc')
            ->get();

        return view('pages.parent.attendance', compact('user', 'school', 'children', 'selectedChild', 'attendanceStats', 'dailyLogs', 'absentDetails', 'excusedDetails', 'leaveRequests'));
    }

    /**
     * Submit an absence excuse note for child.
     */
    public function submitAttendanceExcuse(Request $request)
    {
        $this->validate($request, [
            'student_id' => 'required',
            'excuse_date' => 'required|date',
            'reason' => 'required|string',
            'remarks' => 'required|string|max:500',
        ]);

        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $studentId = $request->input('student_id') ?: ($selectedChild ? ($selectedChild->user_id ?? $selectedChild->id) : null);

        $ownsChild = $children->contains(function ($ch) use ($studentId) {
            return (string) $ch->id === (string) $studentId || (string) $ch->user_id === (string) $studentId;
        });
        if (!$ownsChild) {
            abort(403, 'You are not authorized to submit an absence excuse for this student.');
        }

        $schoolId = $school?->id ?: ($selectedChild?->school_id ?: $user?->school_id);
        if (!$schoolId) {
            return back()->with('flash_danger', 'Unable to determine active school context for absence notice.');
        }

        AttendanceExcuse::create([
            'school_id'    => $schoolId,
            'student_id'   => $studentId,
            'submitted_by' => Auth::id(),
            'excuse_date'  => $request->excuse_date,
            'reason'       => $request->reason,
            'remarks'      => $request->remarks,
            'status'       => 'pending',
        ]);

        return back()->with('flash_success', 'Absence notice submitted successfully! The class teacher and attendance desk have been notified.');
    }

    /**
     * 2. Academics & Grades Portal
     */
    public function grades(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);

        $activeTerm = $request->query('term', 'annual'); // 'annual', '1', '2', '3'
        $transcript = StudentMarksheetDataService::buildTranscriptData(
            $selectedChild?->user,
            $selectedChild,
            $school
        );

        $terms = $transcript['terms'];
        $annual_subjects = $transcript['annual_subjects'];
        $annual_summary = $transcript['annual_summary'];
        $subjects = $transcript['subjects'];
        $summary = $transcript['summary'];
        $isResultReleased = $transcript['isResultReleased'];
        $termResultRelease = $transcript['termResultRelease'];

        $schoolId = $school?->id ?: ($selectedChild?->school_id ?: $user?->school_id);
        $studentIds = array_values(array_unique(array_filter([
            $selectedChild?->user_id,
            $selectedChild?->id,
        ])));

        $principalHonor = !empty($studentIds)
            ? PrincipalHonor::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->whereIn('student_id', $studentIds)
                ->latest()
                ->first()
            : null;

        return view('pages.parent.grades', compact(
            'user',
            'school',
            'children',
            'selectedChild',
            'activeTerm',
            'terms',
            'annual_subjects',
            'annual_summary',
            'subjects',
            'summary',
            'isResultReleased',
            'termResultRelease',
            'principalHonor'
        ));
    }

    /**
     * Dedicated Standalone A4 Print View for Parent Marksheets
     */
    public function marksheetPrint(Request $request)
    {
        [$d] = $this->compileMarksheetDocumentData($request);
        if (!$d['isResultReleased']) {
            return redirect()->route('parent.grades', ['child' => $request->query('child')])
                ->with('flash_warning', 'Term Examination Results Locked: Printable marksheet is unavailable until Principal release clearance.');
        }
        $d['pdfDownloadUrl'] = route('parent.grades.pdf', ['child' => $request->query('child'), 'term' => $request->query('term', 'annual')]);
        return view('pages.common.official_marksheet_document', $d);
    }

    /**
     * Dedicated Binary PDF Download for Parent Marksheets (Backed by Object Storage Caching)
     */
    public function marksheetPdf(Request $request)
    {
        [$d, $user, $school, $selectedChild] = $this->compileMarksheetDocumentData($request);
        if (!$d['isResultReleased']) {
            return redirect()->route('parent.grades', ['child' => $selectedChild?->id ?? $request->query('child')])
                ->with('flash_warning', 'Term Examination Results Locked: PDF download is unavailable until Principal release clearance.');
        }
        $d['pdfDownloadUrl'] = route('parent.grades.pdf', ['child' => $request->query('child'), 'term' => $request->query('term', 'annual')]);

        $cleanName = preg_replace('/[^A-Za-z0-9_]/', '_', $d['studentName']);
        $cleanTerm = preg_replace('/[^A-Za-z0-9_]/', '_', $d['termTitle']);
        $downloadName = "Official_Marksheet_{$cleanName}_{$cleanTerm}.pdf";

        $schoolId = (int) ($school?->id ?: ($selectedChild?->school_id ?: ($user?->school_id ?: 0)));
        $studentId = (int) ($selectedChild?->id ?: $request->query('child', 0));
        $storagePath = DocumentStorageService::marksheetPath($schoolId, $studentId, (string) $d['termTitle']);

        return DocumentStorageService::serveOrGenerate($storagePath, $downloadName, function () use ($d) {
            return DocumentStorageService::makePdf('pages.common.official_marksheet_document', $d)->output();
        });
    }

    protected function compileMarksheetDocumentData(Request $request): array
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $d = StudentMarksheetDataService::compileDocumentData(
            $selectedChild?->user,
            $selectedChild,
            $school,
            (string) $request->query('term', 'annual')
        );

        return [$d, $user, $school, $selectedChild];
    }

    /**
     * Official Reports & Records Portal
     * Displays: Head of School Circulars, Principal's Golden Distinctions, Official Documents & Certificates, Disciplinary Records & Conduct Sanctions
     */
    public function reports(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);

        PrincipalCollaborationService::ensureBaselinePrincipalData();

        $principalDirectives = Qs::getPrincipalActiveDirectives('parents');

        $childId = $selectedChild ? ($selectedChild->user_id ?? $selectedChild->id) : null;
        $childHonors = $childId ? Qs::getStudentPrincipalHonors($childId) : collect();

        $allChildrenIds = $children->pluck('id')->merge($children->pluck('user_id'))->filter()->unique()->toArray();
        $childRecordIds = $request->has('child') && $selectedChild
            ? array_unique(array_filter([$selectedChild->id, $selectedChild->user_id]))
            : $allChildrenIds;

        $schoolId = $school ? $school->id : ($user ? $user->school_id : null);

        $childDisciplinaryRecords = !empty($childRecordIds)
            ? StudentDisciplinaryRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->whereIn('student_id', $childRecordIds)
                ->with(['student.user'])
                ->latest()
                ->get()
            : collect();

        $childCertificates = !empty($childRecordIds)
            ? StudentTransferCertificate::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->whereIn('student_id', $childRecordIds)
                ->with(['student.user'])
                ->latest()
                ->get()
            : collect();

        return view('pages.parent.reports', compact(
            'user',
            'school',
            'children',
            'selectedChild',
            'principalDirectives',
            'childHonors',
            'childCertificates',
            'childDisciplinaryRecords'
        ));
    }

    /**
     * 3. Fees & Payments Portal
     */
    public function fees(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $childId = $selectedChild ? $selectedChild->user_id : null;
        $sessionYear = Qs::getCurrentSession();

        $prs = PaymentRecord::where('student_id', $childId)
            ->where('year', $sessionYear)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'cancelled');
            })
            ->with(['payment', 'receipt'])
            ->get();

        if ($prs->isNotEmpty()) {
            $feeHeads = $prs->map(function ($pr) {
                return [
                    'id' => $pr->id,
                    'name' => $pr->payment->title ?? 'Tuition Fee',
                    'term' => $pr->payment->term ? 'Term ' . $pr->payment->term : 'Term 1',
                    'amount' => (float) ($pr->payment->amount ?? 0),
                    'paid' => (float) $pr->amt_paid,
                    'balance' => (float) $pr->balance,
                    'status' => $pr->paid ? 'Paid' : ($pr->amt_paid > 0 ? 'Partial' : 'Pending'),
                ];
            });

            $totalFee = $prs->sum(function ($pr) {
                return (float) ($pr->payment->amount ?? 0); });
            $totalPaid = $prs->sum('amt_paid');
            $totalPending = $prs->sum('balance');

            $activePrId = optional($prs->firstWhere('balance', '>', 0))->id ?? $prs->first()->id;

            $receipts = Receipt::whereIn('pr_id', $prs->pluck('id'))
                ->latest()
                ->get();

            $paymentHistory = $receipts->map(function ($rc) {
                return [
                    'id' => $rc->id,
                    'ref' => $rc->receipt_no ?: ($rc->transaction_reference ?: ('REC-' . $rc->id)),
                    'date' => $rc->verified_at ? Carbon::parse($rc->verified_at)->format('M d, Y') : ($rc->created_at ? $rc->created_at->format('M d, Y') : '-'),
                    'method' => strtoupper(str_replace('_', ' ', $rc->payment_method)),
                    'amount' => (float) $rc->amt_paid,
                    'status' => ucfirst($rc->status),
                ];
            });
        } else {
            $activePrId = null;
            $feeHeads = collect();
            $totalFee = 0;
            $totalPaid = 0;
            $totalPending = 0;
            $paymentHistory = collect();
        }

        // Check for live published Fee Structure configured by School Owner for selected child
        $publishedStructure = null;
        if ($selectedChild && $selectedChild->my_class_id) {
            $publishedStructure = ClassFeeStructure::where('my_class_id', $selectedChild->my_class_id)
                ->where('status', 'published')
                ->with(['items.component', 'instalments'])
                ->latest('published_at')
                ->first();
        }

        if ($publishedStructure && $publishedStructure->instalments->isNotEmpty()) {
            $totalFee = (float) $publishedStructure->total_annual_fee;
            $totalPending = max(0, $totalFee - $totalPaid);
            $cumulativePaid = $totalPaid;

            $feeHeads = $publishedStructure->items->map(function ($item) use ($totalPaid, $publishedStructure) {
                $cName = $item->component?->name ?? 'Fee Component';
                $amt = (float) $item->term_1_amount;
                return (object) [
                    'name'    => $cName,
                    'amount'  => $amt,
                    'paid'    => min($amt, $totalPaid),
                    'balance' => max(0, $amt - $totalPaid),
                ];
            });

            $wholeYearSchedule = $publishedStructure->instalments->sortBy('instalment_number')->values()->map(function ($inst, $idx) use (&$cumulativePaid, $publishedStructure) {
                $instTotal = (float) $inst->total_amount;
                $instPaid = min($instTotal, max(0, $cumulativePaid));
                $instBal = max(0, $instTotal - $instPaid);
                $cumulativePaid -= $instPaid;

                $isFuture = ($idx >= 2 && $instPaid <= 0 && ($inst->status !== 'published' || ($inst->due_date && Carbon::parse($inst->due_date)->isFuture())));
                $isPastOrCurrent = !$isFuture;
                $isCurrent = (!$isFuture && $instBal > 0 && $idx <= 1);

                $heads = $publishedStructure->items->map(function ($item) use ($inst, $publishedStructure) {
                    $cName = $item->component?->name ?? 'Fee Component';
                    $isAnnual = $item->billing_type === 'annual_one_time';
                    $headAmt = $isAnnual ? ($inst->instalment_number == 1 ? (float)$item->term_1_amount : 0) : round((float)$item->term_1_amount / max(1, $publishedStructure->instalment_count), 2);
                    if ($headAmt <= 0) return null;
                    return [
                        'name'    => $cName,
                        'amount'  => $headAmt,
                        'paid'    => $headAmt,
                        'balance' => 0,
                    ];
                })->filter()->values()->toArray();

                return [
                    'installment_no' => $inst->instalment_number,
                    'name'           => $inst->title ?: "Installment {$inst->instalment_number}",
                    'term'           => "Term {$inst->instalment_number}" . ($isCurrent ? ' (Current Active)' : ''),
                    'due_date'       => $inst->due_date ? date('M d, Y', strtotime($inst->due_date)) : ('Term ' . $inst->instalment_number . ' Due Date'),
                    'amount'         => $instTotal,
                    'paid'           => $instPaid,
                    'balance'        => $instBal,
                    'status'         => $instBal > 0 ? 'Pending' : 'Paid',
                    'status_label'   => $instBal > 0 ? 'Due Now (Active)' : 'Paid & Cleared',
                    'badge'          => $instBal > 0 ? 'danger' : 'success',
                    'is_current'     => $isCurrent,
                    'is_future'      => !$isPastOrCurrent,
                    'unlock_date'    => $inst->due_date ? date('M d, Y', strtotime($inst->due_date)) : 'Upcoming',
                    'heads'          => $heads,
                ];
            });
        } elseif ($prs->isNotEmpty()) {
            $wholeYearSchedule = $prs->values()->map(function ($pr, $idx) {
                $amt = (float) ($pr->payment->amount ?? ($pr->amt_paid + $pr->balance));
                $paid = (float) $pr->amt_paid;
                $bal = (float) $pr->balance;
                return [
                    'installment_no' => $idx + 1,
                    'name'           => $pr->payment->title ?? ('Fee Invoice #' . ($idx + 1)),
                    'term'           => $pr->year ?: 'Current Session',
                    'due_date'       => $pr->payment?->due_date ? date('M d, Y', strtotime($pr->payment->due_date)) : 'Due Upon Issue',
                    'amount'         => $amt,
                    'paid'           => $paid,
                    'balance'        => $bal,
                    'status'         => $bal > 0 ? 'Pending' : 'Paid',
                    'status_label'   => $bal > 0 ? 'Due Now (Active)' : 'Paid & Cleared',
                    'badge'          => $bal > 0 ? 'danger' : 'success',
                    'is_current'     => $bal > 0,
                    'is_future'      => false,
                    'unlock_date'    => 'Active',
                    'heads'          => [
                        ['name' => $pr->payment->title ?? 'Institutional Fee', 'amount' => $amt, 'paid' => $paid, 'balance' => $bal],
                    ],
                ];
            });
        } else {
            $wholeYearSchedule = collect();
        }

        $liveExamSchedule = [];
        if ($selectedChild && $selectedChild->my_class_id) {
            $examTt = TimeTable::withoutGlobalScopes()
                ->whereHas('tt_record', fn($q) => $q->where('my_class_id', $selectedChild->my_class_id)->whereNotNull('exam_id'))
                ->with(['subject', 'time_slot'])
                ->whereNotNull('exam_date')
                ->orderBy('exam_date')
                ->get();
            foreach ($examTt as $slot) {
                $liveExamSchedule[] = [
                    'date'    => $slot->exam_date,
                    'time'    => $slot->time_slot?->full ?: 'Scheduled',
                    'subject' => $slot->subject?->name ?? 'Examination Paper',
                    'code'    => strtoupper($slot->subject?->slug ?? 'EXM'),
                    'room'    => 'Examination Hall',
                ];
            }
        }

        // Examination Admit Card Clearance status for Parent Portal
        $isExamCleared = ($totalPending <= 0) || (isset($prs) && $prs->isNotEmpty() && $prs->contains(function ($pr) {
            return (bool) $pr->exam_cleared || (bool) $pr->paid;
        }));
        $examHallTicket = [
            'is_cleared'       => $isExamCleared,
            'status'           => $isExamCleared ? 'Cleared & Authorized' : 'Withheld — Pending Accounts Clearance',
            'badge'            => $isExamCleared ? 'success' : 'warning',
            'balance_due'      => $totalPending,
            'admit_card_no'    => 'ADM-' . ($selectedChild?->adm_no ?? ('LUM-' . ($selectedChild?->id ?: 0))) . '-' . date('Y'),
            'exam_term'        => $sessionYear . ' Assessment',
            'verified_by'      => $isExamCleared ? 'Accounts & Bursar Desk' : 'Pending',
            'candidate_name'   => $selectedChild?->user?->name ?: 'Student',
            'candidate_photo'  => $selectedChild?->user?->photo ?: asset('global_assets/images/placeholders/placeholder.jpg'),
            'adm_no'           => $selectedChild?->adm_no ?? ('STU-' . ($selectedChild?->id ?: 0)),
            'class_name'       => ($selectedChild?->my_class?->name ?: 'Assigned Class') . ($selectedChild?->section ? ' - ' . $selectedChild->section->name : ''),
            'exam_center'      => ($school?->name ?: 'Main Campus') . ' Examination Hall',
            'seat_no'          => 'Assigned by Invigilator',
            'academic_session' => $sessionYear ?: (date('Y') . '-' . (date('Y') + 1)),
            'exam_schedule'    => $liveExamSchedule,
        ];

        // Cross-wiring: Disciplinary sanction fines imposed by Principal
        $disciplinaryFines = StudentDisciplinaryRecord::where('student_id', $selectedChild ? $selectedChild->id : 0)
            ->where('fine_amount', '>', 0)
            ->latest()
            ->get();

        return view('pages.parent.fees', compact(
            'user',
            'school',
            'children',
            'selectedChild',
            'feeHeads',
            'totalFee',
            'totalPaid',
            'totalPending',
            'paymentHistory',
            'activePrId',
            'examHallTicket',
            'disciplinaryFines',
            'wholeYearSchedule'
        ));
    }

    /**
     * 4. Homework & Assignments Tracker (Scoped strictly by selected child's school & class)
     */
    public function homework(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $schoolId = $school?->id ?: ($selectedChild?->school_id ?: $user?->school_id);
        $homeworkList = collect();

        if ($selectedChild) {
            $childUserId = $selectedChild->user_id ?? $selectedChild->id;
            $dbAssignments = $this->scopeToSchoolOrShared(
                    Assignment::withoutGlobalScopes()->with('teacher:id,name'),
                    $schoolId
                )
                ->when($selectedChild->my_class_id, function ($q) use ($selectedChild) {
                    $q->where(function ($subQ) use ($selectedChild) {
                        $subQ->where('my_class_id', $selectedChild->my_class_id)
                            ->orWhereNull('my_class_id');
                    });
                })
                ->where('status', '!=', 'archived')
                ->orderBy('id', 'desc')
                ->get();

            $mySubmissions = AssignmentSubmission::withoutGlobalScopes()
                ->where('student_id', $childUserId)
                ->get()
                ->keyBy('assignment_id');

            foreach ($dbAssignments as $da) {
                $sub = $mySubmissions->get($da->id);
                $isGraded = $sub && $sub->status === 'graded';
                $isSubmitted = $sub !== null;

                $homeworkList->push([
                    'id'           => $da->id,
                    'subject'      => $da->subject_name ?: 'General',
                    'title'        => $da->title,
                    'due_date'     => $da->due_date ? Carbon::parse($da->due_date)->format('M d, Y') : 'Open Deadline',
                    'status'       => $isGraded ? 'evaluated' : ($isSubmitted ? 'completed' : 'pending'),
                    'priority'     => $da->category === 'Lab Report' ? 'high' : 'medium',
                    'teacher'      => $da->teacher->name ?? 'Faculty Member',
                    'score'        => $sub ? ($isGraded ? ($sub->grade ?: ($sub->score . '/100')) : 'Submitted') : null,
                    'instructions' => $da->instructions ?: 'Review assignment requirements and submit in student portal.',
                ]);
            }
        }

        return view('pages.parent.homework', compact('user', 'school', 'children', 'selectedChild', 'homeworkList'));
    }

    /**
     * Mark homework completed.
     */
    public function completeHomework(Request $request, $id)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $childUserId = $request->input('student_id') ?: ($selectedChild ? ($selectedChild->user_id ?? $selectedChild->id) : null);

        $ownsChild = $childUserId && $children->contains(function ($ch) use ($childUserId) {
            return (string) $ch->id === (string) $childUserId || (string) $ch->user_id === (string) $childUserId;
        });
        if (!$ownsChild) {
            abort(403, 'You are not authorized to update homework for this student.');
        }

        $schoolId = $school?->id ?: ($selectedChild?->school_id ?: $user?->school_id);
        $assignment = Assignment::withoutGlobalScopes()
            ->where(function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId);
            })
            ->find($id);
        if (!$assignment) {
            abort(404, 'Assignment record not found in this institution.');
        }

        AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id'    => $childUserId,
            ],
            [
                'school_id'    => $schoolId,
                'notes'        => 'Marked as completed by parent (' . $user->name . ')',
                'submitted_at' => now(),
                'status'       => 'submitted',
            ]
        );

        return back()->with('flash_success', 'Assignment marked as completed! Your student status has been updated.');
    }

    /**
     * 6. School Academic Calendar
     */
    public function calendar(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $schoolId = $school?->id ?: $user?->school_id;

        $events = collect();

        $notices = Notice::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('is_active', true)
            ->whereIn('audience', ['all', 'parents', 'students'])
            ->latest()
            ->take(10)
            ->get();
        foreach ($notices as $notice) {
            $dt = $notice->event_date ?? $notice->created_at ?? now();
            $events->push([
                'date'  => Carbon::parse($dt)->format('M d, Y'),
                'day'   => Carbon::parse($dt)->format('l'),
                'title' => $notice->title,
                'type'  => $notice->priority === 'urgent' ? 'exam' : 'event',
                'color' => $notice->priority === 'urgent' ? '#4E0D1B' : '#10223D',
                'time'  => 'Circular / Notice',
            ]);
        }

        if ($selectedChild && $selectedChild->my_class_id) {
            $examSlots = TimeTable::withoutGlobalScopes()
                ->whereHas('tt_record', fn($q) => $q->where('my_class_id', $selectedChild->my_class_id)->whereNotNull('exam_id'))
                ->with(['subject', 'time_slot'])
                ->whereNotNull('exam_date')
                ->orderBy('exam_date')
                ->take(15)
                ->get();
            foreach ($examSlots as $slot) {
                $dt = Carbon::parse($slot->exam_date);
                $events->push([
                    'date'  => $dt->format('M d, Y'),
                    'day'   => $dt->format('l'),
                    'title' => ($slot->subject?->name ?? 'Examination') . ' Exam',
                    'type'  => 'exam',
                    'color' => '#4E0D1B',
                    'time'  => $slot->time_slot?->full ?: 'Scheduled Exam',
                ]);
            }
        }

        return view('pages.parent.calendar', compact('user', 'school', 'children', 'selectedChild', 'events'));
    }

    /**
     * 7. Parent Support & Helpdesk
     */
    public function support(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);

        $faqs = collect([
            [
                'q' => 'How do I pay fees online or upload offline transfer proof?',
                'a' => 'You can visit the Fees & Payments tab from the sidebar. Click "Pay Now" to use the instant gateway, or choose "Bank / UPI Slip" to attach a receipt screenshot for accountant verification.'
            ],
            [
                'q' => 'How can I submit an absence note when my child is sick?',
                'a' => 'Navigate to the Attendance tab in your sidebar. Click the "Submit Absence Note" button at the top, select the date, choose the reason (Medical / Emergency), and submit directly to the class teacher.'
            ],
            [
                'q' => 'Where can I download my child’s official marksheets and report cards?',
                'a' => 'Go to the Academics & Grades tab in the sidebar. You can view all continuous assessment and exam scores, as well as click "Download Official Term Marksheet (PDF)" to print.'
            ],
            [
                'q' => 'Who do I contact regarding school administrative or transport inquiries?',
                'a' => 'Please use the Support Ticket form below to contact the Head of School office or call ' . ($school?->phone ?: 'your school administration office') . '.'
            ]
        ]);

        $tickets = HelpdeskTicket::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('user_type', 'parent')
            ->orderBy('id', 'desc')
            ->get();

        return view('pages.parent.support', compact('user', 'school', 'children', 'selectedChild', 'faqs', 'tickets'));
    }

    /**
     * Submit parent support ticket (Persists to Database Helpdesk).
     */
    public function submitTicket(Request $request)
    {
        $this->validate($request, [
            'category' => 'required|string',
            'subject'  => 'required|string|max:150',
        ]);

        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $schoolId = $school?->id ?: ($selectedChild?->school_id ?: $user?->school_id);
        $ticketNo = 'TK-' . rand(10000, 99999);
        $message = $request->input('description') ?: $request->input('message', 'Helpdesk ticket inquiry');

        HelpdeskTicket::create([
            'school_id' => $schoolId,
            'user_id'   => $user->id,
            'user_type' => 'parent',
            'ticket_no' => $ticketNo,
            'category'  => $request->category ?: 'General',
            'subject'   => $request->subject,
            'message'   => $message,
            'priority'  => $request->input('priority', 'medium'),
            'status'    => 'open',
        ]);

        ParentPrincipalInquiry::create([
            'school_id'      => $schoolId,
            'parent_id'      => $user->id,
            'parent_name'    => $user->name ?? 'Parent',
            'student_id'     => $selectedChild ? ($selectedChild->user_id ?? $selectedChild->id) : null,
            'student_name'   => $selectedChild ? ($selectedChild->user->name ?? 'Enrolled Child') : 'General Inquiry',
            'subject'        => '[' . ucfirst($request->category) . ' Support] ' . $request->subject,
            'message'        => $message,
            'status'         => 'pending',
            'internal_notes' => 'Ticket #' . $ticketNo . ' logged via Parent Helpdesk portal.',
        ]);

        return back()->with('flash_success', 'Support Ticket #' . $ticketNo . ' created successfully! Recorded directly on the Head of School Helpdesk.');
    }

    /**
     * Export Real RFC-5545 Academic Calendar ICS File for Apple Calendar / Google Calendar
     */
    public function exportCalendarIcs(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $schoolId = $school?->id ?: $user?->school_id;
        $schoolName = $school?->name ?: config('app.name', 'School Calendar');
        $schoolDomain = ($school?->slug ?: 'school') . '.local';
        $events = [];

        $notices = Notice::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('is_active', true)
            ->whereIn('audience', ['all', 'parents', 'students'])
            ->latest()
            ->take(15)
            ->get();
        foreach ($notices as $notice) {
            $dt = Carbon::parse($notice->event_date ?? $notice->created_at ?? now());
            $events[] = [
                'title' => str_replace(["\r", "\n", ',', ';'], ' ', (string) $notice->title),
                'start' => $dt->copy()->setTime(9, 0)->utc()->format('Ymd\THis\Z'),
                'end'   => $dt->copy()->setTime(10, 0)->utc()->format('Ymd\THis\Z'),
                'desc'  => str_replace(["\r", "\n", ',', ';'], ' ', strip_tags((string) ($notice->content ?? $notice->title))),
            ];
        }

        if ($selectedChild && $selectedChild->my_class_id) {
            $examSlots = TimeTable::withoutGlobalScopes()
                ->whereHas('tt_record', fn($q) => $q->where('my_class_id', $selectedChild->my_class_id)->whereNotNull('exam_id'))
                ->with(['subject'])
                ->whereNotNull('exam_date')
                ->orderBy('exam_date')
                ->take(20)
                ->get();
            foreach ($examSlots as $slot) {
                $dt = Carbon::parse($slot->exam_date);
                $events[] = [
                    'title' => ($slot->subject?->name ?? 'Examination') . ' Exam',
                    'start' => $dt->copy()->setTime(9, 0)->utc()->format('Ymd\THis\Z'),
                    'end'   => $dt->copy()->setTime(12, 0)->utc()->format('Ymd\THis\Z'),
                    'desc'  => 'Official examination schedule for ' . ($selectedChild->my_class?->name ?? 'student'),
                ];
            }
        }

        $ics = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "PRODID:-//{$schoolName}//Academic Calendar//EN\r\n";
        $ics .= "CALSCALE:GREGORIAN\r\n";
        $ics .= "METHOD:PUBLISH\r\n";
        $ics .= "X-WR-CALNAME:{$schoolName} Academic Calendar\r\n";

        foreach ($events as $ev) {
            $ics .= "BEGIN:VEVENT\r\n";
            $ics .= "UID:" . md5($ev['title'] . $ev['start'] . ($schoolId ?? '0')) . "@{$schoolDomain}\r\n";
            $ics .= "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
            $ics .= "DTSTART:" . $ev['start'] . "\r\n";
            $ics .= "DTEND:" . $ev['end'] . "\r\n";
            $ics .= "SUMMARY:" . $ev['title'] . "\r\n";
            $ics .= "DESCRIPTION:" . $ev['desc'] . "\r\n";
            $ics .= "LOCATION:{$schoolName}\r\n";
            $ics .= "STATUS:CONFIRMED\r\n";
            $ics .= "END:VEVENT\r\n";
        }

        $ics .= "END:VCALENDAR\r\n";
        $slug = Str::slug($schoolName ?: 'school');

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $slug . '-academic-calendar.ics"',
        ]);
    }

    /**
     * Resolve an authorized child StudentRecord belonging to the authenticated parent.
     */
    protected function findAuthorizedChild($childId = null): ?StudentRecord
    {
        $user = Auth::user();
        $studentQuery = StudentRecord::withoutGlobalScope(SchoolScope::class)
            ->where('my_parent_id', $user->id)
            ->where(function ($q) use ($user) {
                if ($user->school_id) {
                    $q->where('school_id', $user->school_id)->orWhereNull('school_id');
                }
            })
            ->with(['user', 'my_class', 'section']);

        return $childId
            ? (clone $studentQuery)->find($childId)
            : (clone $studentQuery)->first();
    }

    /**
     * View comprehensive multi-curriculum terminal report card
     */
    public function reportCard(Request $request, $child_id = null)
    {
        $student = $this->findAuthorizedChild($child_id);
        if (!$student) {
            return redirect()->route('parent.dashboard')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
        }

        $scale = $request->input('scale', ReportCardService::SCALE_CBSE);
        $data = ReportCardService::buildReportCard($student->id, null, $scale);

        return view('pages.parent.report_card', $data);
    }

    public function reportCardPdf(Request $request, $child_id = null)
    {
        $student = $this->findAuthorizedChild($child_id);
        if (!$student) {
            return redirect()->route('parent.dashboard')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
        }

        $scale = $request->input('scale', ReportCardService::SCALE_CBSE);
        $data = ReportCardService::buildReportCard($student->id, null, $scale);
        $school = $student->school_id ? School::find($student->school_id) : TenantContext::getSchool();
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $student->adm_no ?: ('STU_' . $student->id));

        return DocumentStorageService::downloadPdf(
            'pages.principal.bulk_report_cards_pdf',
            [
                'dossiers'    => [$data],
                'targetClass' => $student->my_class,
                'scale'       => $scale,
                'school'      => $school,
            ],
            "Report_Card_{$code}.pdf"
        );
    }

    public function admitCardPdf($child_id = null)
    {
        $student = $this->findAuthorizedChild($child_id);
        if (!$student) {
            return redirect()->route('parent.fees')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
        }

        $school = $student->school_id ? School::find($student->school_id) : TenantContext::getSchool();
        $payload = StudentMarksheetDataService::compileAdmitCardData($student, $school);
        $filename = 'Admit_Card_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $payload['adm_no']) . '.pdf';

        return DocumentStorageService::downloadPdf('pages.common.admit_card_pdf', $payload, $filename);
    }

    protected function buildPickupPassData($child_id = null): ?array
    {
        $user = Auth::user();
        $student = $this->findAuthorizedChild($child_id);
        if (!$student) {
            return null;
        }

        $today = now()->format('l, d F Y');
        $token = Qs::generateDailyPickupToken((int) $student->id, (int) $user->id);

        return compact('student', 'user', 'today', 'token');
    }

    /**
     * View dynamic student dismissal pickup pass with QR code
     */
    public function pickupPass(Request $request, $child_id = null)
    {
        $data = $this->buildPickupPassData($child_id);
        if (!$data) {
            return redirect()->route('parent.dashboard')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
        }

        return view('pages.parent.pickup_pass', $data);
    }

    public function pickupPassPdf($child_id = null)
    {
        $data = $this->buildPickupPassData($child_id);
        if (!$data) {
            return redirect()->route('parent.dashboard')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
        }

        $student = $data['student'];
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $student->adm_no ?: ('STU_' . $student->id));

        return DocumentStorageService::downloadPdf(
            'pages.parent.pickup_pass_pdf',
            $data,
            "Pickup_Pass_{$code}.pdf"
        );
    }

    protected function buildChildPromotionCertificate(StudentRecord $student): ?array
    {
        try {
            return AutoPromotionService::getPromotionCertificate($student->user_id);
        } catch (Throwable $e) {
            Log::info('Promotion certificate unavailable for student ' . $student->user_id . ': ' . $e->getMessage());
            return null;
        }
    }

    /**
     * View Child Digital Annual Promotion Advancement Certificate
     */
    public function promotionCertificate(Request $request, $child_id = null)
    {
        $student = $this->findAuthorizedChild($child_id);
        if (!$student) {
            return redirect()->route('parent.dashboard')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
        }

        $certificate = $this->buildChildPromotionCertificate($student);
        if (!$certificate) {
            return redirect()->route('parent.dashboard')->with('flash_warning', 'Official promotion certificate has not been issued for this session yet.');
        }
        return view('pages.principal.promotion_certificate', compact('certificate'));
    }

    public function promotionCertificatePdf($child_id = null)
    {
        $student = $this->findAuthorizedChild($child_id);
        if (!$student) {
            return redirect()->route('parent.dashboard')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
        }

        $certificate = $this->buildChildPromotionCertificate($student);
        if (!$certificate) {
            return redirect()->route('parent.dashboard')->with('flash_warning', 'Official promotion certificate has not been issued for this session yet.');
        }
        $school = $student->school_id ? School::find($student->school_id) : TenantContext::getSchool();
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $certificate['code']);

        return DocumentStorageService::downloadPdf(
            'pages.principal.promotion_certificate_pdf',
            compact('certificate', 'school'),
            "Advancement_Certificate_{$code}.pdf"
        );
    }

    /**
     * "Welcome to Next Grade" Transition Kit for Child
     */
    public function transitionKit(Request $request, $child_id = null)
    {
        $student = $this->findAuthorizedChild($child_id);
        if (!$student) {
            return redirect()->route('parent.dashboard')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
        }

        $myClass = $student->my_class;
        $nextClass = $myClass ? ($myClass->next_class ?: $myClass) : null;
        $classId = $nextClass ? $nextClass->id : ($myClass ? $myClass->id : 1);

        $subjects = Subject::where('my_class_id', $classId)->with('teacher')->get();
        $books = Book::where('my_class_id', $classId)->take(6)->get();

        if ($books->isEmpty()) {
            $books = Book::take(6)->get();
        }

        return view('pages.student.transition_kit', [
            'sr' => $student,
            'myClass' => $myClass,
            'nextClass' => $nextClass,
            'subjects' => $subjects,
            'books' => $books,
            'is_parent_view' => true,
        ]);
    }

    public function ptm(Request $request)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        $teachers = $selectedChild ? PtmAndMessagingService::getTeachersForStudent($selectedChild) : collect();
        $teacherIds = $teachers->pluck('id')->all();

        $ptmSlots = collect();
        $messages = collect();
        if ($selectedChild) {
            $schoolId = $selectedChild->school_id ?: $user->school_id;
            $ptmSlots = PtmSlot::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->when(!empty($teacherIds), fn($q) => $q->whereIn('teacher_id', $teacherIds))
                ->where(function ($q) use ($user) {
                    $q->where('status', 'open')->orWhere('parent_id', $user->id);
                })
                ->with(['teacher', 'studentRecord.user'])
                ->orderBy('meeting_date')
                ->orderBy('id')
                ->get();

            $messages = ParentTeacherMessage::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('parent_id', $user->id)
                ->with(['teacher', 'student'])
                ->orderByDesc('id')
                ->get();
        }

        return view('pages.parent.ptm', compact('user', 'school', 'children', 'selectedChild', 'teachers', 'ptmSlots', 'messages'));
    }

    public function sendTeacherMessage(Request $request)
    {
        $validated = $request->validate([
            'child_id'   => 'nullable|integer',
            'teacher_id' => 'required|integer',
            'subject'    => 'required|string|max:150',
            'message'    => 'required|string|max:1500',
        ]);

        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        if (!$selectedChild) {
            return back()->with('flash_danger', 'No enrolled scholar found for your parent account.');
        }

        $allowedTeachers = PtmAndMessagingService::getTeachersForStudent($selectedChild)->pluck('id')->all();
        if (!in_array((int) $validated['teacher_id'], $allowedTeachers, true)) {
            abort(403, 'SECURITY VIOLATION: You can only message teachers assigned to your child.');
        }

        PtmAndMessagingService::sendParentMessage(
            $user,
            $selectedChild,
            (int) $validated['teacher_id'],
            $validated['subject'],
            $validated['message']
        );

        return back()->with('flash_success', 'Direct message sent to teacher.');
    }

    public function bookPtmSlot(Request $request, int $slotId)
    {
        [$user, $school, $children, $selectedChild] = $this->getParentContext($request);
        if (!$selectedChild) {
            return back()->with('flash_danger', 'No enrolled scholar found for your parent account.');
        }

        try {
            PtmAndMessagingService::bookSlot(
                $user,
                $selectedChild,
                $slotId,
                $request->input('notes')
            );
            return back()->with('flash_success', 'PTM time slot booked successfully!');
        } catch (RuntimeException $e) {
            return back()->with('flash_danger', $e->getMessage());
        }
    }

    public function cancelPtmSlot(Request $request, int $slotId)
    {
        PtmAndMessagingService::cancelParentBooking(Auth::user(), $slotId);
        return back()->with('flash_success', 'PTM slot booking cancelled and reopened.');
    }

    protected function scopeToSchoolOrShared($query, ?int $schoolId)
    {
        return $query->when($schoolId, fn($q) => $q->where(fn($sq) => $sq->where('school_id', $schoolId)->orWhereNull('school_id')));
    }
}
