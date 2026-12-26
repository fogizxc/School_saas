<?php

namespace App\Http\Controllers\Student;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceExcuse;
use App\Models\Book;
use App\Models\BookRequest;
use App\Models\ClassFeeStructure;
use App\Models\FeeAuditLog;
use App\Models\HelpdeskTicket;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\ParentPrincipalInquiry;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalHonor;
use App\Models\Receipt;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\StudentTransferCertificate;
use App\Models\Subject;
use App\Models\SyllabusTracker;
use App\Models\TimeTable;
use App\Models\TimeTableRecord;
use App\Services\AcademicCollaborationService;
use App\Services\AttendanceDataService;
use App\Services\AutoPromotionService;
use App\Services\DocumentStorageService;
use App\Services\PrincipalCollaborationService;
use App\Services\ReportCardService;
use App\Services\StudentMarksheetDataService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StudentDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected $cachedStudentRecord = null;

    /**
     * Get the active student record with relationships.
     */
    protected function getStudentRecord()
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if ($this->cachedStudentRecord !== null && $this->cachedStudentRecord->user_id === $user->id) {
            return $this->cachedStudentRecord;
        }

        return $this->cachedStudentRecord = StudentRecord::where('user_id', $user->id)
            ->with(['my_class', 'section.teacher', 'dorm', 'user', 'transportAllocation.route'])
            ->first();
    }

    protected function resolveActiveSchoolId(): ?int
    {
        $user = Auth::user();
        return TenantContext::getSchoolId() ?: ($this->getStudentRecord()?->school_id ?: $user?->school_id);
    }

    /**
     * Helper to build real timetable schedule entries for the student's class.
     */
    protected function buildClassScheduleData(?StudentRecord $studentRecord): array
    {
        if (!$studentRecord || !$studentRecord->my_class_id) {
            return ['todayPeriods' => [], 'weeklyGrid' => [], 'timeColumns' => []];
        }

        $schoolId = $this->resolveActiveSchoolId();
        $ttr = $this->scopeToSchoolOrShared(
                TimeTableRecord::withoutGlobalScopes()->where('my_class_id', $studentRecord->my_class_id),
                $schoolId
            )
            ->whereNull('exam_id')
            ->latest()
            ->first()
            ?: $this->scopeToSchoolOrShared(
                TimeTableRecord::withoutGlobalScopes()->where('my_class_id', $studentRecord->my_class_id),
                $schoolId
            )
                ->latest()
                ->first();

        if (!$ttr) {
            return ['todayPeriods' => [], 'weeklyGrid' => [], 'timeColumns' => []];
        }

        $slots = TimeTable::withoutGlobalScopes()
            ->where('ttr_id', $ttr->id)
            ->with(['time_slot', 'subject.teacher'])
            ->get();

        if ($slots->isEmpty()) {
            return ['todayPeriods' => [], 'weeklyGrid' => [], 'timeColumns' => []];
        }

        $timeColumns = $slots->map(function ($s) {
            $ts = $s->time_slot;
            return $ts ? ($ts->full ?: trim(($ts->time_from ?? '') . ' - ' . ($ts->time_to ?? ''))) : ($s->timestamp_from ? date('g:i A', (int) $s->timestamp_from) : 'Session');
        })->unique()->values()->all();

        $weeklyGrid = [];
        foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $dayName) {
            $daySlots = $slots->filter(fn($s) => strcasecmp((string) $s->day, $dayName) === 0);
            if ($daySlots->isNotEmpty()) {
                $weeklyGrid[$dayName] = $daySlots->values()->map(function ($s, $idx) {
                    $ts = $s->time_slot;
                    $timeStr = $ts ? ($ts->full ?: trim(($ts->time_from ?? '') . ' - ' . ($ts->time_to ?? ''))) : 'Scheduled';
                    return [
                        'period'  => 'Period ' . ($idx + 1),
                        'time'    => $timeStr,
                        'subject' => $s->subject->name ?? 'Subject Period',
                        'teacher' => $s->subject?->teacher?->name ?? 'Faculty',
                        'room'    => 'Assigned Classroom',
                        'status'  => 'Scheduled',
                        'badge'   => $idx === 0 ? 'ongoing' : 'upcoming',
                    ];
                })->all();
            }
        }

        $todayName = date('l');
        $todayPeriods = $weeklyGrid[$todayName] ?? (reset($weeklyGrid) ?: []);

        return compact('todayPeriods', 'weeklyGrid', 'timeColumns');
    }

    /**
     * Helper to get structured assignments scoped strictly to the student's school & class.
     */
    protected function getAssignments()
    {
        $user = Auth::user();
        $studentRecord = $this->getStudentRecord();
        $schoolId = $this->resolveActiveSchoolId();
        $list = [];

        $assignmentsQuery = $this->scopeToSchoolOrShared(
                Assignment::withoutGlobalScopes()->with('teacher:id,name'),
                $schoolId
            )
            ->when($studentRecord?->my_class_id, function ($q) use ($studentRecord) {
                $q->where(function ($subQ) use ($studentRecord) {
                    $subQ->where('my_class_id', $studentRecord->my_class_id)
                        ->orWhereNull('my_class_id');
                });
            })
            ->where('status', '!=', 'archived')
            ->orderBy('id', 'desc');

        $dbAssignments = $assignmentsQuery->get();
        $mySubmissions = AssignmentSubmission::withoutGlobalScopes()
            ->where('student_id', $user?->id ?: 0)
            ->get()
            ->keyBy('assignment_id');

        foreach ($dbAssignments as $da) {
            $sub = $mySubmissions->get($da->id);
            $isDone = $sub !== null;

            $submissionData = null;
            if ($sub) {
                $submissionData = [
                    'id'               => $sub->id,
                    'submitted_at'     => $sub->submitted_at ? Carbon::parse($sub->submitted_at)->format('M d, Y \a\t g:i A') : ($sub->created_at ? $sub->created_at->format('M d, Y \a\t g:i A') : 'Recently'),
                    'notes'            => $sub->notes ?: 'Direct submission by student',
                    'grade'            => $sub->status === 'graded' ? ($sub->grade ?: ($sub->score !== null ? ($sub->score . '/100') : 'Graded')) : null,
                    'teacher_feedback' => $sub->feedback,
                    'file_name'        => $sub->file_path ?: null,
                    'status'           => $sub->status === 'graded' ? 'Graded' : 'Submitted • Awaiting Teacher Grading',
                ];
            }

            $list[$da->id] = [
                'id'         => $da->id,
                'title'      => $da->title,
                'subject'    => $da->subject_name ?: 'General',
                'teacher'    => $da->teacher->name ?? 'Faculty',
                'due'        => $da->due_date ? Carbon::parse($da->due_date)->format('M d, Y') : 'Open Deadline',
                'priority'   => $da->category === 'Lab Report' ? 'High Priority' : ($da->category ?: 'Assignment'),
                'done'       => $isDone,
                'desc'       => $da->instructions ?: 'Complete all tasks and submit before deadline.',
                'rubric'     => 'Points: ' . ($da->points ?: 100),
                'submission' => $submissionData,
            ];
        }

        return $list;
    }

    /**
     * Display the Student Portal Dashboard using real institutional DB data.
     */
    public function index()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $schoolId = $this->resolveActiveSchoolId();

        $subjects = collect();
        $recentMarks = collect();
        $timetableRecords = collect();
        $classTeacher = $studentRecord?->section?->teacher?->name ?: 'Unassigned';

        if ($studentRecord) {
            $subjects = $this->scopeToSchoolOrShared(
                    Subject::withoutGlobalScopes()->where('my_class_id', $studentRecord->my_class_id),
                    $schoolId
                )
                ->with('teacher')
                ->get();

            $recentMarks = Mark::withoutGlobalScopes()
                ->whereIn('student_id', array_filter([$user?->id, $studentRecord->id]))
                ->with(['subject', 'exam'])
                ->latest()
                ->take(5)
                ->get();

            $timetableRecords = TimeTableRecord::withoutGlobalScopes()
                ->where('my_class_id', $studentRecord->my_class_id)
                ->with('exam')
                ->get();
        }

        $notices = $this->scopeToSchoolOrShared(Notice::withoutGlobalScopes(), $schoolId)
            ->where('is_active', true)
            ->whereIn('audience', ['all', 'students'])
            ->latest()
            ->take(4)
            ->get();

        $transcript = StudentMarksheetDataService::buildTranscriptData($user, $studentRecord, $school);
        $progressSubjects = array_slice($transcript['progressSubjects'], 0, 6);

        $sched = $this->buildClassScheduleData($studentRecord);
        $todaySchedule = $sched['todayPeriods'];

        $assignments = array_values($this->getAssignments());

        $disciplinaryRecords = StudentDisciplinaryRecord::where('student_id', $studentRecord ? $studentRecord->id : 0)
            ->latest()
            ->get();

        $studentHonor = $this->scopeForStudentOrUser(PrincipalHonor::query(), $studentRecord?->id, $user?->id)
            ->latest()
            ->first();

        $issuedCertificate = $this->scopeForStudentOrUser(StudentTransferCertificate::query(), $studentRecord?->id, $user?->id)
            ->latest()
            ->first();

        return view('pages.student.dashboard', compact(
            'user',
            'school',
            'studentRecord',
            'subjects',
            'recentMarks',
            'timetableRecords',
            'notices',
            'classTeacher',
            'progressSubjects',
            'todaySchedule',
            'assignments',
            'disciplinaryRecords',
            'studentHonor',
            'issuedCertificate'
        ));
    }

    /**
     * Official Reports & Records Tab for Student Portal
     */
    public function reports()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $studentId = $studentRecord ? $studentRecord->id : 0;

        PrincipalCollaborationService::ensureBaselinePrincipalData();

        $principalDirectives = Qs::getPrincipalActiveDirectives('students');

        $studentHonors = $this->scopeForStudentOrUser(PrincipalHonor::query(), $studentId, $user->id)
            ->latest()
            ->get();

        $studentDisciplinaryRecords = $this->scopeForStudentOrUser(StudentDisciplinaryRecord::query(), $studentId, $user->id)
            ->latest()
            ->get();

        $studentCertificates = $this->scopeForStudentOrUser(StudentTransferCertificate::query(), $studentId, $user->id)
            ->latest()
            ->get();

        return view('pages.student.reports', compact(
            'user',
            'school',
            'studentRecord',
            'principalDirectives',
            'studentHonors',
            'studentCertificates',
            'studentDisciplinaryRecords'
        ));
    }

    /**
     * My Classes & Curriculum view (live Subjects + SyllabusTracker progress)
     */
    public function classes()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $schoolId = $this->resolveActiveSchoolId();

        $subjects = collect();
        $weeklyPeriodsCount = 0;
        $syllabusTrackers = collect();

        if ($studentRecord && $studentRecord->my_class_id) {
            $subjects = $this->scopeToSchoolOrShared(
                    Subject::withoutGlobalScopes()->where('my_class_id', $studentRecord->my_class_id),
                    $schoolId
                )
                ->with('teacher')
                ->get();

            $syllabusTrackers = $this->scopeToSchoolOrShared(
                    SyllabusTracker::withoutGlobalScopes()->where('my_class_id', $studentRecord->my_class_id),
                    $schoolId
                )
                ->get()
                ->keyBy('subject_id');

            $sched = $this->buildClassScheduleData($studentRecord);
            $weeklyPeriodsCount = collect($sched['weeklyGrid'])->flatten(1)->count();
        }

        $transcript = StudentMarksheetDataService::buildTranscriptData($user, $studentRecord, $school);
        $overallAverageGrade = $transcript['annual_summary']['overall_grade'] ?? 'Pending';
        $overallSyllabusPct = $syllabusTrackers->isNotEmpty()
            ? (int) round((float) $syllabusTrackers->avg('completion_percent'))
            : 0;

        return view('pages.student.classes', compact(
            'user',
            'school',
            'studentRecord',
            'subjects',
            'syllabusTrackers',
            'weeklyPeriodsCount',
            'overallAverageGrade',
            'overallSyllabusPct'
        ));
    }

    /**
     * Assignments & Homework view
     */
    public function assignments()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $assignments = array_values($this->getAssignments());

        return view('pages.student.assignments', compact('user', 'school', 'studentRecord', 'assignments'));
    }

    /**
     * Submit assignment with notes and optional real file attachment
     */
    public function submitAssignment(Request $request, $id)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
            'file'  => 'nullable|file|mimes:pdf,docx,doc,jpg,jpeg,png,zip|max:10240',
        ]);

        $user = Auth::user();
        $studentRecord = $this->getStudentRecord();
        $schoolId = $this->resolveActiveSchoolId();

        if (!$user || !$schoolId) {
            return back()->with('flash_danger', 'Unable to verify student school context for assignment submission.');
        }

        $assignment = Assignment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->find($id);

        if (!$assignment) {
            abort(404, 'Assignment not found in your institution.');
        }

        if ($studentRecord && $assignment->my_class_id && (int) $assignment->my_class_id !== (int) $studentRecord->my_class_id) {
            abort(403, 'Unauthorized: assignment belongs to another class.');
        }

        $fileName = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension());
            $fileName = 'submission_' . $user->id . '_' . $assignment->id . '_' . time() . '_' . Str::random(8) . '.' . $ext;
            Storage::disk('local')->putFileAs('private/student_submissions/' . $schoolId, $file, $fileName);
        }

        AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $id,
                'student_id'    => $user->id,
            ],
            [
                'school_id'    => $schoolId,
                'notes'        => $request->input('notes') ?: 'Direct submission by student',
                'file_path'    => $fileName,
                'submitted_at' => now(),
                'status'       => 'submitted',
            ]
        );

        return back()->with('flash_success', 'Assignment #' . $id . ' submitted successfully! Your submission timestamp and work have been logged.');
    }

    /**
     * Download own uploaded assignment submission attachment.
     */
    public function downloadAssignmentSubmission($id)
    {
        $user = Auth::user();
        $sub = AssignmentSubmission::withoutGlobalScopes()
            ->where('student_id', $user?->id ?: 0)
            ->findOrFail($id);

        if (empty($sub->file_path)) {
            return back()->with('flash_danger', 'Submitted attachment file was not found on disk.');
        }

        $schoolPrefix = 'private/student_submissions/' . ($sub->school_id ?: $user?->school_id ?: 0) . '/' . basename($sub->file_path);
        if (Storage::disk('local')->exists($sub->file_path)) {
            return Storage::disk('local')->download($sub->file_path, basename($sub->file_path));
        }
        if (Storage::disk('local')->exists($schoolPrefix)) {
            return Storage::disk('local')->download($schoolPrefix, basename($sub->file_path));
        }

        if (Storage::exists('public/student_submissions/' . $sub->file_path)) {
            return Storage::download('public/student_submissions/' . $sub->file_path, basename($sub->file_path));
        }

        return back()->with('flash_danger', 'Submitted attachment file was not found on disk.');
    }

    /**
     * Grades & Academic Standing view (real DB Mark & ExamRecord data)
     */
    public function grades()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $transcript = StudentMarksheetDataService::buildTranscriptData($user, $studentRecord, $school);

        $studentHonor = $this->scopeForStudentOrUser(PrincipalHonor::query(), $studentRecord?->id, $user?->id)
            ->latest()
            ->first();

        return view('pages.student.grades', array_merge(compact('user', 'school', 'studentRecord', 'studentHonor'), $transcript));
    }

    /**
     * Dedicated Printable Marksheet View for Student Portal
     */
    public function marksheetPrint(Request $request)
    {
        $compiled = $this->compileReleasedMarksheet($request, 'Printable marksheet is unavailable');
        if (!is_array($compiled)) {
            return $compiled;
        }

        return view('pages.common.official_marksheet_document', $compiled['data']);
    }

    /**
     * Dedicated Binary PDF Download for Student Marksheet
     */
    public function marksheetPdf(Request $request)
    {
        $compiled = $this->compileReleasedMarksheet($request, 'PDF download is unavailable');
        if (!is_array($compiled)) {
            return $compiled;
        }

        $d = $compiled['data'];
        $cleanName = preg_replace('/[^A-Za-z0-9_]/', '_', $d['studentName']);
        $cleanTerm = preg_replace('/[^A-Za-z0-9_]/', '_', $d['termTitle']);
        $downloadName = "Official_Marksheet_{$cleanName}_{$cleanTerm}.pdf";

        $schoolId = (int) ($this->resolveActiveSchoolId() ?: 0);
        $studentId = (int) ($compiled['user']?->id ?: 0);
        $storagePath = DocumentStorageService::marksheetPath($schoolId, $studentId, (string) $d['termTitle']);

        return DocumentStorageService::serveOrGenerate($storagePath, $downloadName, function () use ($d) {
            return DocumentStorageService::makePdf('pages.common.official_marksheet_document', $d)->output();
        });
    }

    protected function compileReleasedMarksheet(Request $request, string $unavailablePhrase)
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $term = (string) $request->query('term', 'annual');

        $d = StudentMarksheetDataService::compileDocumentData($user, $studentRecord, $school, $term);
        if (!$d['isResultReleased']) {
            return redirect()->route('student.grades')
                ->with('flash_warning', "Term Examination Results Locked: {$unavailablePhrase} pending Principal clearance.");
        }
        $d['pdfDownloadUrl'] = route('student.grades.pdf', ['term' => $term]);

        return ['user' => $user, 'data' => $d];
    }

    /**
     * Attendance & Presence view
     */
    public function attendance()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $attendanceData = AttendanceDataService::getStudentAttendanceData(
            $user->name ?? 'Student',
            $user?->id,
            $studentRecord?->id,
            $school?->id ?: ($studentRecord?->school_id ?: $user?->school_id)
        );
        $attendanceStats = $attendanceData['attendanceStats'];
        $dailyLogs = $attendanceData['dailyLogs'];
        $absentDetails = $attendanceData['absentDetails'];
        $excusedDetails = $attendanceData['excusedDetails'];

        AcademicCollaborationService::ensureBaselineExcuses();
        $leaveRequests = [];
        try {
            $dbExcuses = AttendanceExcuse::where('student_id', $user ? $user->id : 1)->orderBy('id', 'desc')->get();
            foreach ($dbExcuses as $de) {
                $statusLabel = $de->status === 'approved' ? 'Approved by Class Teacher' : ($de->status === 'rejected' ? 'Declined by Class Teacher' : 'Pending Teacher Review');
                $badge = $de->status === 'approved' ? 'success' : ($de->status === 'rejected' ? 'danger' : 'warning');
                $leaveRequests[] = [
                    'id' => (string) $de->id,
                    'category' => $de->reason ?: 'Medical / Dental',
                    'dates' => $de->excuse_date ? Carbon::parse($de->excuse_date)->format('M d, Y') : 'Today',
                    'reason' => $de->remarks ?: $de->reason,
                    'status' => $statusLabel,
                    'submitted_at' => $de->created_at ? $de->created_at->format('M d, Y') : 'Recently',
                    'badge' => $badge,
                ];
            }
        } catch (Exception $e) {
            // Leave empty if query fails
        }

        return view('pages.student.attendance', compact('user', 'school', 'studentRecord', 'attendanceStats', 'dailyLogs', 'absentDetails', 'excusedDetails', 'leaveRequests'));
    }

    /**
     * Submit leave request
     */
    public function submitLeaveRequest(Request $request)
    {
        $request->validate([
            'category' => 'required|string|max:120',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
        ]);

        $start = Carbon::parse($request->start_date)->startOfDay();
        $end = Carbon::parse($request->end_date)->startOfDay();
        if ($start->diffInDays($end) > 30) {
            return back()->with('flash_danger', 'Leave applications cannot span more than 31 consecutive days at once.');
        }

        $dateStr = $start->format('M d, Y');
        if ($start->ne($end)) {
            $dateStr .= ' to ' . $end->format('M d, Y');
        }

        $schoolId = $this->resolveActiveSchoolId();
        $userId = Auth::id();
        if (!$userId || !$schoolId) {
            return back()->with('flash_danger', 'Unable to verify school context for leave submission.');
        }

        $firstExcuse = null;
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $excuse = AttendanceExcuse::create([
                'school_id'    => $schoolId,
                'student_id'   => $userId,
                'submitted_by' => $userId,
                'excuse_date'  => $cursor->toDateString(),
                'reason'       => $request->category,
                'remarks'      => $request->reason . ' (Duration: ' . $dateStr . ')',
                'status'       => 'pending',
            ]);
            if (!$firstExcuse) {
                $firstExcuse = $excuse;
            }
            $cursor->addDay();
        }

        return back()->with('flash_success', 'Leave application #' . ($firstExcuse?->id ?? '') . ' submitted! Your class teacher and attendance officer have been notified.');
    }

    /**
     * Schedule & Timetable view (live DB timetable)
     */
    public function schedule()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $schoolId = $this->resolveActiveSchoolId();

        $timetableRecords = collect();
        if ($studentRecord && $studentRecord->my_class_id) {
            $timetableRecords = $this->scopeToSchoolOrShared(
                    TimeTableRecord::withoutGlobalScopes()->where('my_class_id', $studentRecord->my_class_id),
                    $schoolId
                )
                ->with('exam')
                ->get();
        }

        $sched = $this->buildClassScheduleData($studentRecord);
        $todayPeriods = $sched['todayPeriods'];
        $weeklyGrid = $sched['weeklyGrid'];
        $timeColumns = $sched['timeColumns'];

        return view('pages.student.schedule', compact(
            'user',
            'school',
            'studentRecord',
            'timetableRecords',
            'todayPeriods',
            'weeklyGrid',
            'timeColumns'
        ));
    }

    /**
     * Fees & Payments view
     */
    public function fees()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $year = Qs::getCurrentSession();

        $payments = collect();
        $totalPaid = 0;
        $totalRequired = 0;

        if ($studentRecord) {
            $payments = PaymentRecord::where('student_id', $user->id)
                ->where('year', $year)
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'cancelled');
                })
                ->with(['payment', 'receipt'])
                ->latest()
                ->get();

            $totalPaid = $payments->sum('amt_paid');
            $totalRequired = $payments->sum(function($p) { return $p->payment ? (float)$p->payment->amount : 0; });
            if ($totalRequired == 0) {
                $allClassFees = Payment::where('my_class_id', $studentRecord->my_class_id)->where('year', $year)->whereNull('source_type')->get();
                if ($allClassFees->isEmpty()) {
                    $allClassFees = Payment::where('year', $year)->whereNull('source_type')->get();
                }
                $totalRequired = $allClassFees->sum('amount');
            }
        }

        $balance = max(0, $totalRequired - $totalPaid);

        // Real database receipts for student
        $allReceipts = Receipt::where('year', $year)
            ->where(function ($q) use ($payments) {
                if ($payments->isNotEmpty()) {
                    $q->whereIn('pr_id', $payments->pluck('id'));
                } else {
                    $q->where('id', 0);
                }
            })
            ->latest()
            ->get();

        $submittedSlips = $allReceipts->where('status', 'pending_verification');
        $clearedReceipts = $allReceipts->whereIn('status', ['verified', 'issued']);

        // Check for live published Fee Structure configured by School Owner
        $publishedStructure = null;
        if ($studentRecord && $studentRecord->my_class_id) {
            $publishedStructure = ClassFeeStructure::where('my_class_id', $studentRecord->my_class_id)
                ->where('status', 'published')
                ->with(['items.component', 'instalments'])
                ->latest('published_at')
                ->first();
        }

        if ($publishedStructure && $publishedStructure->instalments->isNotEmpty()) {
            $totalRequired = (float) $publishedStructure->total_annual_fee;
            $balance = max(0, $totalRequired - $totalPaid);
            $cumulativePaid = $totalPaid;

            $wholeYearSchedule = $publishedStructure->instalments->sortBy('instalment_number')->values()->map(function ($inst, $idx) use (&$cumulativePaid, $publishedStructure) {
                $instTotal = (float) $inst->total_amount;
                $instPaid = min($instTotal, max(0, $cumulativePaid));
                $instBal = max(0, $instTotal - $instPaid);
                $cumulativePaid -= $instPaid;

                $isPastOrCurrent = ($idx <= 1 || $instBal > 0 || $instPaid > 0);
                $isCurrent = ($instBal > 0 && $idx <= 1);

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
        } else {
            // Derive schedule strictly from real PaymentRecord rows when no published fee structure exists
            $wholeYearSchedule = $payments->values()->map(function ($pr, $idx) {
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
        }

        // Pull live published exam schedule if any TimeTableRecord for exams exists
        $liveExamSchedule = [];
        if ($studentRecord && $studentRecord->my_class_id) {
            $examTt = TimeTable::withoutGlobalScopes()
                ->whereHas('tt_record', fn($q) => $q->where('my_class_id', $studentRecord->my_class_id)->whereNotNull('exam_id'))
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

        // Financial Clearance Gate for Examination Admit Card
        $isExamCleared = ($balance <= 0) || ($payments->isNotEmpty() && $payments->contains(function ($p) { return (bool) $p->exam_cleared || (bool) $p->paid; }));
        $examHallTicket = [
            'is_cleared'       => $isExamCleared,
            'status'           => $isExamCleared ? 'Cleared & Authorized' : 'Withheld — Pending Accounts Clearance',
            'badge'            => $isExamCleared ? 'success' : 'warning',
            'balance_due'      => $balance,
            'admit_card_no'    => 'ADM-' . ($studentRecord?->adm_no ?? ('LUM-' . ($user?->id ?: 0))) . '-' . date('Y'),
            'exam_term'        => ($publishedStructure?->year ?? $year) . ' Assessment',
            'verified_by'      => $isExamCleared ? 'Accounts & Bursar Desk' : 'Pending',
            'candidate_name'   => $user->name ?? 'Student',
            'candidate_photo'  => $user->photo ?: Qs::getDefaultUserImage(),
            'adm_no'           => $studentRecord?->adm_no ?? ('STU-' . ($user?->id ?: 0)),
            'class_name'       => ($studentRecord?->my_class?->name ?? 'Assigned Class') . ($studentRecord?->section ? ' - ' . $studentRecord->section->name : ''),
            'exam_center'      => ($school?->name ?: 'Main Campus') . ' Examination Hall',
            'seat_no'          => 'Assigned by Invigilator',
            'academic_session' => $year ?: (date('Y') . '-' . (date('Y') + 1)),
            'exam_schedule'    => $liveExamSchedule,
        ];

        $payPr = $payments->first();
        $payPrId = $payPr ? $payPr->id : null;

        return view('pages.student.fees', compact('user', 'school', 'studentRecord', 'payments', 'totalPaid', 'totalRequired', 'balance', 'submittedSlips', 'clearedReceipts', 'examHallTicket', 'payPrId', 'wholeYearSchedule'));
    }

    /**
     * Submit offline payment slip — Directly connects to Accountant Verification Queue
     */
    public function submitOfflinePayment(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'bank_name' => 'nullable|string',
            'reference_no' => 'nullable|string',
            'slip' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $user = Auth::user();
        $studentRecord = $this->getStudentRecord();
        $year = Qs::getCurrentSession();
        $altYear = str_contains($year, '/') ? str_replace('/', '-', $year) : str_replace('-', '/', $year);
        $years = array_unique([$year, $altYear]);

        // Find or create student payment record for this session
        $prId = $request->input('payment_record_id') ?: $request->input('pr_id');
        if ($prId) {
            $pr = PaymentRecord::withoutGlobalScopes()->find($prId);
            if ($pr) {
                if ($pr->school_id && $user->school_id && $pr->school_id != $user->school_id && !Qs::userIsSuperAdmin()) {
                    abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
                }
                if ($pr->student_id != $user->id) {
                    abort(403, 'SECURITY VIOLATION: Unauthorized access to another student payment record.');
                }
            }
        } else {
            $pr = PaymentRecord::where('student_id', $user->id)->whereIn('year', $years)->where('balance', '>', 0)->latest('id')->first()
                ?: PaymentRecord::where('student_id', $user->id)->whereIn('year', $years)->latest('id')->first()
                ?: PaymentRecord::where('student_id', $user->id)->latest('id')->first();
        }

        if (!$pr) {
            $payment = Payment::where('my_class_id', $studentRecord ? $studentRecord->my_class_id : null)->whereIn('year', $years)->first()
                ?: Payment::where('my_class_id', $studentRecord ? $studentRecord->my_class_id : null)->latest('id')->first();

            if (!$payment) {
                return back()->with('flash_danger', 'No fee invoice is currently assigned to your class for this session. Please contact the school bursar before uploading an offline payment slip.');
            }

            $pr = PaymentRecord::firstOrCreate(
                ['student_id' => $user->id, 'payment_id' => $payment->id, 'year' => $payment->year],
                [
                    'school_id' => $payment->school_id ?: $user->school_id,
                    'amt_paid' => 0,
                    'balance' => $payment->amount,
                    'paid' => false,
                    'concession_amount' => 0,
                    'status' => 'pending',
                    'ref_no' => 'PR-' . strtoupper(Str::random(10)),
                ]
            );
        }

        $evidencePath = null;
        if ($request->hasFile('slip')) {
            $file = $request->file('slip');
            $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
            $filename = 'evidence_st_' . time() . '_' . uniqid() . '.' . $ext;
            $evidencePath = Storage::disk('local')->putFileAs('private/evidence', $file, $filename);
        }

        $normalizedRef = strtoupper(trim((string) $request->reference_no));
        $txRef = !empty($normalizedRef) ? $normalizedRef : ('DEP-' . strtoupper(substr(md5(uniqid()), 0, 8)));
        $bankName = $request->input('bank_name', 'Bank Counterfoil / Campus Cashier');

        try {
            $activeSchoolId = $pr ? $pr->school_id : (TenantContext::getSchoolId() ?: ($user->school_id ?? 1));
            $receipt = DB::transaction(function () use ($request, $pr, $normalizedRef, $txRef, $bankName, $year, $user, $evidencePath, $activeSchoolId) {
                if (!empty($normalizedRef)) {
                    $existingRef = Receipt::where('school_id', $activeSchoolId)
                        ->whereRaw('UPPER(TRIM(transaction_reference)) = ?', [$normalizedRef])
                        ->whereIn('status', ['pending_verification', 'verified', 'issued'])
                        ->lockForUpdate()
                        ->exists();
                    if ($existingRef) {
                        return null;
                    }
                }

                $rec = Receipt::create([
                    'pr_id' => $pr ? $pr->id : null,
                    'year' => $year,
                    'amt_paid' => (float) $request->amount,
                    'balance' => $pr ? max(0, (float)$pr->balance - (float)$request->amount) : 0,
                    'status' => 'pending_verification',
                    'payment_method' => 'bank_transfer',
                    'transaction_reference' => $txRef,
                    'evidence_file' => $evidencePath,
                    'notes' => 'Submitted by student ' . $user->name . ' via ' . $bankName,
                    'school_id' => $activeSchoolId,
                ]);

                FeeAuditLog::create([
                    'school_id' => $activeSchoolId,
                    'user_id' => $user->id,
                    'payment_record_id' => $pr ? $pr->id : null,
                    'receipt_id' => $rec->id,
                    'action' => 'offline_submitted',
                    'amount' => (float) $request->amount,
                    'reference' => $txRef,
                    'details' => 'Offline deposit slip of ₹' . number_format($request->amount, 2) . ' uploaded by student ' . $user->name . '. Ref: ' . $txRef . ' (' . $bankName . ')',
                    'ip_address' => $request->ip(),
                ]);

                return $rec;
            });
        } catch (QueryException $e) {
            Log::warning("Database unique constraint caught duplicate payment reference in student submission: {$normalizedRef}");
            $receipt = null;
        }

        if (!$receipt) {
            return back()->with('flash_danger', "DUPLICATE TRANSACTION REFERENCE: Slip reference '{$normalizedRef}' has already been registered in the system. Duplicate or replay slips cannot be processed.");
        }

        return back()->with('flash_success', 'Offline payment slip submitted successfully! Transaction reference ' . $txRef . ' has been routed to the Accountant Desk for verification.');
    }

    /**
     * School Activities & Events view (reads real Notice events + School Club enrollments)
     */
    public function activities()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $schoolId = $this->resolveActiveSchoolId();

        $activities = $this->scopeToSchoolOrShared(Notice::withoutGlobalScopes(), $schoolId)
            ->where('is_active', true)
            ->whereIn('audience', ['all', 'students'])
            ->latest()
            ->take(8)
            ->get()
            ->map(fn($n) => [
                'title'    => $n->title,
                'date'     => $n->event_date ? Carbon::parse($n->event_date)->format('M d, Y') : ($n->created_at?->format('M d, Y') ?: 'Upcoming'),
                'category' => ucfirst($n->type ?: 'Campus Event'),
                'desc'     => $n->message,
            ])
            ->all();

        $enrolledClubs = session('student_enrolled_clubs', []);

        return view('pages.student.activities', compact('user', 'school', 'studentRecord', 'activities', 'enrolledClubs'));
    }

    /**
     * Toggle club enrollment
     */
    public function toggleClub(Request $request, $id)
    {
        $enrolledClubs = session('student_enrolled_clubs', []);

        if (in_array($id, $enrolledClubs)) {
            $enrolledClubs = array_diff($enrolledClubs, [$id]);
            $msg = 'You have deregistered from the ' . $id . ' club.';
        } else {
            $enrolledClubs[] = $id;
            $msg = 'Congratulations! You are now officially enrolled in the ' . $id . ' club.';
        }

        session(['student_enrolled_clubs' => array_values($enrolledClubs)]);

        return back()->with('flash_success', $msg);
    }

    /**
     * Library & Books Catalog view (strictly tenant-scoped real DB records)
     */
    public function library()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $schoolId = $this->resolveActiveSchoolId();

        $allBooks = $this->scopeToSchoolOrShared(Book::withoutGlobalScopes(), $schoolId)
            ->orderBy('name')
            ->get();

        $catalog = $allBooks->map(function ($b) {
            return [
                'id'        => $b->id,
                'title'     => $b->name,
                'author'    => $b->author,
                'category'  => $b->book_type ?: 'General Reference',
                'available' => max(0, (int) $b->total_copies - (int) $b->issued_copies),
                'isbn'      => $b->isbn ?: ($b->accession_no ?: ('ACC-' . str_pad($b->id, 5, '0', STR_PAD_LEFT))),
            ];
        })->toArray();

        $requests = $this->scopeToSchoolOrShared(
                BookRequest::withoutGlobalScopes()->where('user_id', $user?->id ?: 0),
                $schoolId
            )
            ->where('returned', false)
            ->with('book')
            ->orderBy('id', 'desc')
            ->get();

        $borrowedBooks = [];
        $reserved = [];
        $totalOverdueFine = 0.0;

        foreach ($requests as $br) {
            $fine = (float) ($br->fine_amount ?? 0);
            if ($br->status === 'issued') {
                if ($br->end_date && Carbon::parse($br->end_date)->isPast()) {
                    $overdueDays = max(0, Carbon::parse($br->end_date)->startOfDay()->diffInDays(now()->startOfDay()));
                    $fine = max($fine, $overdueDays * 10);
                }
                if (!$br->fine_paid) {
                    $totalOverdueFine += $fine;
                }
                $borrowedBooks[] = [
                    'id'          => $br->id,
                    'title'       => $br->book->name ?? 'Library Book',
                    'author'      => $br->book->author ?? 'Unknown Author',
                    'issued'      => $br->start_date ? Carbon::parse($br->start_date)->format('M d, Y') : 'N/A',
                    'due'         => $br->end_date ? Carbon::parse($br->end_date)->format('M d, Y') : 'N/A',
                    'status'      => ($br->end_date && Carbon::parse($br->end_date)->isPast()) ? 'Overdue' : 'Borrowed',
                    'fine_amount' => $fine,
                    'renewals'    => 0,
                ];
            } else {
                $reserved[] = [
                    'id'          => $br->id,
                    'title'       => $br->book->name ?? 'Library Book',
                    'author'      => $br->book->author ?? 'Unknown Author',
                    'category'    => 'Reserved',
                    'reserved_at' => $br->created_at ? $br->created_at->format('M d, Y') : 'Recently',
                    'pickup_desk' => $br->book?->location ?: 'Main Library Counter',
                    'hold_expiry' => $br->end_date ? Carbon::parse($br->end_date)->format('M d, Y') : date('M d, Y', strtotime('+3 days')),
                ];
            }
        }

        $totalCatalogCount = $allBooks->count();

        return view('pages.student.library', compact('user', 'school', 'studentRecord', 'borrowedBooks', 'catalog', 'reserved', 'totalOverdueFine', 'totalCatalogCount'));
    }

    /**
     * Renew borrowed book loan
     */
    public function renewBook(Request $request, $id)
    {
        $user = Auth::user();
        $br = BookRequest::withoutGlobalScopes()
            ->where('user_id', $user?->id ?: 0)
            ->where(function ($q) use ($id) {
                $q->where('id', $id)->orWhere('book_id', $id);
            })->first();

        if (!$br) {
            return back()->with('flash_danger', 'Library loan record not found.');
        }

        $curEnd = $br->end_date ? Carbon::parse($br->end_date) : now();
        $br->update(['end_date' => $curEnd->addDays(7)]);

        return back()->with('flash_success', 'Book loan extended by +7 days! Your new return due date has been updated in the library database.');
    }

    /**
     * Reserve book from catalog
     */
    public function reserveBook(Request $request, $id)
    {
        $user = Auth::user();
        $schoolId = $this->resolveActiveSchoolId();
        $book = $this->scopeToSchoolOrShared(Book::withoutGlobalScopes(), $schoolId)->find($id);

        if (!$book) {
            return back()->with('flash_danger', 'Library book record not found.');
        }

        if ($book->total_copies <= $book->issued_copies) {
            return back()->with('flash_danger', 'All copies of "' . $book->name . '" are currently checked out or reserved.');
        }

        $book->increment('issued_copies');

        BookRequest::create([
            'book_id'    => $book->id,
            'user_id'    => $user->id,
            'start_date' => now(),
            'end_date'   => now()->addDays(3),
            'status'     => 'pending',
            'returned'   => false,
            'school_id'  => $schoolId ?: $book->school_id,
        ]);

        return back()->with('flash_success', '"' . $book->name . '" successfully reserved! Please collect your copy from the library counter within 3 school days.');
    }

    /**
     * Pastoral & Support Helpdesk view
     */
    public function support()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $dbTickets = HelpdeskTicket::withoutGlobalScopes()
            ->where('user_id', $user?->id ?: 0)
            ->orderBy('id', 'desc')
            ->get();

        $tickets = [];
        foreach ($dbTickets as $t) {
            $tickets[] = [
                'id'           => $t->ticket_no,
                'category'     => $t->category,
                'subject'      => $t->subject,
                'submitted_at' => $t->created_at ? $t->created_at->format('M d, Y') : 'Recently',
                'status'       => $t->status === 'resolved' ? 'Answered by Administration' : 'Under Review by Pastoral Care Team',
                'reply'        => $t->reply ?: 'Awaiting response from pastoral support desk.',
                'badge'        => $t->status === 'resolved' ? 'success' : 'warning',
            ];
        }

        return view('pages.student.support', compact('user', 'school', 'studentRecord', 'tickets'));
    }

    /**
     * Submit support ticket
     */
    public function submitTicket(Request $request)
    {
        $request->validate([
            'subject'  => 'required|string|max:150',
            'category' => 'nullable|string',
            'message'  => 'required|string',
        ]);

        $user = Auth::user();
        $schoolId = $this->resolveActiveSchoolId();
        $newId = 'TKT-' . date('Y') . '-' . rand(1000, 9999);

        HelpdeskTicket::create([
            'school_id' => $schoolId,
            'user_id'   => $user->id,
            'user_type' => 'student',
            'ticket_no' => $newId,
            'category'  => $request->input('category', 'General Support'),
            'subject'   => $request->subject,
            'message'   => $request->message,
            'priority'  => 'normal',
            'status'    => 'open',
        ]);

        ParentPrincipalInquiry::create([
            'school_id'      => $schoolId,
            'parent_id'      => $user->id,
            'parent_name'    => $user->name . ' (Student)',
            'student_id'     => $user->id,
            'student_name'   => $user->name,
            'subject'        => '[Student Support] ' . $request->subject,
            'message'        => $request->message,
            'status'         => 'pending',
            'internal_notes' => 'Ticket #' . $newId . ' submitted by student directly.',
        ]);

        return back()->with('flash_success', 'Support request ' . $newId . ' sent successfully! Our pastoral team will follow up promptly.');
    }

    /**
     * View scholar academic report card.
     */
    public function reportCard(Request $request)
    {
        $sr = $this->getStudentRecord();

        if (!$sr) {
            return redirect()->route('student.dashboard')->with('flash_danger', 'Scholar record not located.');
        }

        $scale = $request->input('scale', ReportCardService::SCALE_CBSE);
        $data = ReportCardService::buildReportCard($sr->id, null, $scale);

        return view('pages.student.report_card', $data);
    }

    /**
     * Download student's Terminal Report Card as A4 PDF.
     */
    public function reportCardPdf(Request $request)
    {
        $sr = $this->getStudentRecord();
        if (!$sr) {
            return redirect()->route('student.dashboard')->with('flash_danger', 'Student record not found.');
        }

        $scale = $request->input('scale', ReportCardService::SCALE_CBSE);
        $data = ReportCardService::buildReportCard($sr->id, null, $scale);
        $school = TenantContext::getSchool();
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $sr->adm_no ?: ('STU_' . $sr->id));

        return DocumentStorageService::downloadPdf(
            'pages.principal.bulk_report_cards_pdf',
            [
                'dossiers'    => [$data],
                'targetClass' => $sr->my_class,
                'scale'       => $scale,
                'school'      => $school,
            ],
            "Report_Card_{$code}.pdf"
        );
    }

    /**
     * Download Examination Admit Card as A4 PDF.
     */
    public function admitCardPdf()
    {
        $sr = $this->getStudentRecord();
        if (!$sr) {
            return redirect()->route('student.fees')->with('flash_danger', 'Student record not found.');
        }

        $school = TenantContext::getSchool();
        $payload = StudentMarksheetDataService::compileAdmitCardData($sr, $school);
        $filename = 'Admit_Card_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $payload['adm_no']) . '.pdf';

        return DocumentStorageService::downloadPdf('pages.common.admit_card_pdf', $payload, $filename);
    }

    /**
     * Build advancement certificate payload for the current student.
     */
    protected function buildStudentPromotionCertificate(StudentRecord $sr): ?array
    {
        try {
            return AutoPromotionService::getPromotionCertificate($sr->user_id);
        } catch (Throwable $e) {
            Log::info('Promotion certificate unavailable for student ' . $sr->user_id . ': ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Digital Annual Promotion Advancement Certificate
     */
    public function promotionCertificate()
    {
        $sr = $this->getStudentRecord();
        if (!$sr) {
            return redirect()->route('student.dashboard')->with('flash_danger', 'Scholar record not located.');
        }

        $certificate = $this->buildStudentPromotionCertificate($sr);
        if (!$certificate) {
            return redirect()->route('student.dashboard')->with('flash_warning', 'Your official annual advancement certificate has not been issued yet.');
        }
        return view('pages.principal.promotion_certificate', compact('certificate'));
    }

    /**
     * Download Annual Promotion Certificate as A4 PDF.
     */
    public function promotionCertificatePdf()
    {
        $sr = $this->getStudentRecord();
        if (!$sr) {
            return redirect()->route('student.dashboard')->with('flash_danger', 'Student record not found.');
        }

        $certificate = $this->buildStudentPromotionCertificate($sr);
        if (!$certificate) {
            return redirect()->route('student.dashboard')->with('flash_warning', 'Your official annual advancement certificate has not been issued yet.');
        }
        $school = TenantContext::getSchool();
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $certificate['code']);

        return DocumentStorageService::downloadPdf(
            'pages.principal.promotion_certificate_pdf',
            compact('certificate', 'school'),
            "Advancement_Certificate_{$code}.pdf"
        );
    }

    /**
     * "Welcome to Next Grade" Transition Kit
     */
    public function transitionKit()
    {
        $sr = $this->getStudentRecord();
        if (!$sr) {
            return redirect()->route('student.dashboard')->with('flash_danger', 'Scholar record not located.');
        }

        $myClass = $sr->my_class;
        $nextClass = $myClass ? ($myClass->next_class ?: $myClass) : null;
        $classId = $nextClass?->id ?: $myClass?->id;

        $subjects = $classId ? Subject::where('my_class_id', $classId)->with('teacher')->get() : collect();
        $books = $classId ? Book::where('my_class_id', $classId)->take(6)->get() : collect();

        if ($books->isEmpty() && $sr->school_id) {
            $books = Book::where('school_id', $sr->school_id)->take(6)->get();
        }

        return view('pages.student.transition_kit', compact('sr', 'myClass', 'nextClass', 'subjects', 'books'));
    }

    protected function scopeToSchoolOrShared($query, ?int $schoolId)
    {
        return $query->when($schoolId, fn($q) => $q->where(fn($sq) => $sq->where('school_id', $schoolId)->orWhereNull('school_id')));
    }

    protected function scopeForStudentOrUser($query, ?int $studentRecordId, ?int $userId)
    {
        return $query->where(function ($q) use ($studentRecordId, $userId) {
            $q->where('student_id', $studentRecordId ?: 0)
              ->orWhere('student_id', $userId ?: 0);
        });
    }
}
