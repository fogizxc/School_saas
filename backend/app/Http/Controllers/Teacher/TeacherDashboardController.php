<?php

namespace App\Http\Controllers\Teacher;

use App\Helpers\Mk;
use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceExcuse;
use App\Models\Exam;
use App\Models\HomeroomThought;
use App\Models\Mark;
use App\Models\ParentTeacherMessage;
use App\Models\PtmSlot;
use App\Models\StaffLeaveRequest;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\SyllabusTracker;
use App\Models\TeacherAttendance;
use App\Models\TeacherLessonPlan;
use App\Models\TermResultRelease;
use App\Models\TimeTable;
use App\Models\TimetableSubstitution;
use App\Models\Notice;
use App\Services\AcademicCollaborationService;
use App\Services\PrincipalCollaborationService;
use App\Services\PtmAndMessagingService;
use App\Services\TeacherWorkspaceService;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PDF;

class TeacherDashboardController extends Controller
{
    public function __construct(protected ?TeacherWorkspaceService $workspaceService = null)
    {
        $this->middleware(['auth', 'teacher']);
        $this->workspaceService = $this->workspaceService ?: app(TeacherWorkspaceService::class);
    }

    protected function workspace(): TeacherWorkspaceService
    {
        return $this->workspaceService ??= app(TeacherWorkspaceService::class);
    }

    /**
     * Get or initialize active teacher profile data
     */
    protected function getTeacherData()
    {
        return $this->workspace()->getTeacherContext(Auth::user());
    }

    protected function currentSchoolId(?User $user = null): ?int
    {
        $schoolId = TenantContext::getSchoolId() ?: ($user ?? Auth::user())?->school_id;
        return $schoolId ? (int) $schoolId : null;
    }

    /**
     * Teacher Dashboard matching the official Lumora design and layout in user screenshot.
     */
    public function index(Request $request)
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        $schoolId = $this->currentSchoolId($user);

        // 1. Live Pending & Classroom Metrics from DB (single aggregate query)
        $attStats = StudentDailyAttendance::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->whereDate('attendance_date', today())
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present, SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent, SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused")
            ->toBase()
            ->first();
        $attTotal = (int) ($attStats->total ?? 0);
        $attPresent = (int) ($attStats->present ?? 0);
        $attAbsent = (int) ($attStats->absent ?? 0);
        $attExcused = (int) ($attStats->excused ?? 0);
        $attRate = $attTotal > 0 ? (int) round(($attPresent / $attTotal) * 100) : 0;

        $attendanceToday = session('teacher_attendance_today', [
            'class'   => $activeClass,
            'rate'    => $attRate,
            'present' => $attPresent,
            'absent'  => $attAbsent,
            'excused' => $attExcused,
            'total'   => $attTotal,
            'date'    => date('l, F j, Y'),
        ]);

        $submittedCount = AssignmentSubmission::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('status', 'submitted')
            ->count();
        $pendingExcuses = AttendanceExcuse::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('status', 'pending')
            ->count();
        $plannedUnits = TeacherLessonPlan::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('teacher_id', $user?->id ?: 0)
            ->where('status', '!=', 'Completed')
            ->count();

        $todaySchedule = [];
        $teacherSubjects = Subject::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('teacher_id', $user?->id ?: 0)
            ->with('my_class')
            ->take(4)
            ->get();
        foreach ($teacherSubjects as $idx => $subj) {
            $todaySchedule[] = [
                'time'    => ['9:00 AM', '10:30 AM', '12:00 PM', '2:00 PM'][$idx % 4],
                'class'   => $subj->my_class?->name ?: $activeClass,
                'subject' => $subj->name,
                'status'  => 'Scheduled',
                'badge'   => 'upcoming',
                'room'    => 'Classroom',
            ];
        }

        $pendingTasks = [
            [
                'id'           => 1,
                'title'        => 'Pending Assignment Submissions',
                'meta'         => $submittedCount . ' awaiting review',
                'subtext'      => 'Student submissions queued for grading and feedback',
                'action_label' => 'Grade Now',
                'action_route' => route('teacher.assignments'),
                'highlight'    => $submittedCount > 0,
            ],
            [
                'id'           => 2,
                'title'        => 'Attendance Excuse Notes',
                'meta'         => $pendingExcuses . ' pending approval',
                'subtext'      => 'Guardian leave and absence authorization requests',
                'action_label' => 'Review Notes',
                'action_route' => route('teacher.attendance'),
                'highlight'    => $pendingExcuses > 0,
            ],
            [
                'id'           => 3,
                'title'        => 'Curriculum Lesson Planner',
                'meta'         => $plannedUnits . ' active unit(s)',
                'subtext'      => 'Upcoming syllabus pacing and teaching plans',
                'action_label' => 'Open Planner',
                'action_route' => route('teacher.planner'),
                'highlight'    => false,
            ],
        ];

        $quickGradebook = [];
        $recentAssignments = Assignment::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('teacher_id', $user?->id ?: 0)
            ->latest('id')
            ->take(4)
            ->get();
        foreach ($recentAssignments as $ra) {
            $quickGradebook[] = [
                'assignment'    => $ra->title,
                'average'       => $ra->subject_name ?: $activeSubject,
                'average_score' => ($ra->points ?: 100) . ' Max',
                'action'        => 'Review',
                'btn_class'     => 'btn-navy-teacher',
            ];
        }

        // 5. Parent-Teacher Messages (matching image)
        $parentMessages = $this->getCombinedMessages();

        // Notices
        $notices = Notice::where('is_active', true)
            ->whereIn('audience', ['all', 'teachers'])
            ->latest()
            ->take(3)
            ->get();

        $isClassTeacher = Qs::teacherIsClassTeacher();
        $classTeacherClass = Qs::getTeacherHomeroomClass();

        // Cross-wiring: Timetable Cover Duty assigned by Principal today
        $assignedSubstitutions = TimetableSubstitution::with(['absentTeacher', 'myClass', 'subject'])
            ->where('substitute_teacher_id', $user->id)
            ->whereDate('substitution_date', today())
            ->get();

        // Cross-wiring: Teacher's daily roll call status recorded by Principal
        $facultyAttendanceToday = TeacherAttendance::where('teacher_id', $user->id)
            ->whereDate('attendance_date', today())
            ->first();

        return view('pages.teacher.dashboard', compact(
            'user',
            'school',
            'activeClass',
            'activeSubject',
            'todaySchedule',
            'attendanceToday',
            'pendingTasks',
            'quickGradebook',
            'parentMessages',
            'notices',
            'submittedCount',
            'isClassTeacher',
            'classTeacherClass',
            'assignedSubstitutions',
            'facultyAttendanceToday'
        ));
    }

    /**
     * Helper to get synchronized parent messages
     */
    protected function getCombinedMessages()
    {
        $messages = [];
        $schoolId = $this->currentSchoolId();

        try {
            $dbMsgs = ParentTeacherMessage::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->with(['parent', 'student'])
                ->orderBy('id', 'desc')
                ->take(30)
                ->get();
            foreach ($dbMsgs as $dm) {
                $parentName = $dm->parent?->name ?: 'Parent / Guardian';
                $studentName = $dm->student?->name ?: 'Student';
                $timeFormatted = $dm->created_at
                    ? ($dm->created_at->isToday() ? $dm->created_at->format('g:i A') : $dm->created_at->format('M d'))
                    : '';

                $messages[] = [
                    'id'          => (string) $dm->id,
                    'parent_name' => $parentName,
                    'relation'    => "Guardian of {$studentName}",
                    'avatar'      => $dm->parent?->photo ?: asset('global_assets/images/placeholders/placeholder.jpg'),
                    'subject'     => $dm->subject,
                    'snippet'     => $dm->message,
                    'body'        => $dm->message,
                    'reply'       => $dm->reply,
                    'time'        => $timeFormatted,
                    'status'      => $dm->status === 'replied' ? 'Answered' : 'Pending Reply',
                    'unread'      => $dm->status !== 'replied',
                ];
            }
        } catch (\Exception $e) {
            // keep empty list on fallback
        }

        return $messages;
    }

    /**
     * Get comprehensive Class Performance Data for the Homeroom / Class Teacher
     */
    public function getClassPerformanceData()
    {
        return $this->workspace()->getClassPerformanceData(Auth::user());
    }

    /**
     * My Classes & Teaching Schedule
     */
    public function classes()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        $sessionAttendance = session('class_attendance_records', []);
        $scheduleData = $this->workspace()->getTeachingScheduleAndCourses($user, $sessionAttendance);

        $todayClasses = $scheduleData['todayClasses'];
        $classesList = $scheduleData['classesList'];
        $classRosters = $scheduleData['rostersByClass'];

        $performanceData = $this->getClassPerformanceData();
        $classStudents = $performanceData['students'];
        $subjectsList = $performanceData['subjects'];
        $isClassTeacher = Qs::teacherIsClassTeacher();
        $classTeacherClass = $performanceData['class_teacher_class'] ?? (Qs::getTeacherHomeroomClass() ?? 'Assigned Class');

        $liveRoster = !empty($scheduleData['defaultRoster'])
            ? $scheduleData['defaultRoster']
            : collect($classStudents)->map(fn($st) => [
                'id' => $st['user_id'] ?? $st['id'],
                'name' => $st['name'],
                'adm_no' => $st['adm_no'],
                'avatar' => $st['avatar'],
            ])->values()->all();

        $grade5BRoster = $liveRoster;
        $grade4ARoster = $liveRoster;

        return view('pages.teacher.classes', compact(
            'user',
            'school',
            'activeClass',
            'todayClasses',
            'classesList',
            'classRosters',
            'classStudents',
            'subjectsList',
            'isClassTeacher',
            'classTeacherClass',
            'grade5BRoster',
            'grade4ARoster'
        ));
    }

    /**
     * Mark Attendance for a specific class period
     */
    public function markClassAttendance(Request $request)
    {
        $user = Auth::user();
        $schoolId = $this->currentSchoolId($user);

        $classId = (string) $request->input('class_id', '');
        $className = (string) $request->input('class_name', 'Assigned Class');
        $subject = (string) $request->input('subject', 'Subject Curriculum');

        $sessionAttendance = session('class_attendance_records', []);
        $scheduleData = $this->workspace()->getTeachingScheduleAndCourses($user, $sessionAttendance);
        $assignedIds = collect($scheduleData['todayClasses'])
            ->where('is_assigned_to_me', true)
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->all();

        $isAuthorizedPeriod = in_array($classId, $assignedIds, true);
        if (!$isAuthorizedPeriod && str_starts_with($classId, 'SUB-')) {
            $subId = (int) substr($classId, 4);
            $isAuthorizedPeriod = Subject::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->where('id', $subId)
                ->where('teacher_id', $user?->id)
                ->exists();
        }
        if (!$isAuthorizedPeriod && str_starts_with($classId, 'TT-')) {
            $ttId = (int) substr($classId, 3);
            $isAuthorizedPeriod = TimeTable::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->where('id', $ttId)
                ->whereHas('subject', fn($q) => $q->where('teacher_id', $user?->id))
                ->exists();
        }

        if (!$isAuthorizedPeriod) {
            return back()->with('flash_error', "Access Denied: You can only record attendance for teaching periods and classes assigned to you ({$subject}).");
        }

        $statuses = $request->input('status', []);
        if (!is_array($statuses)) {
            $statuses = [];
        }

        $presentCount = 0;
        $absentCount = 0;
        $totalCount = count($statuses);

        foreach ($statuses as $st) {
            if ($st === 'present' || $st === 'late') {
                $presentCount++;
            } elseif ($st === 'absent') {
                $absentCount++;
            }
        }

        $rate = $totalCount > 0 ? round(($presentCount / $totalCount) * 100) : 100;
        $today = date('Y-m-d');
        $teacherId = $user?->id;
        [$byUserId, $byId] = $this->indexStudentRecordsByKeys(array_keys($statuses), $schoolId);

        foreach ($statuses as $sid => $st) {
            $statusVal = ($st === 'late') ? 'present' : (in_array($st, ['present', 'absent', 'excused'], true) ? $st : 'present');
            $sr = $byUserId->get($sid) ?: $byId->get($sid);

            if (!$sr) {
                continue;
            }

            StudentDailyAttendance::updateOrCreate(
                [
                    'student_id' => $sr->user_id ?: $sid,
                    'attendance_date' => $today,
                ],
                [
                    'school_id' => $sr->school_id ?: $schoolId,
                    'student_record_id' => $sr->id,
                    'status' => $statusVal,
                    'time_in' => $statusVal === 'present' ? '08:00 AM' : null,
                    'time_out' => $statusVal === 'present' ? '03:15 PM' : null,
                    'marked_by' => $teacherId,
                    'remarks' => $className . ' • ' . $subject . ' period attendance',
                ]
            );
        }

        $sessionAttendance[$classId] = [
            'status' => 'Marked',
            'rate' => $rate,
            'present' => $presentCount,
            'absent' => $absentCount,
            'total' => $totalCount,
            'marked_at' => now()->format('h:i A'),
        ];
        session(['class_attendance_records' => $sessionAttendance]);

        return back()->with('flash_success', "Attendance successfully recorded for {$className} • {$subject}! ({$presentCount}/{$totalCount} Present - {$rate}%)");
    }

    /**
     * Bulk Marksheets Single Consolidated PDF
     * Page 1: Student 1, Page 2: Student 2, ... Page N: Student N
     */
    public function bulkMarksheetsPdf()
    {
        $data = $this->prepareBulkMarksheetsData();

        $pdf = PDF::loadView('pages.teacher.bulk_marksheets_pdf', $data);
        $pdf->setPaper('a4', 'portrait');
        $pdf->getDomPDF()->set_option('isFontSubsettingEnabled', true);
        $pdf->getDomPDF()->set_option('dpi', 96);

        return $pdf->download("Consolidated_Class_Marksheets_{$data['classTeacherClass']}.pdf");
    }

    /**
     * Bulk Marksheets Printable multi-page document
     */
    public function bulkMarksheetsPrint()
    {
        return view('pages.teacher.bulk_marksheets_print', $this->prepareBulkMarksheetsData());
    }

    protected function prepareBulkMarksheetsData(): array
    {
        if (!Qs::teacherIsClassTeacher()) {
            abort(403, 'Unauthorized. Consolidated bulk marksheets generation is exclusively restricted to designated Class Teachers.');
        }

        [$user, $school, $activeClass] = $this->getTeacherData();
        $perf = $this->getClassPerformanceData();

        return [
            'user'              => $user,
            'school'            => $school,
            'activeClass'       => $activeClass,
            'students'          => $perf['students'],
            'subjectsList'      => $perf['subjects'],
            'classTeacherClass' => Qs::getTeacherHomeroomClass() ?? $perf['class_teacher_class'],
            'term'              => $perf['term'],
            'sessionYear'       => $perf['session'],
        ];
    }

    /**
     * Student Directory for Teacher's Classes
     */
    public function students()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();
        $students = $this->workspace()->getStudentRoster($user);

        return view('pages.teacher.students', compact('user', 'school', 'activeClass', 'students'));
    }

    /**
     * Attendance Tracker & Daily Roll Call
     */
    public function attendance()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();
        $schoolId = $this->currentSchoolId($user);

        $today = date('Y-m-d');
        $todayRecords = StudentDailyAttendance::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('attendance_date', $today)
            ->get()
            ->keyBy('student_id');

        $students = StudentRecord::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('grad', 0)
            ->where(function ($q) {
                $q->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            })
            ->with(['user', 'my_class'])
            ->take(100)
            ->get();

        $roster = [];
        foreach ($students as $st) {
            if (!$st->user) {
                continue;
            }
            $uid = $st->user_id;
            $dailyAtt = $todayRecords->get($uid);
            $roster[] = [
                'id' => $uid,
                'name' => $st->user->name,
                'adm_no' => $st->adm_no ?: ('STU-' . $st->id),
                'status' => $dailyAtt ? $dailyAtt->status : 'present',
                'note' => $dailyAtt ? ($dailyAtt->remarks ?: 'On-time') : 'On-time',
            ];
        }

        // Synchronized student/parent leave requests from Database
        AcademicCollaborationService::ensureBaselineExcuses();
        $excuses = [];
        try {
            $dbExcuses = AttendanceExcuse::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->with(['student', 'submitter'])
                ->orderBy('id', 'desc')
                ->get();
            foreach ($dbExcuses as $de) {
                $statusLabel = $de->status === 'approved' ? 'Approved by Class Teacher' : ($de->status === 'rejected' ? 'Declined by Class Teacher' : 'Pending Teacher Review');
                $badge = $de->status === 'approved' ? 'success' : ($de->status === 'rejected' ? 'danger' : 'warning');
                $excuses[] = [
                    'id' => (string) $de->id,
                    'student_name' => $de->student->name ?? 'Student Scholar',
                    'category' => $de->reason ?: 'Medical / Dental',
                    'dates' => $de->excuse_date ? Carbon::parse($de->excuse_date)->format('M d, Y') : 'Today',
                    'reason' => $de->remarks ?: $de->reason,
                    'status' => $statusLabel,
                    'badge' => $badge,
                ];
            }
        } catch (\Exception $e) {
            // fallback
        }

        return view('pages.teacher.attendance', compact('user', 'school', 'activeClass', 'roster', 'excuses'));
    }

    /**
     * Mark Attendance Action
     */
    public function markAttendance(Request $request)
    {
        $statuses = $request->input('status', []);
        if (!is_array($statuses)) {
            $statuses = [];
        }

        $today = date('Y-m-d');
        $teacher = Auth::user();
        $teacherId = $teacher?->id;
        $schoolId = $this->currentSchoolId($teacher);
        if (!$teacherId || !$schoolId) {
            abort(403, 'TENANT SECURITY VIOLATION: Teacher institutional context required.');
        }

        $presentCount = 0;
        $absentCount = 0;
        $excusedCount = 0;

        // Batch pre-fetch student records scoped strictly to this school
        [$byUserId, $byId] = $this->indexStudentRecordsByKeys(array_keys($statuses), $schoolId, true);

        DB::transaction(function () use ($statuses, $today, $teacherId, $schoolId, $byUserId, $byId, &$presentCount, &$absentCount, &$excusedCount) {
            foreach ($statuses as $sid => $status) {
                $normalizedStatus = strtolower(trim((string) $status));
                if (!in_array($normalizedStatus, ['present', 'absent', 'late', 'excused', 'half_day'], true)) {
                    continue;
                }

                $sr = $byUserId->get($sid) ?: $byId->get($sid);
                if (!$sr) {
                    continue;
                }

                if ($normalizedStatus === 'present') $presentCount++;
                elseif ($normalizedStatus === 'absent') $absentCount++;
                elseif ($normalizedStatus === 'excused') $excusedCount++;

                $canonicalUserId = $sr->user_id ?: $sr->id;

                StudentDailyAttendance::withoutGlobalScopes()->updateOrCreate(
                    [
                        'student_id'      => $canonicalUserId,
                        'attendance_date' => $today,
                    ],
                    [
                        'school_id'         => $schoolId,
                        'student_record_id' => $sr->id,
                        'status'            => $normalizedStatus,
                        'time_in'           => $normalizedStatus === 'present' ? '08:00 AM' : null,
                        'time_out'          => $normalizedStatus === 'present' ? '03:15 PM' : null,
                        'marked_by'         => $teacherId,
                        'remarks'           => 'Homeroom roll call',
                    ]
                );
            }
        });

        $total = max(1, count($statuses));
        $rate = round(($presentCount / $total) * 100);
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();
        session(['teacher_attendance_today' => [
            'class' => $activeClass ?: 'Homeroom',
            'rate' => $rate,
            'present' => $presentCount,
            'absent' => $absentCount,
            'excused' => $excusedCount,
            'total' => $total,
            'date' => date('l, F j, Y'),
        ]]);

        return back()->with('flash_success', "Daily attendance submitted and saved! ({$presentCount}/{$total} Present - {$rate}%)");
    }

    /**
     * Handle student/parent excuse note action
     */
    public function handleExcuse(Request $request, $id)
    {
        $action = $request->input('action', 'approve');
        $user = Auth::user();
        $schoolId = $this->currentSchoolId($user);

        $dbExcuse = AttendanceExcuse::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->find($id);
        if (!$dbExcuse) {
            return back()->with('flash_danger', 'Attendance excuse record #' . $id . ' not found in your institution.');
        }

        try {
            DB::transaction(function () use ($dbExcuse, $action, $user, $schoolId) {
                $dbExcuse->status = ($action === 'approve' ? 'approved' : 'rejected');
                $dbExcuse->reviewed_by = $user?->id;
                $dbExcuse->reviewed_at = now();
                $dbExcuse->save();

                if ($action === 'approve') {
                    StudentDailyAttendance::updateOrCreate(
                        [
                            'student_id' => $dbExcuse->student_id,
                            'attendance_date' => $dbExcuse->excuse_date,
                        ],
                        [
                            'school_id' => $dbExcuse->school_id ?: $schoolId,
                            'status' => 'excused',
                            'remarks' => 'Approved Excuse: ' . $dbExcuse->reason,
                            'marked_by' => $user?->id,
                        ]
                    );
                }
            });
        } catch (\Throwable $e) {
            Log::warning("TeacherDashboardController: Handle excuse error for excuse {$id}: " . $e->getMessage());
            return back()->with('flash_danger', 'Failed to update excuse request #' . $id . '.');
        }

        return back()->with('flash_success', 'Absence request #' . $id . ' has been ' . ($action == 'approve' ? 'approved' : 'declined') . '. Student and parent registers have been updated.');
    }

    /**
     * Gradebook & Continuous Assessment (CA)
     */
    public function gradebook()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();
        $schoolId = $this->currentSchoolId($user);
        $currentYear = Qs::getCurrentSession();

        $students = StudentRecord::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('grad', 0)
            ->where(function ($q) {
                $q->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            })
            ->with('user')
            ->orderBy('id')
            ->take(100)
            ->get();

        $lookupIds = $students->pluck('id')->merge($students->pluck('user_id'))->filter()->unique()->values();
        $existingMarks = $lookupIds->isNotEmpty()
            ? Mark::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->whereIn('student_id', $lookupIds)
                ->where('year', $currentYear)
                ->latest('id')
                ->get()
                ->keyBy('student_id')
            : collect();

        $marks = [];
        foreach ($students as $sr) {
            $dbMark = $existingMarks->get($sr->id) ?? $existingMarks->get($sr->user_id);
            $ca1 = $dbMark?->t1 ?? 0;
            $ca2 = $dbMark?->t2 ?? 0;
            $exam = $dbMark?->exm ?? 0;
            $total = $dbMark?->tex1 ?? ($ca1 + $ca2 + $exam);
            $grade = $total > 0 ? $this->scoreToGradeLetter((float) $total) : '-';

            $marks[] = [
                'id'      => $sr->id,
                'name'    => $sr->user?->name ?? 'Student',
                'adm_no'  => $sr->adm_no ?: ('ID-' . $sr->id),
                'ca1'     => $ca1,
                'ca2'     => $ca2,
                'exam'    => $exam,
                'total'   => $total,
                'grade'   => $grade,
                'remarks' => '',
            ];
        }

        return view('pages.teacher.gradebook', compact('user', 'school', 'activeClass', 'marks'));
    }

    /**
     * Save Gradebook Marks
     */
    public function saveGradebook(Request $request)
    {
        $currentYear = Qs::getCurrentSession();

        // Anti-Fraud Academic Lock: If marks window is locked by the Principal, gradebook is frozen
        if (Mk::examIsLocked() && !Qs::userIsPrincipal() && !Qs::userIsSuperAdmin() && !Qs::userIsSoftwareOwner()) {
            return back()->with('flash_danger', 'EXAMINATION SECURITY LOCK: Official examination marks for this term have been locked by the Principal. Marks submission window is closed.');
        }

        $user = Auth::user();
        $schoolId = $this->currentSchoolId($user);

        $request->validate([
            'marks' => 'nullable|array',
            'marks.*.ca1' => 'nullable|numeric|min:0|max:100',
            'marks.*.ca2' => 'nullable|numeric|min:0|max:100',
            'marks.*.exam' => 'nullable|numeric|min:0|max:100',
        ]);

        if (TermResultRelease::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('session', $currentYear)
            ->where('is_released', true)
            ->exists()) {
            return back()->with('flash_danger', 'Published results are locked after Principal release clearance.');
        }

        $submittedMarks = $request->input('marks', []);
        $gradebook = session('teacher_gradebook_marks', []);

        $exam = Exam::withoutGlobalScopes()->firstOrCreate(
            ['year' => $currentYear, 'term' => 1, 'school_id' => $schoolId],
            ['name' => 'First Term Examination']
        );
        $texCol = 'tex' . max(1, min(3, (int) ($exam->term ?? 1)));

        foreach ($gradebook as &$gm) {
            $sid = $gm['id'];
            if (isset($submittedMarks[$sid])) {
                $ca1 = floatval($submittedMarks[$sid]['ca1'] ?? $gm['ca1']);
                $ca2 = floatval($submittedMarks[$sid]['ca2'] ?? $gm['ca2']);
                $examScore = floatval($submittedMarks[$sid]['exam'] ?? $gm['exam']);
                $total = $ca1 + $ca2 + $examScore;
                if ($total > 100 || $ca1 < 0 || $ca2 < 0 || $examScore < 0) {
                    continue;
                }

                $gm['ca1'] = $ca1;
                $gm['ca2'] = $ca2;
                $gm['exam'] = $examScore;
                $gm['total'] = $total;
                $gm['grade'] = $this->scoreToGradeLetter((float) $total);

                if (isset($submittedMarks[$sid]['remarks'])) {
                    $gm['remarks'] = $submittedMarks[$sid]['remarks'];
                }
            }
        }
        unset($gm);

        $skippedCount = 0;
        [$byUserId, $byId] = $this->indexStudentRecordsByKeys(array_keys($submittedMarks), $schoolId);
        $classIds = $byUserId->merge($byId)->pluck('my_class_id')->filter()->unique()->values();
        $subjectsByClass = $classIds->isNotEmpty()
            ? Subject::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->whereIn('my_class_id', $classIds)
                ->get()
                ->groupBy('my_class_id')
            : collect();

        // Sync directly to DB marks table for all submitted student marks
        foreach ($submittedMarks as $sid => $mValues) {
            $ca1 = floatval($mValues['ca1'] ?? 0);
            $ca2 = floatval($mValues['ca2'] ?? 0);
            $examScore = floatval($mValues['exam'] ?? 0);
            $total = $ca1 + $ca2 + $examScore;

            if ($ca1 < 0 || $ca2 < 0 || $examScore < 0 || $total > 100) {
                $skippedCount++;
                continue;
            }

            $sr = $byUserId->get($sid) ?: $byId->get($sid);
            if (!$sr || !$sr->user_id || !$sr->my_class_id) {
                $skippedCount++;
                continue;
            }

            $classSubjects = $subjectsByClass->get($sr->my_class_id, collect());
            $subject = $classSubjects->firstWhere('teacher_id', $user->id) ?: $classSubjects->first();

            if (!$subject) {
                $skippedCount++;
                continue;
            }

            Mark::updateOrCreate(
                [
                    'student_id' => $sr->id,
                    'my_class_id' => $sr->my_class_id,
                    'subject_id' => $subject->id,
                    'exam_id' => $exam->id,
                    'year' => $currentYear,
                ],
                [
                    'section_id' => $sr->section_id,
                    'school_id' => $sr->school_id ?: $schoolId,
                    't1' => $ca1,
                    't2' => $ca2,
                    'tca' => ($ca1 + $ca2),
                    'exm' => $examScore,
                    $texCol => $total,
                    'cum' => $total,
                    'cum_ave' => $total,
                ]
            );
        }

        session(['teacher_gradebook_marks' => $gradebook]);

        if ($skippedCount > 0) {
            return back()->with('flash_warning', "Continuous Assessment saved; {$skippedCount} invalid or unassigned row(s) were skipped (total score cannot exceed 100).");
        }

        return back()->with('flash_success', 'Continuous Assessment (CA) scores saved successfully! Grades synchronized directly to institutional database and Principal Outlier Radar.');
    }

    /**
     * Assignments Manager & Student Submissions
     */
    public function assignments()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        AcademicCollaborationService::ensureBaselineAssignments();

        $teacherAssignments = [];
        try {
            $dbAssignments = Assignment::withCount('submissions')->orderBy('id', 'desc')->get();
            foreach ($dbAssignments as $da) {
                $teacherAssignments[$da->id] = [
                    'id' => $da->id,
                    'title' => $da->title,
                    'class' => $da->class_name ?: ($activeClass ?: 'Class'),
                    'subject' => $da->subject_name ?: ($activeSubject ?: 'General Subject'),
                    'due' => $da->due_date ? Carbon::parse($da->due_date)->format('M d, Y') : 'N/A',
                    'total_marks' => $da->points ?: 100,
                    'submissions_count' => $da->submissions_count ?: 0,
                    'status' => $da->status === 'active' ? 'Active • Submissions Open' : 'Closed',
                    'desc' => $da->instructions,
                ];
            }
        } catch (\Exception $e) {
            // fallback below
        }

        $teacherAssignments = array_values($teacherAssignments);

        // 2. Student Submissions Queue from Database
        $submissionsList = [];
        try {
            $dbSubmissions = AssignmentSubmission::with(['assignment', 'student'])->orderBy('id', 'desc')->get();
            foreach ($dbSubmissions as $sub) {
                $submissionsList[] = [
                    'id' => $sub->id,
                    'student_name' => $sub->student->name ?? 'Student Scholar',
                    'assignment_title' => $sub->assignment->title ?? ('Assignment #' . $sub->assignment_id),
                    'submitted_at' => $sub->submitted_at ? Carbon::parse($sub->submitted_at)->format('M d, Y \a\t g:i A') : ($sub->created_at ? $sub->created_at->format('M d, Y \a\t g:i A') : 'Recently'),
                    'file_name' => $sub->file_path ?: 'Student_Work.pdf',
                    'notes' => $sub->notes ?: 'Student work uploaded.',
                    'status' => $sub->status === 'graded' ? 'Graded' : 'Pending Grading',
                    'score' => $sub->grade ? $sub->grade : ($sub->score !== null ? ($sub->score . ' / 100') : 'Not Graded Yet'),
                    'feedback' => $sub->feedback ?: 'Awaiting feedback',
                ];
            }
        } catch (\Exception $e) {
            // fallback
        }

        return view('pages.teacher.assignments', compact('user', 'school', 'activeClass', 'teacherAssignments', 'submissionsList'));
    }

    /**
     * Create New Assignment (Wires into Student Panel!)
     */
    public function createAssignment(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:150',
            'subject' => 'required|string',
            'class' => 'required|string',
            'due_date' => 'required|date',
            'total_marks' => 'required|numeric|min:1',
            'desc' => 'required|string',
        ]);

        $newAssignment = Assignment::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'teacher_id' => Auth::id() ?: 1,
            'class_name' => $request->class,
            'subject_name' => $request->subject,
            'title' => $request->title,
            'instructions' => $request->desc,
            'due_date' => $request->due_date,
            'points' => $request->total_marks,
            'category' => $request->input('category', 'Homework'),
            'status' => 'active',
        ]);

        return back()->with('flash_success', 'Assignment "' . $request->title . '" created and published to all students in ' . $request->class . '!');
    }

    /**
     * Grade Student Homework Submission (Wires back to Student Panel!)
     */
    public function gradeSubmission(Request $request, $id)
    {
        $request->validate([
            'score' => 'required|numeric|min:0|max:100',
            'feedback' => 'required|string|max:500',
        ]);

        $score = $request->score;
        $gradeLetter = $this->scoreToGradeLetter((float) $score, 'D');

        $dbSub = AssignmentSubmission::with('assignment')->findOrFail($id);
        if ($dbSub->assignment && (int) $dbSub->assignment->teacher_id !== (int) Auth::id() && !Qs::userIsTeamSA()) {
            abort(403, 'Unauthorized submission grading attempt.');
        }
        $dbSub->score = $score;
        $dbSub->grade = $gradeLetter . ' (' . $score . '/100)';
        $dbSub->feedback = $request->feedback;
        $dbSub->status = 'graded';
        $dbSub->graded_by = Auth::id() ?: 1;
        $dbSub->graded_at = now();
        $dbSub->save();

        return back()->with('flash_success', 'Submission #' . $id . ' graded successfully! Marks (' . $gradeLetter . ' - ' . $score . '/100) and feedback have been published to the student portal.');
    }

    /**
     * Lesson Planner & Curriculum Syllabus
     */
    public function planner()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        PrincipalCollaborationService::ensureBaselinePrincipalData();

        $schoolId = $this->currentSchoolId($user);
        $plans = TeacherLessonPlan::where('school_id', $schoolId ?: 0)
            ->where('teacher_id', $user ? $user->id : 0)
            ->orderBy('id', 'desc')
            ->get();

        $syllabusTrackers = SyllabusTracker::with(['myClass', 'subject'])
            ->where('school_id', $schoolId ?: 0)
            ->when($user && !Qs::userIsTeamSA(), fn($q) => $q->where('teacher_id', $user->id))
            ->take(10)
            ->get();

        return view('pages.teacher.planner', compact('user', 'school', 'activeClass', 'plans', 'syllabusTrackers'));
    }

    /**
     * Add Lesson Plan
     */
    public function addLessonPlan(Request $request)
    {
        $request->validate([
            'week' => 'required|string',
            'unit' => 'required|string',
            'subject' => 'required|string',
            'objectives' => 'required|string',
        ]);

        TeacherLessonPlan::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'teacher_id' => Auth::id() ?: 1,
            'week' => $request->week,
            'unit' => $request->unit,
            'subject' => $request->subject,
            'objectives' => $request->objectives,
            'activities' => $request->input('activities', 'Classroom discussion and practice workbook exercises.'),
            'materials' => $request->input('materials', 'Standard textbooks and curriculum lab supplies.'),
            'status' => 'Planned',
            'badge' => 'info',
        ]);

        return back()->with('flash_success', 'Lesson plan for "' . $request->unit . '" added to curriculum planner!');
    }

    /**
     * Update Curriculum Syllabus Progress & Unit Completion
     */
    public function updateSyllabusProgress(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'tracker_id' => 'required|exists:syllabus_trackers,id',
            'completed_units' => 'required|integer|min:0|max:200',
        ]);

        $schoolId = $this->currentSchoolId($user);
        $tracker = SyllabusTracker::where('school_id', $schoolId ?: 0)
            ->when($user && !Qs::userIsTeamSA(), fn($q) => $q->where('teacher_id', $user->id))
            ->findOrFail($request->tracker_id);

        $total = max(1, (int) ($tracker->total_units ?: 10));
        if ((int) $request->completed_units > $total) {
            return back()->withErrors(['completed_units' => "Completed units cannot exceed total assigned units ({$total})."])->withInput();
        }

        $completed = (int) $request->completed_units;
        $pct = round(($completed / $total) * 100);
        $status = ($pct < 50) ? 'behind_schedule' : (($pct >= 100) ? 'completed' : 'on_track');

        $tracker->update([
            'completed_units' => $completed,
            'completion_percent' => $pct,
            'status' => $status,
        ]);

        return back()->with('flash_success', "Curriculum pacing updated to {$completed}/{$total} units ({$pct}%). Synchronized with Principal's Academics Cockpit.");
    }

    /**
     * Staff Noticeboard & Circulars
     */
    public function noticeboard()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        $notices = Notice::where('is_active', true)
            ->latest()
            ->get();

        return view('pages.teacher.noticeboard', compact('user', 'school', 'activeClass', 'notices'));
    }

    /**
     * Daily Homeroom Thoughts for Class Teacher
     * (Exclusively accessible by Class Teachers)
     */
    public function thoughts(Request $request)
    {
        if (!Qs::teacherIsClassTeacher()) {
            return redirect()->route('teacher.classes')->with('flash_error', 'Access Restricted: Daily Class Thoughts is an exclusive pastoral leadership module reserved solely for designated Class Teachers.');
        }

        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();
        $isClassTeacher = true;
        $classTeacherClass = Qs::getTeacherHomeroomClass() ?: ($activeClass ?: 'Homeroom');
        $thoughts = Qs::getDailyHomeroomThoughts();
        $activeThought = Qs::getActiveDailyHomeroomThought();

        return view('pages.teacher.thoughts', compact(
            'user',
            'school',
            'activeClass',
            'isClassTeacher',
            'classTeacherClass',
            'thoughts',
            'activeThought'
        ));
    }

    /**
     * Store new Daily Homeroom Thought
     */
    public function storeThought(Request $request)
    {
        if (!Qs::teacherIsClassTeacher()) {
            return redirect()->route('teacher.classes')->with('flash_error', 'Access Restricted: Daily Class Thoughts is an exclusive module for Class Teachers.');
        }

        $request->validate([
            'quote' => 'required|string|max:1000',
            'reflection' => 'required|string|max:2000',
            'quote_author' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:200',
            'category' => 'required|string',
        ]);

        $user = Auth::user();

        $categoryColors = [
            'Growth Mindset & Resilience' => ['color' => '#10B981', 'icon' => 'icon-stars'],
            'Intellectual Curiosity' => ['color' => '#3B82F6', 'icon' => 'icon-brain'],
            'Character & Empathy' => ['color' => '#D5AF62', 'icon' => 'icon-heart5'],
            'Academic Rigor & Excellence' => ['color' => '#8B5CF6', 'icon' => 'icon-graduation'],
            'Gratitude & Wellness' => ['color' => '#EC4899', 'icon' => 'icon-smile'],
        ];

        $catMeta = $categoryColors[$request->category] ?? ['color' => '#10B981', 'icon' => 'icon-stars'];

        HomeroomThought::where('teacher_id', $user->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);
        HomeroomThought::create([
            'school_id' => $user->school_id ?? 1,
            'teacher_id' => $user->id ?? 1,
            'class_name' => Qs::getTeacherHomeroomClass() ?: 'Homeroom',
            'title' => $request->title ?: 'Morning Pastoral Reflection',
            'quote' => $request->quote,
            'reflection' => $request->reflection,
            'category' => $request->category,
            'category_color' => $catMeta['color'],
            'category_icon' => $catMeta['icon'],
            'author' => $request->quote_author ?: ($user->name ?? 'Class Teacher'),
            'date_for' => now()->toDateString(),
            'is_active' => true,
        ]);

        return back()->with('flash_success', 'New Daily Thought published successfully! It is now live on the Student and Parent dashboards for ' . (Qs::getTeacherHomeroomClass() ?: 'your homeroom') . '.');
    }

    /**
     * Set a thought as the active thought for students/parents
     */
    public function activateThought($id)
    {
        if (!Qs::teacherIsClassTeacher()) {
            return redirect()->route('teacher.classes')->with('flash_error', 'Access Restricted.');
        }

        $teacherId = Auth::id();
        $thought = HomeroomThought::where('teacher_id', $teacherId)->findOrFail($id);

        HomeroomThought::where('teacher_id', $teacherId)
            ->where('is_active', true)
            ->update(['is_active' => false]);
        $thought->update(['is_active' => true]);

        return back()->with('flash_success', 'Daily thought broadcast status updated! The selected thought is now actively displayed on Student and Parent portals.');
    }

    /**
     * Delete a thought from the archive
     */
    public function deleteThought($id)
    {
        if (!Qs::teacherIsClassTeacher()) {
            return redirect()->route('teacher.classes')->with('flash_error', 'Access Restricted.');
        }

        $teacherId = Auth::id();
        $thought = HomeroomThought::where('teacher_id', $teacherId)->findOrFail($id);
        $thought->delete();

        if (!HomeroomThought::where('teacher_id', $teacherId)->where('is_active', true)->exists()) {
            $first = HomeroomThought::where('teacher_id', $teacherId)->latest()->first();
            if ($first) {
                $first->update(['is_active' => true]);
            }
        }

        return back()->with('flash_success', 'Thought removed from archive.');
    }



    /**
     * Submit Faculty Leave Request directly to the Principal's Approvals Queue
     */
    public function submitStaffLeaveRequest(Request $request)
    {
        $this->validate($request, [
            'leave_type' => 'required|in:medical,casual,maternity,study,emergency,academic_conference',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
            'substitute_teacher_id' => 'nullable',
        ]);

        $user = Auth::user();
        if (!$user || !$user->school_id) {
            abort(403, 'TENANT SECURITY VIOLATION: No school assigned.');
        }
        $subName = null;
        if ($request->filled('substitute_teacher_id')) {
            $sub = User::where('id', $request->substitute_teacher_id)
                ->where('school_id', $user->school_id)
                ->first();
            if ($sub) $subName = $sub->name;
        }

        StaffLeaveRequest::create([
            'school_id' => $user->school_id,
            'teacher_id' => $user->id,
            'teacher_name' => $user->name,
            'leave_type' => $request->leave_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'reason' => $request->reason,
            'substitute_teacher_id' => $request->substitute_teacher_id ?: null,
            'substitute_teacher_name' => $subName,
            'status' => 'pending',
        ]);

        return back()->with('flash_success', 'Leave request submitted! It has been routed to the Principal’s Approvals Queue for authorization.');
    }

    /**
     * Download a student's uploaded assignment submission attachment.
     */
    public function downloadSubmission($id)
    {
        $user = Auth::user();
        $schoolId = $this->currentSchoolId($user);

        $sub = AssignmentSubmission::with('assignment')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($id);

        if (!$schoolId || ((int) $sub->school_id !== (int) $schoolId && !Qs::userIsSuperAdmin())) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized submission access.');
        }

        if ($user && $user->user_type === 'teacher' && $sub->assignment && $sub->assignment->teacher_id && (int) $sub->assignment->teacher_id !== (int) $user->id) {
            abort(403, 'SECURITY VIOLATION: You are not assigned to this homework submission.');
        }

        if (!$sub->file_path) {
            return back()->with('flash_danger', 'Submitted attachment file was not found.');
        }

        $fileName = basename($sub->file_path);
        $privatePath = 'private/student_submissions/' . ($sub->school_id ?: $schoolId ?: 0) . '/' . $fileName;
        if (Storage::disk('local')->exists($sub->file_path)) {
            return Storage::disk('local')->download($sub->file_path, $fileName);
        }
        if (Storage::disk('local')->exists($privatePath)) {
            return Storage::disk('local')->download($privatePath, $fileName);
        }
        if (Storage::exists('public/student_submissions/' . $fileName)) {
            return Storage::download('public/student_submissions/' . $fileName, $fileName);
        }
        if (Storage::disk('public')->exists($sub->file_path)) {
            return Storage::disk('public')->download($sub->file_path, $fileName);
        }

        return back()->with('flash_danger', 'Submitted attachment file was not found.');
    }

    /**
     * Update status of a lesson plan entry.
     */
    public function updateLessonPlanStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:Planned,In Progress,Completed',
        ]);

        $user = Auth::user();
        $plan = TeacherLessonPlan::where('teacher_id', $user?->id ?: 0)
            ->when($user?->school_id, fn($q) => $q->where('school_id', $user->school_id))
            ->findOrFail($id);

        $badgeMap = [
            'Planned'     => 'info',
            'In Progress' => 'warning',
            'Completed'   => 'success',
        ];

        $plan->update([
            'status' => $request->status,
            'badge'  => $badgeMap[$request->status] ?? 'info',
        ]);

        return back()->with('flash_success', 'Lesson plan status updated to ' . $request->status . '.');
    }

    /**
     * Delete a lesson plan entry owned by the authenticated teacher.
     */
    public function destroyLessonPlan($id)
    {
        $user = Auth::user();
        $plan = TeacherLessonPlan::where('teacher_id', $user?->id ?: 0)
            ->when($user?->school_id, fn($q) => $q->where('school_id', $user->school_id))
            ->findOrFail($id);

        $plan->delete();

        return back()->with('flash_success', 'Lesson plan deleted.');
    }

    public function ptm()
    {
        $user = Auth::user();
        $schoolId = $this->currentSchoolId($user);

        $ptmSlots = PtmSlot::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('teacher_id', $user->id)
            ->with(['parent', 'studentRecord.user'])
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->get();

        $parentMessages = ParentTeacherMessage::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($user) {
                $q->where('teacher_id', $user->id)->orWhereNull('teacher_id');
            })
            ->with(['parent', 'student'])
            ->orderByDesc('id')
            ->get();

        return view('pages.teacher.ptm', compact('ptmSlots', 'parentMessages'));
    }

    public function storePtmSlot(Request $request)
    {
        $validated = $request->validate([
            'meeting_date' => 'required|date',
            'start_time'   => 'required|string|max:20',
            'end_time'     => 'required|string|max:20',
            'mode'         => 'required|in:in_person,video',
            'meeting_link' => 'nullable|string|max:255',
            'notes'        => 'nullable|string|max:500',
        ]);

        PtmAndMessagingService::createSlot(Auth::user(), $validated);
        return back()->with('flash_success', 'PTM consultation slot published to parents.');
    }

    public function updatePtmSlotStatus(Request $request, int $slotId)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,booked,completed,cancelled',
        ]);

        $user = Auth::user();
        $schoolId = $this->currentSchoolId($user);
        $slot = PtmSlot::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('teacher_id', $user->id)
            ->findOrFail($slotId);

        $slot->update(['status' => $validated['status']]);
        return back()->with('flash_success', 'PTM slot updated to ' . ucfirst($validated['status']) . '.');
    }

    public function replyParentMessage(Request $request, int $messageId)
    {
        $validated = $request->validate([
            'reply' => 'required|string|max:1500',
        ]);

        PtmAndMessagingService::replyTeacherMessage(Auth::user(), $messageId, $validated['reply']);
        return back()->with('flash_success', 'Reply sent to parent.');
    }

    protected function indexStudentRecordsByKeys(array $keys, ?int $schoolId, bool $activeOnly = false): array
    {
        if (empty($keys)) {
            return [collect(), collect()];
        }

        $records = StudentRecord::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->when($activeOnly, fn($q) => $q->where('grad', 0))
            ->where(function ($q) use ($keys) {
                $q->whereIn('user_id', $keys)->orWhereIn('id', $keys);
            })
            ->get();

        return [$records->keyBy('user_id'), $records->keyBy('id')];
    }

    protected function scoreToGradeLetter(float $score, string $below50 = 'F'): string
    {
        return match (true) {
            $score >= 90 => 'A+',
            $score >= 80 => 'A',
            $score >= 70 => 'B',
            $score >= 60 => 'C',
            $score >= 50 => 'D',
            default      => $below50,
        };
    }
}
