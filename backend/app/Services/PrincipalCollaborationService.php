<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\ParentPrincipalInquiry;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalHonor;
use App\Models\Receipt;
use App\Models\Section;
use App\Models\StaffLeaveRequest;
use App\Models\StudentDailyAttendance;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\StudentTransferCertificate;
use App\Models\Subject;
use App\Models\SyllabusTracker;
use App\Models\TeacherAttendance;
use App\Models\TimetableSubstitution;
use App\User;
use Illuminate\Support\Facades\Auth;

class PrincipalCollaborationService
{
    protected static function resolveSchoolId(): ?int
    {
        $id = TenantContext::getSchoolId() ?: Auth::user()?->school_id;

        return $id ? (int) $id : null;
    }

    /**
     * Initialize baseline Principal records if database is empty (no-op in clean production/staging)
     */
    public static function ensureBaselinePrincipalData()
    {
        // Purely clean real-data driven. No automatic dummy data injection.
    }

    /**
     * Compute Executive 360° Metrics
     */
    public static function getExecutiveCockpitData()
    {
        self::ensureBaselinePrincipalData();

        $schoolId = self::resolveSchoolId();
        $session = Qs::getCurrentSession();
        $today = now()->toDateString();

        $totalStudents = StudentRecord::count();
        $totalTeachers = User::where('user_type', 'teacher')
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->count();
        $activeTeachersOnDuty = max(0, $totalTeachers - StaffLeaveRequest::where('status', 'approved')->where('start_date', '<=', $today)->where('end_date', '>=', $today)->count());

        $attStats = StudentDailyAttendance::where('attendance_date', $today)
            ->selectRaw("COUNT(*) as total_days, SUM(CASE WHEN status IN ('present', 'late', 'excused') THEN 1 ELSE 0 END) as present_days")
            ->toBase()
            ->first();
        $attTotal = (int) ($attStats->total_days ?? 0);
        $attPresent = (int) ($attStats->present_days ?? 0);
        $studentAttendanceRate = $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 1) : ($totalStudents > 0 ? 100.0 : 0.0);

        $marks = Mark::where('year', $session)->select(['student_id', 'tex1', 'tex2', 'tex3'])->toBase()->get();
        $distA = 0;
        $distB = 0;
        $distC = 0;
        $distAtRisk = 0;
        foreach ($marks as $m) {
            $total = (float) ($m->tex1 + $m->tex2 + $m->tex3);
            if ($total >= 80) {
                $distA++;
            } elseif ($total >= 65) {
                $distB++;
            } elseif ($total >= 50) {
                $distC++;
            } else {
                $distAtRisk++;
            }
        }

        $atRiskCount = Mark::where('year', $session)
            ->whereRaw('(tex1 + tex2 + tex3) < 50')
            ->distinct('student_id')
            ->count('student_id');

        $totalBilled = (float) Payment::where('year', $session)->sum('amount');
        $totalCollected = (float) Receipt::where('year', $session)->whereIn('status', ['verified', 'issued'])->sum('amt_paid');

        $totalOutstanding = max(0, $totalBilled - $totalCollected);
        $collectionRate = $totalBilled > 0 ? round(($totalCollected / $totalBilled) * 100, 1) : 0;
        $pendingSlipsCount = Receipt::where('status', 'pending_verification')->count();

        $pendingInquiries = ParentPrincipalInquiry::where('status', 'pending')->count();
        $pendingLeaves = StaffLeaveRequest::where('status', 'pending')->count();
        $pendingConcessions = PaymentRecord::where('concession_status', 'pending_approval')->count();

        $fineStats = StudentDisciplinaryRecord::selectRaw("
                COUNT(*) as total_issued,
                SUM(CASE WHEN fine_status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                COALESCE(SUM(CASE WHEN fine_status = 'pending' THEN fine_amount ELSE 0 END), 0) as pending_amount
            ")
            ->toBase()
            ->first();

        return [
            'total_students' => $totalStudents,
            'total_teachers' => $totalTeachers,
            'teachers_on_duty' => $activeTeachersOnDuty,
            'student_attendance_rate' => $studentAttendanceRate,
            'academic_dist' => [
                'honors_a' => $distA,
                'proficient_b' => $distB,
                'developing_c' => $distC,
                'at_risk' => $distAtRisk,
                'total' => max(1, $distA + $distB + $distC + $distAtRisk),
            ],
            'at_risk_students_count' => $atRiskCount,
            'fiscal' => [
                'billed' => $totalBilled,
                'collected' => $totalCollected,
                'outstanding' => $totalOutstanding,
                'rate' => $collectionRate,
                'pending_slips' => $pendingSlipsCount,
            ],
            'pending_actions' => [
                'inquiries' => $pendingInquiries,
                'leaves' => $pendingLeaves,
                'concessions' => $pendingConcessions,
                'total' => $pendingInquiries + $pendingLeaves + $pendingConcessions,
            ],
            'disciplinary_fines' => [
                'pending_count' => (int) ($fineStats->pending_count ?? 0),
                'pending_amount' => (float) ($fineStats->pending_amount ?? 0),
                'total_issued' => (int) ($fineStats->total_issued ?? 0),
            ],
            'substitutions_today' => TimetableSubstitution::where('substitution_date', $today)->count(),
        ];
    }

    /**
     * Faculty Attendance and Free-Teacher Slot Substitution Data
     */
    public static function getFacultyAttendanceAndSubstitutionData($date = null)
    {
        $date = $date ?: now()->toDateString();
        $schoolId = self::resolveSchoolId();

        $teachers = User::where('user_type', 'teacher')
            ->where('school_id', $schoolId)
            ->orderBy('name')
            ->get();

        $attendances = TeacherAttendance::where('attendance_date', $date)->with('teacher')->get();
        $absentTeacherIds = $attendances->whereIn('status', ['absent', 'on_leave'])->pluck('teacher_id');
        $absentTeachers = $teachers->whereIn('id', $absentTeacherIds);

        $substitutions = TimetableSubstitution::where('substitution_date', $date)
            ->with(['absentTeacher', 'substituteTeacher', 'myClass', 'subject'])
            ->get();

        $subjectsByTeacher = $absentTeachers->isNotEmpty()
            ? Subject::whereIn('teacher_id', $absentTeachers->pluck('id'))->with('my_class')->get()->groupBy('teacher_id')
            : collect();
        $fallbackClass = MyClass::first();

        $pendingSlots = [];
        foreach ($absentTeachers as $absent) {
            $subjects = $subjectsByTeacher->get($absent->id, collect());
            if ($subjects->isEmpty()) {
                continue;
            }

            foreach ($subjects as $sIndex => $sub) {
                if (!$sub) {
                    continue;
                }
                $slotLabel = 'Period ' . ($sIndex + 1) . ' (' . (9 + $sIndex) . ':00 - ' . (9 + $sIndex) . ':45 AM)';
                $isCovered = $substitutions->where('absent_teacher_id', $absent->id)->where('slot_label', $slotLabel)->first();
                $assignedSubTeacherIds = $substitutions->where('slot_label', $slotLabel)->pluck('substitute_teacher_id')->toArray();

                $freeTeachers = $teachers->filter(function ($t) use ($absent, $attendances, $assignedSubTeacherIds) {
                    $att = $attendances->firstWhere('teacher_id', $t->id);
                    return $att && in_array($att->status, ['present', 'late'])
                        && $t->id != $absent->id
                        && !in_array($t->id, $assignedSubTeacherIds);
                });

                $pendingSlots[] = [
                    'absent_teacher' => $absent,
                    'subject' => $sub,
                    'my_class' => $sub->my_class ?? $fallbackClass,
                    'slot_label' => $slotLabel,
                    'time_slot_id' => $sIndex + 1,
                    'is_covered' => $isCovered,
                    'free_teachers' => $freeTeachers,
                ];
            }
        }

        return [
            'date' => $date,
            'attendances' => $attendances,
            'present_count' => $attendances->whereIn('status', ['present', 'late'])->count(),
            'absent_count' => $attendances->where('status', 'absent')->count(),
            'leave_count' => $attendances->where('status', 'on_leave')->count(),
            'total_faculty' => $teachers->count(),
            'substitutions' => $substitutions,
            'pending_slots' => $pendingSlots,
            'all_teachers' => $teachers,
        ];
    }

    /**
     * Student Disciplinary Records and Sanction Fines
     */
    public static function getDisciplinaryFinesData()
    {
        $records = StudentDisciplinaryRecord::with(['student.user', 'student.my_class', 'issuer'])->latest()->paginate(15);
        $fineStats = StudentDisciplinaryRecord::selectRaw("
                COUNT(*) as total_infractions,
                SUM(CASE WHEN fine_status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                COALESCE(SUM(CASE WHEN fine_status = 'pending' THEN fine_amount ELSE 0 END), 0) as pending_amount,
                COALESCE(SUM(CASE WHEN fine_status = 'paid' THEN fine_amount ELSE 0 END), 0) as paid_amount
            ")
            ->toBase()
            ->first();

        return [
            'records' => $records,
            'total_infractions' => (int) ($fineStats->total_infractions ?? 0),
            'pending_fines_count' => (int) ($fineStats->pending_count ?? 0),
            'pending_fines_amount' => (float) ($fineStats->pending_amount ?? 0),
            'collected_fines_amount' => (float) ($fineStats->paid_amount ?? 0),
            'students' => StudentRecord::with('user', 'my_class')->get(),
        ];
    }

    /**
     * Universal Scholar Dossier & Automatic Outlier Intelligence (Top Stars vs At-Risk Radar)
     */
    public static function getUniversalPerformanceData($search = null, $classId = null, $sectionId = null)
    {
        $session = Qs::getCurrentSession();

        $query = StudentRecord::with(['user', 'my_class', 'section'])
            ->when($classId, fn ($q) => $q->where('my_class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId));

        if ($search) {
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('adm_no', $like, "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search, $like) {
                        $uq->where('name', $like, "%{$search}%")
                            ->orWhere('email', $like, "%{$search}%");
                    });
            });
        }

        $students = $query->whereHas('user')
            ->whereNotIn('student_status', ['transferred', 'withdrawn'])
            ->orderBy('id', 'desc')
            ->get();

        $srIds = $students->pluck('id')->filter()->unique()->values()->all();
        $userIds = $students->pluck('user_id')->filter()->unique()->values()->all();
        $markLookupIds = array_values(array_unique(array_merge($srIds, $userIds)));

        $allMarks = $markLookupIds !== []
            ? Mark::where('year', $session)
                ->whereIn('student_id', $markLookupIds)
                ->select(['id', 'student_id', 'tex1', 'tex2', 'tex3', 'tca', 'exm'])
                ->toBase()
                ->get()
            : collect();

        $allAttendances = ($srIds !== [] || $userIds !== [])
            ? StudentDailyAttendance::where(function ($q) use ($srIds, $userIds) {
                if ($srIds !== []) {
                    $q->whereIn('student_record_id', $srIds);
                }
                if ($userIds !== []) {
                    $q->orWhereIn('student_id', $userIds);
                }
            })
                ->select(['student_record_id', 'student_id', 'status'])
                ->toBase()
                ->get()
            : collect();

        $honorsByUser = $userIds !== []
            ? PrincipalHonor::whereIn('student_id', $userIds)->get()->groupBy('student_id')
            : collect();

        $infractionsBySr = $srIds !== []
            ? StudentDisciplinaryRecord::whereIn('student_id', $srIds)
                ->select(['student_id', 'fine_status', 'fine_amount'])
                ->toBase()
                ->get()
                ->groupBy('student_id')
            : collect();

        $studentDossiers = [];
        $topStars = [];
        $atRiskScholars = [];

        foreach ($students as $sr) {
            $marks = $allMarks->filter(fn ($m) => $m->student_id == $sr->user_id || $m->student_id == $sr->id);
            $marksCount = $marks->count();

            if ($marksCount > 0) {
                $sum = 0.0;
                foreach ($marks as $m) {
                    $score = $m->tex1 ?? $m->tex2 ?? $m->tex3 ?? (($m->tca ?? 0) + ($m->exm ?? 0));
                    $sum += (float) $score;
                }
                $avgGpa = round($sum / $marksCount, 1);
            } else {
                $avgGpa = 0;
            }

            $attRecords = $allAttendances->filter(fn ($a) => $a->student_record_id == $sr->id || $a->student_id == $sr->user_id);
            $attendancePct = $attRecords->isNotEmpty()
                ? round(($attRecords->whereIn('status', ['present', 'late', 'excused'])->count() / $attRecords->count()) * 100, 1)
                : 0;

            $hasHonor = $honorsByUser->get($sr->user_id, collect())->first();
            $infractions = $infractionsBySr->get($sr->id, collect());

            $dossier = [
                'record' => $sr,
                'user' => $sr->user,
                'class_name' => $sr->my_class->name ?? 'Standard Class',
                'section_name' => $sr->section->name ?? 'A',
                'adm_no' => $sr->adm_no ?? ('ADM/' . $sr->id),
                'gpa' => $avgGpa,
                'attendance_pct' => $attendancePct,
                'has_honor' => (bool) $hasHonor,
                'honor_title' => $hasHonor->title ?? null,
                'infraction_count' => $infractions->count(),
                'pending_fine' => $infractions->where('fine_status', 'pending')->sum('fine_amount'),
                'is_top_star' => $marksCount > 0 && $avgGpa >= 85,
                'is_at_risk' => $marksCount > 0 && $avgGpa < 50,
            ];

            $studentDossiers[] = $dossier;

            if ($dossier['is_top_star']) {
                $topStars[] = $dossier;
            } elseif ($dossier['is_at_risk']) {
                $atRiskScholars[] = $dossier;
            }
        }

        return [
            'dossiers' => $studentDossiers,
            'top_stars' => $topStars,
            'at_risk' => $atRiskScholars,
            'total_indexed' => count($studentDossiers),
            'classes' => MyClass::all(),
            'sections' => Section::all(),
            'search' => $search,
            'selected_class' => $classId,
        ];
    }

    /**
     * Curriculum & Syllabus Progress Data
     */
    public static function getCurriculumSyllabusData()
    {
        $schoolId = self::resolveSchoolId();
        $trackers = SyllabusTracker::with(['myClass', 'subject', 'teacher'])
            ->where('school_id', $schoolId)
            ->orderBy('id', 'desc')
            ->get();

        return [
            'trackers' => $trackers,
            'on_track_count' => $trackers->where('status', 'on_track')->count(),
            'behind_count' => $trackers->where('status', 'behind_schedule')->count(),
            'completed_count' => $trackers->where('status', 'completed')->count(),
        ];
    }

    /**
     * Student Transfer & Character Certificates Sign-Off
     */
    public static function getTransferCertificatesData()
    {
        $schoolId = self::resolveSchoolId();

        $certificates = StudentTransferCertificate::where('school_id', $schoolId)
            ->with(['student.user', 'student.my_class'])
            ->latest()
            ->paginate(10);
        $students = StudentRecord::with('user', 'my_class')->get();
        $departed_students = StudentRecord::whereIn('student_status', ['transferred', 'withdrawn'])
            ->where('grad', 0)
            ->with(['user', 'my_class', 'section', 'transferCertificates'])
            ->orderByDesc('updated_at')
            ->get();

        return [
            'certificates' => $certificates,
            'students' => $students,
            'departed_students' => $departed_students,
            'total_issued' => StudentTransferCertificate::where('school_id', $schoolId)->count(),
        ];
    }
}

