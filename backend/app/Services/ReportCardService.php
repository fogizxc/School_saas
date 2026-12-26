<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Scopes\SchoolScope;
use Illuminate\Support\Facades\Auth;

class ReportCardService
{
    public const SCALE_CBSE = 'cbse';
    public const SCALE_GPA = 'gpa';
    public const SCALE_IB = 'ib';
    public const SCALE_STANDARD = 'standard';

    private const GRADE_LADDERS = [
        self::SCALE_CBSE => [
            [91, 'A1', '10.0', 'Outstanding', 'badge-success'],
            [81, 'A2', '9.0', 'Excellent', 'badge-success'],
            [71, 'B1', '8.0', 'Very Good', 'badge-info'],
            [61, 'B2', '7.0', 'Good', 'badge-info'],
            [51, 'C1', '6.0', 'Satisfactory', 'badge-warning'],
            [41, 'C2', '5.0', 'Average', 'badge-warning'],
            [33, 'D',  '4.0', 'Pass', 'badge-secondary'],
            [21, 'E1', '0.0', 'Needs Remedial', 'badge-danger'],
            [-INF, 'E2', '0.0', 'Critical Concern', 'badge-danger'],
        ],
        self::SCALE_IB => [
            [88, '7', '7.0', 'Superior / Exemplary', 'badge-success'],
            [76, '6', '6.0', 'Very Good', 'badge-success'],
            [64, '5', '5.0', 'Good Analytical Grasp', 'badge-info'],
            [52, '4', '4.0', 'Competent Competency', 'badge-warning'],
            [40, '3', '3.0', 'Mediocre Mastery', 'badge-warning'],
            [28, '2', '2.0', 'Poor Conceptual Base', 'badge-danger'],
            [-INF, '1', '1.0', 'Very Poor', 'badge-danger'],
        ],
        self::SCALE_GPA => [
            [93, 'A+', '4.0', 'Summa Cum Laude', 'badge-success'],
            [88, 'A',  '3.8', 'Magna Cum Laude', 'badge-success'],
            [82, 'B+', '3.3', 'Cum Laude', 'badge-info'],
            [75, 'B',  '3.0', 'Proficient', 'badge-info'],
            [68, 'C+', '2.3', 'Developing', 'badge-warning'],
            [60, 'C',  '2.0', 'Adequate', 'badge-warning'],
            [50, 'D',  '1.0', 'Marginal', 'badge-secondary'],
            [-INF, 'F', '0.0', 'Failed', 'badge-danger'],
        ],
        self::SCALE_STANDARD => [
            [80, 'A', '4.0', 'Distinction', 'badge-success'],
            [70, 'B', '3.0', 'Commendable', 'badge-info'],
            [60, 'C', '2.0', 'Credit', 'badge-warning'],
            [50, 'D', '1.0', 'Pass', 'badge-secondary'],
            [-INF, 'F', '0.0', 'Fail', 'badge-danger'],
        ],
    ];

    /**
     * Convert percentage score into target curriculum grading format
     */
    public static function evaluateScore($score, $scale = self::SCALE_CBSE)
    {
        $score = (float) $score;
        $ladder = self::GRADE_LADDERS[$scale] ?? self::GRADE_LADDERS[self::SCALE_STANDARD];

        foreach ($ladder as [$min, $grade, $point, $status, $badge]) {
            if ($score >= $min) {
                return ['grade' => $grade, 'point' => $point, 'status' => $status, 'badge' => $badge];
            }
        }

        return ['grade' => 'F', 'point' => '0.0', 'status' => 'Fail', 'badge' => 'badge-danger'];
    }

    /**
     * Build rich, multi-dimensional report card data bundle for a student
     */
    public static function buildReportCard($studentId, $examId = null, $scale = self::SCALE_CBSE)
    {
        $user = Auth::user();
        $resolvedSchoolId = TenantContext::getSchoolId() ?: $user?->school_id;
        $query = StudentRecord::withoutGlobalScope(SchoolScope::class)
            ->with(['user', 'my_class', 'section'])
            ->where(function ($q) use ($studentId) {
                $q->where('id', $studentId)->orWhere('user_id', $studentId);
            });

        if ($resolvedSchoolId) {
            $query->where('school_id', $resolvedSchoolId);
        }

        $student = $query->firstOrFail();
        $schoolId = $student->school_id ?: $resolvedSchoolId;
        $currentSession = Qs::getCurrentSession();

        // Get target exam or latest available
        $exam = $examId ? Exam::find($examId) : Exam::where('year', $currentSession)->first();
        if (!$exam) {
            $exam = Exam::first();
        }

        // Pull registered marks (supporting both user_id and student_record id mappings)
        $marksQuery = Mark::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where(function ($q) use ($student) {
                $q->where('student_id', $student->user_id)->orWhere('student_id', $student->id);
            });
        if ($exam) {
            $marksQuery->where('exam_id', $exam->id);
        }
        $marks = $marksQuery->with('subject')->get();

        // If no direct marks exist, return empty subject roster (never fabricate scores)
        $subjectsData = [];
        $totalMax = 0;
        $totalEarned = 0;

        if ($marks->isNotEmpty()) {
            foreach ($marks as $m) {
                $subName = $m->subject ? $m->subject->name : 'Subject ' . $m->subject_id;
                $max = 100;
                $earned = $m->tex1 !== null ? (float) $m->tex1
                    : ($m->tex2 !== null ? (float) $m->tex2
                    : ($m->tex3 !== null ? (float) $m->tex3
                    : (($m->tca !== null || $m->exm !== null) ? (float) (($m->tca ?? 0) + ($m->exm ?? 0)) : 0)));
                $hasComponentScores = $m->exm !== null || $m->tca !== null;
                $theory = $hasComponentScores ? round((float) ($m->exm ?? 0), 1) : round($earned, 1);
                $practical = $hasComponentScores ? round((float) ($m->tca ?? 0), 1) : 0.0;
                $eval = self::evaluateScore($earned, $scale);

                $subjectsData[] = [
                    'name' => $subName,
                    'code' => $m->subject ? ($m->subject->slug ?? strtoupper(substr($subName, 0, 3))) : 'GEN',
                    'theory' => $theory,
                    'practical' => $practical,
                    'total' => round($earned, 1),
                    'grade' => $eval['grade'],
                    'point' => $eval['point'],
                    'status' => $eval['status'],
                    'badge' => $eval['badge'],
                ];

                $totalEarned += $earned;
                $totalMax += $max;
            }
        }

        $overallPercentage = $totalMax > 0 ? round(($totalEarned / $totalMax) * 100, 1) : 0;
        $overallEval = $totalMax > 0
            ? self::evaluateScore($overallPercentage, $scale)
            : ['grade' => 'Pending', 'point' => 0, 'status' => 'Awaiting Marks', 'badge' => 'secondary'];

        $coScholastic = [];

        // Academic Trajectory Early Warning Check
        $atRisk = false;
        $atRiskWarning = null;
        if ($totalMax > 0 && $overallPercentage < 50) {
            $atRisk = true;
            $atRiskWarning = 'CRITICAL ALERT: Student overall performance falls below foundational benchmark. Mandatory academic tutorial intervention required.';
        }

        $attStats = StudentDailyAttendance::withoutGlobalScopes()
            ->where('student_id', $student->user_id)
            ->selectRaw("COUNT(*) as total_days, SUM(CASE WHEN status IN ('present', 'late', 'excused') THEN 1 ELSE 0 END) as present_days")
            ->toBase()
            ->first();
        $totalWorkingDays = (int) ($attStats->total_days ?? 0);
        $presentDays = (int) ($attStats->present_days ?? 0);
        $attendanceRate = $totalWorkingDays > 0 ? round(($presentDays / $totalWorkingDays) * 100, 1) : 0.0;

        $teacherRemarks = match (true) {
            $overallPercentage >= 85 => 'An intellectually gifted scholar who consistently demonstrates critical thinking, exceptional work ethic, and scholarly maturity. A role model in academic rigor.',
            $overallPercentage >= 70 => 'Shows remarkable aptitude and enthusiasm across core disciplines. Demonstrates keen analytical reasoning and active participation in seminars.',
            $overallPercentage >= 50 => 'Maintains steady progress with commendable diligence. Continued focus on structured problem-solving will yield further academic distinction.',
            default => 'Shows clear potential but requires targeted tutorial assistance in foundational concepts. Homeroom advisory meeting recommended.',
        };

        $principalRemarks = 'Approved and conferred with institutional seal. Validated for academic advancement to the subsequent evaluation term.';
        $authHash = strtoupper(substr(hash('sha256', $student->adm_no . $currentSession . $overallPercentage), 0, 16));

        return [
            'student' => $student,
            'exam' => $exam,
            'scale' => $scale,
            'session' => $currentSession,
            'subjects' => $subjectsData,
            'total_max' => $totalMax,
            'total_earned' => $totalEarned,
            'percentage' => $overallPercentage,
            'overall_grade' => $overallEval['grade'],
            'overall_status' => $overallEval['status'],
            'overall_badge' => $overallEval['badge'],
            'overall_point' => $overallEval['point'],
            'co_scholastic' => $coScholastic,
            'working_days' => $totalWorkingDays,
            'present_days' => $presentDays,
            'attendance_rate' => $attendanceRate,
            'teacher_remarks' => $teacherRemarks,
            'principal_remarks' => $principalRemarks,
            'auth_hash' => $authHash,
            'at_risk' => $atRisk,
            'at_risk_warning' => $atRiskWarning,
            'promotion_status' => $student->promotion_status ?: 'regular',
            'promotion_stamp' => match ($student->promotion_status) {
                'promoted' => 'PROMOTED TO NEXT CLASS',
                'grace_promoted' => 'PROMOTED UNDER HEAD OF SCHOOL GRACE',
                'retained' => 'RETAINED IN CURRENT CLASS',
                'graduated' => 'OFFICIALLY GRADUATED (ALUMNUS)',
                default => 'IN CONTINUOUS EVALUATION',
            },
        ];
    }
}
