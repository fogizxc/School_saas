<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\ExamRecord;
use App\Models\Mark;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\TermResultRelease;
use App\Models\TimeTable;
use App\Models\TimeTableRecord;
use App\User;
use Illuminate\Support\Collection;

class StudentMarksheetDataService
{
    public static function gradeFromScore(?float $total): array
    {
        if ($total === null) {
            return ['grade' => 'Pending', 'gpa' => 0.0, 'color' => '#64748B'];
        }

        return match (true) {
            $total >= 90 => ['grade' => 'A+', 'gpa' => 4.0, 'color' => '#10B981'],
            $total >= 80 => ['grade' => 'A',  'gpa' => 3.8, 'color' => '#06B6D4'],
            $total >= 70 => ['grade' => 'B+', 'gpa' => 3.4, 'color' => '#0F766E'],
            $total >= 60 => ['grade' => 'B',  'gpa' => 3.0, 'color' => '#F59E0B'],
            $total >= 50 => ['grade' => 'C',  'gpa' => 2.2, 'color' => '#D97706'],
            $total >= 33 => ['grade' => 'D',  'gpa' => 1.2, 'color' => '#64748B'],
            default      => ['grade' => 'F',  'gpa' => 0.0, 'color' => '#EF4444'],
        };
    }

    public static function resolveReleaseGate(?int $schoolId, ?string $session = null, ?int $examId = null): ?TermResultRelease
    {
        $session = $session ?: self::defaultSession();
        $normalizedSession = str_replace('-', '/', $session);
        $dashSession = str_replace('/', '-', $session);

        $releaseQuery = TermResultRelease::withoutGlobalScopes()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->where(function ($q) use ($session, $normalizedSession, $dashSession) {
                $q->where('session', $session)
                    ->orWhere('session', $normalizedSession)
                    ->orWhere('session', $dashSession);
            });

        if ($examId) {
            $exactExam = (clone $releaseQuery)->where('exam_id', $examId)->latest()->first();
            if ($exactExam) {
                return $exactExam;
            }
        }

        return $releaseQuery->latest()->first();
    }

    public static function isSessionResultReleased(?int $schoolId, ?string $session = null, ?int $examId = null): bool
    {
        $gate = self::resolveReleaseGate($schoolId, $session, $examId);
        return $gate ? (bool) $gate->is_released : true;
    }

    /**
     * Build authentic database-driven academic marksheet payload for Student & Parent portals.
     */
    public static function buildTranscriptData(?User $studentUser, ?StudentRecord $studentRecord, ?School $school): array
    {
        $session = self::defaultSession();
        $schoolId = $school?->id ?: ($studentRecord?->school_id ?: $studentUser?->school_id);

        $studentIds = array_values(array_unique(array_filter([
            $studentRecord?->id,
            $studentUser?->id,
        ])));

        $marks = collect();
        if (!empty($studentIds)) {
            $marksQuery = Mark::withoutGlobalScopes()
                ->whereIn('student_id', $studentIds)
                ->with(['subject.teacher', 'exam', 'grade'])
                ->latest();

            if ($schoolId) {
                $marksQuery->where(function ($q) use ($schoolId) {
                    $q->where('school_id', $schoolId)->orWhereNull('school_id');
                });
            }

            $marks = $marksQuery->get();
        }

        $classSubjects = $studentRecord?->my_class_id
            ? Subject::withoutGlobalScopes()
                ->where('my_class_id', $studentRecord->my_class_id)
                ->when($schoolId, fn ($q) => $q->where(fn ($sq) => $sq->where('school_id', $schoolId)->orWhereNull('school_id')))
                ->with('teacher')
                ->orderBy('name')
                ->get()
            : collect();

        $attStudentId = $studentUser?->id ?: $studentRecord?->user_id;
        $attStats = $attStudentId
            ? StudentDailyAttendance::withoutGlobalScopes()
                ->where('student_id', $attStudentId)
                ->selectRaw("COUNT(*) as total_days, SUM(CASE WHEN status IN ('present', 'excused', 'late') THEN 1 ELSE 0 END) as present_days")
                ->toBase()
                ->first()
            : null;
        $totalAttDays = (int) ($attStats->total_days ?? 0);
        $presentAttDays = (int) ($attStats->present_days ?? 0);
        $attendanceRate = $totalAttDays > 0 ? round(($presentAttDays / $totalAttDays) * 100, 1) . '%' : 'Not Recorded';
        $daysPresent = $totalAttDays > 0 ? "{$presentAttDays} / {$totalAttDays} Days" : '0 Days Logged';

        $examRecords = !empty($studentIds)
            ? ExamRecord::withoutGlobalScopes()->whereIn('student_id', $studentIds)->get()->keyBy('exam_id')
            : collect();

        $termDefinitions = [
            '1' => ['label' => 'First Term', 'badge' => 'Term 1', 'full' => 'First Term ' . $session],
            '2' => ['label' => 'Second Term', 'badge' => 'Term 2', 'full' => 'Second Term ' . $session],
            '3' => ['label' => 'Third Term (Final)', 'badge' => 'Term 3', 'full' => 'Third Term ' . $session],
        ];

        $terms = [];
        foreach ($termDefinitions as $termKey => $meta) {
            $termMarks = $marks->filter(fn ($m) => (string) ($m->exam->term ?? '1') === (string) $termKey);
            $subjectRows = self::buildTermSubjectRows($termMarks, $classSubjects, $meta['label']);

            $scoredRows = $subjectRows->filter(fn ($r) => $r['grade'] !== 'Pending');
            $avgGpa = $scoredRows->isNotEmpty() ? number_format((float) $scoredRows->avg('gpa'), 2) . ' / 4.0' : '0.00 / 4.0';
            $avgTotal = $scoredRows->isNotEmpty() ? (float) $scoredRows->avg('total') : null;
            $overallEval = self::gradeFromScore($avgTotal);

            $matchingExamId = $termMarks->first()?->exam_id;
            $exr = $matchingExamId ? $examRecords->get($matchingExamId) : null;
            $rank = $exr && $exr->pos ? ('Rank #' . $exr->pos) : ($scoredRows->isNotEmpty() ? 'Evaluated' : 'Pending');

            $terms[$termKey] = [
                'label'    => $meta['label'],
                'badge'    => $meta['badge'],
                'subjects' => $subjectRows,
                'summary'  => [
                    'term'              => $meta['full'],
                    'term_label'        => $meta['label'],
                    'gpa'               => $avgGpa,
                    'overall_grade'     => $overallEval['grade'],
                    'class_rank'        => $rank,
                    'attendance_rate'   => $attendanceRate,
                    'days_present'      => $daysPresent,
                    'teacher_comment'   => $exr?->t_comment ?: ($scoredRows->isNotEmpty() ? 'Assessment scores recorded in institutional ledger.' : 'No examination marks have been recorded for this term yet.'),
                    'principal_comment' => $exr?->p_comment ?: ($scoredRows->isNotEmpty() ? 'Verified by Academic Registry.' : 'Awaiting faculty grade submission and Principal review.'),
                ],
            ];
        }

        $allSubjectNames = collect($terms['1']['subjects'])
            ->merge($terms['2']['subjects'])
            ->merge($terms['3']['subjects'])
            ->pluck('name')
            ->unique()
            ->values();

        $annual_subjects = $allSubjectNames->map(fn ($subName) => self::buildAnnualSubjectRow($subName, $terms));

        $scoredAnnual = $annual_subjects->filter(fn ($s) => $s['grade'] !== 'Pending');
        $annualAvgPct = $scoredAnnual->isNotEmpty() ? round((float) $scoredAnnual->avg('annual_avg'), 1) : 0.0;
        $annualGpa = $scoredAnnual->isNotEmpty() ? number_format((float) $scoredAnnual->avg('gpa'), 2) . ' / 4.0' : '0.00 / 4.0';
        $annualEval = self::gradeFromScore($scoredAnnual->isNotEmpty() ? $annualAvgPct : null);

        $annual_summary = [
            'session'                  => $session,
            'overall_grade'            => $annualEval['grade'],
            'gpa'                      => $annualGpa,
            'overall_average'          => $annualAvgPct . '%',
            'class_rank'               => $terms['3']['summary']['class_rank'] !== 'Pending' ? $terms['3']['summary']['class_rank'] : $terms['1']['summary']['class_rank'],
            'attendance_rate'          => $attendanceRate,
            'total_attendance'         => $daysPresent,
            'promotion_status'         => $studentRecord?->grad ? 'Graduated' : ('Active in ' . ($studentRecord?->my_class?->name ?? 'Assigned Class')),
            'annual_teacher_comment'   => $terms['3']['summary']['teacher_comment'],
            'annual_principal_comment' => $terms['3']['summary']['principal_comment'],
        ];

        $progressSubjects = collect($terms['1']['subjects'])->map(function ($s) {
            $eval = self::gradeFromScore($s['grade'] === 'Pending' ? null : (float) $s['total']);
            return [
                'name'       => $s['name'],
                'ca1'        => $s['ca1'],
                'ca2'        => $s['ca2'],
                'exam'       => $s['exam'],
                'score'      => $s['grade'] === 'Pending' ? 'Pending' : ($s['total'] . '/100'),
                'percentage' => (float) $s['total'],
                'grade'      => $s['grade'],
                'gpa'        => number_format((float) $s['gpa'], 2),
                'color'      => $eval['color'],
                'remarks'    => $s['remark'],
                'instructor' => $s['teacher'],
            ];
        })->values()->all();

        $termResultRelease = self::resolveReleaseGate($schoolId, $session);
        $isResultReleased = $termResultRelease ? (bool) $termResultRelease->is_released : true;

        return [
            'marks'             => $marks,
            'progressSubjects'  => $progressSubjects,
            'terms'             => $terms,
            'annual_subjects'   => $annual_subjects,
            'annual_summary'    => $annual_summary,
            'subjects'          => $terms['1']['subjects'],
            'summary'           => $terms['1']['summary'],
            'termResultRelease' => $termResultRelease,
            'isResultReleased'  => $isResultReleased,
        ];
    }

    /**
     * Compile A4 Printable / PDF marksheet document payload from authentic DB data.
     */
    public static function compileDocumentData(?User $studentUser, ?StudentRecord $studentRecord, ?School $school, string $term = 'annual'): array
    {
        $transcript = self::buildTranscriptData($studentUser, $studentRecord, $school);
        $terms = $transcript['terms'];
        $annualSummary = $transcript['annual_summary'];

        $termKey = in_array((string) $term, ['1', '2', '3'], true) ? (string) $term : null;
        if ($termKey !== null) {
            $selected = $terms[$termKey];
            $subjectList = $selected['subjects'];
            $termTitle = 'Term ' . $termKey . ' Examination';
            $termBadge = $selected['label'] . ' Marksheet';
            $summary = $selected['summary'];
            $summaryGpa = $summary['gpa'];
            $summaryGrade = $summary['overall_grade'];
            $summaryRank = $summary['class_rank'];
            $attendanceRate = $summary['attendance_rate'];
            $daysPresent = $summary['days_present'];
            $teacherComment = $summary['teacher_comment'];
            $principalComment = $summary['principal_comment'];
        } else {
            $subjectList = collect($transcript['annual_subjects'])->map(function ($as) {
                return [
                    'name'   => $as['name'],
                    'ca1'    => $as['t1'],
                    'ca2'    => $as['t2'],
                    'exam'   => $as['t3'],
                    'total'  => $as['annual_avg'],
                    'grade'  => $as['grade'],
                    'remark' => $as['annual_remark'],
                ];
            });
            $termTitle = 'Annual Cumulative Transcript';
            $termBadge = 'Whole Year Cumulative Results';
            $summaryGpa = $annualSummary['gpa'];
            $summaryGrade = $annualSummary['overall_grade'];
            $summaryRank = $annualSummary['class_rank'];
            $attendanceRate = $annualSummary['attendance_rate'];
            $daysPresent = $annualSummary['total_attendance'];
            $teacherComment = $annualSummary['annual_teacher_comment'];
            $principalComment = $annualSummary['annual_principal_comment'];
        }

        $className = ($studentRecord && $studentRecord->my_class)
            ? ($studentRecord->my_class->name . ($studentRecord->section ? ' - ' . $studentRecord->section->name : ''))
            : 'Assigned Class';

        $teacherName = $studentRecord?->section?->teacher?->name ?? 'Class Teacher';
        $resolvedSchool = $school ?: ($studentRecord?->school_id ? School::find($studentRecord->school_id) : null);
        $principalName = self::resolvePrincipalName($resolvedSchool);

        $promotionLabel = match ($studentRecord?->promotion_status) {
            'promoted'       => 'Promoted to Next Class',
            'grace_promoted' => 'Promoted (Conditional)',
            'retained'       => 'Retained in Current Class',
            'graduated'      => 'Graduated',
            default          => ($summaryGrade && !in_array($summaryGrade, ['F', 'E1', 'E2', '1'], true)) ? 'In Good Standing' : 'Evaluation Recorded',
        };

        return [
            'studentName'      => $studentUser?->name ?? 'Student',
            'admNo'            => $studentRecord?->adm_no ?? ('STU-' . ($studentRecord?->id ?? $studentUser?->id ?? '001')),
            'className'        => $className,
            'school'           => $resolvedSchool,
            'schoolName'       => strtoupper($resolvedSchool?->name ?: (Qs::getSetting('system_name') ?: 'Institution Registry')),
            'schoolAddress'    => $resolvedSchool?->address ?: (Qs::getSetting('address') ?: ''),
            'schoolPhone'      => $resolvedSchool?->phone ?: (Qs::getSetting('phone') ?: ''),
            'schoolEmail'      => $resolvedSchool?->email ?: (Qs::getSetting('system_email') ?: ''),
            'sessionYear'      => $annualSummary['session'],
            'termTitle'        => $termTitle,
            'termBadge'        => $termBadge,
            'subjectList'      => $subjectList,
            'summaryGpa'       => $summaryGpa,
            'summaryGrade'     => $summaryGrade,
            'summaryRank'      => $summaryRank,
            'attendanceRate'   => $attendanceRate,
            'daysPresent'      => $daysPresent,
            'teacherComment'   => $teacherComment,
            'principalComment' => $principalComment,
            'teacherName'      => $teacherName,
            'principalName'    => $principalName,
            'promotionLabel'   => $promotionLabel,
            'logoPath'         => Qs::getSchoolLogoBase64($resolvedSchool),
            'isResultReleased' => $transcript['isResultReleased'],
        ];
    }

    /**
     * Compile exam admit card payload for PDF/print rendering.
     */
    public static function compileAdmitCardData(StudentRecord $studentRecord, ?School $school = null): array
    {
        $studentRecord->loadMissing(['user', 'my_class', 'section']);
        $resolvedSchool = $school ?: ($studentRecord->school_id ? School::find($studentRecord->school_id) : null);
        $year = self::defaultSession();

        $payments = PaymentRecord::withoutGlobalScopes()
            ->where('student_id', $studentRecord->user_id)
            ->get(['balance', 'paid', 'exam_cleared']);
        $balanceDue = (float) $payments->filter(fn ($p) => !$p->paid)->sum('balance');
        $isCleared = ($balanceDue <= 0) || ($payments->isNotEmpty() && $payments->contains(fn ($p) => (bool) $p->exam_cleared || (bool) $p->paid));

        $liveExamSchedule = [];
        if ($studentRecord->my_class_id) {
            $ttrIds = TimeTableRecord::withoutGlobalScopes()
                ->where('my_class_id', $studentRecord->my_class_id)
                ->whereNotNull('exam_id')
                ->pluck('id');
            if ($ttrIds->isNotEmpty()) {
                $examTt = TimeTable::withoutGlobalScopes()
                    ->whereIn('ttr_id', $ttrIds)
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
        }

        return [
            'school'           => $resolvedSchool,
            'studentRecord'    => $studentRecord,
            'is_cleared'       => $isCleared,
            'balance_due'      => $balanceDue,
            'admit_card_no'    => 'ADM-' . ($studentRecord->adm_no ?: ('STU-' . $studentRecord->id)) . '-' . date('Y'),
            'exam_term'        => $year . ' Examination',
            'candidate_name'   => $studentRecord->user?->name ?? 'Student',
            'adm_no'           => $studentRecord->adm_no ?? ('STU-' . $studentRecord->id),
            'class_name'       => ($studentRecord->my_class?->name ?? 'Class') . ($studentRecord->section ? ' - ' . $studentRecord->section->name : ''),
            'exam_center'      => ($resolvedSchool?->name ?: 'Main Campus') . ' Examination Hall',
            'academic_session' => $year,
            'exam_schedule'    => $liveExamSchedule,
            'principal_name'   => self::resolvePrincipalName($resolvedSchool),
            'logo_base64'      => Qs::getSchoolLogoBase64($resolvedSchool),
            'photo_base64'     => Qs::imageToBase64($studentRecord->user?->photo),
            'principal_sig'    => Qs::getSchoolPrincipalSignatureBase64($resolvedSchool),
            'seal_base64'      => Qs::getSchoolSealStampBase64($resolvedSchool),
        ];
    }

    private static function defaultSession(): string
    {
        return Qs::getCurrentSession() ?: date('Y') . '-' . (date('Y') + 1);
    }

    private static function resolvePrincipalName(?School $resolvedSchool): string
    {
        return ($resolvedSchool?->principal_name ?: null)
            ?: User::withoutGlobalScopes()
                ->where('school_id', $resolvedSchool?->id)
                ->where('user_type', 'principal')
                ->value('name')
            ?: Qs::getSetting('principal_name', $resolvedSchool?->id)
            ?: 'Head of School';
    }

    private static function buildTermSubjectRows(Collection $termMarks, Collection $classSubjects, string $termLabel): Collection
    {
        $subjectRows = collect();
        foreach ($termMarks->groupBy('subject_id') as $subMarks) {
            $m = $subMarks->sortByDesc('id')->first();
            $ca1 = (float) ($m->t1 ?? 0);
            $ca2 = (float) ($m->t2 ?? 0);
            $examScore = (float) ($m->exm ?? 0);
            $total = (float) ($m->tex1 ?? ($m->cum ?? ($ca1 + $ca2 + $examScore)));
            $eval = self::gradeFromScore($total);
            $subjectRows->push([
                'name'    => $m->subject->name ?? ('Subject #' . $m->subject_id),
                'code'    => strtoupper($m->subject->slug ?? 'SUB'),
                'teacher' => $m->subject?->teacher?->name ?? 'Faculty Member',
                'ca1'     => $ca1,
                'ca2'     => $ca2,
                'exam'    => $examScore,
                'total'   => $total,
                'grade'   => $m->grade->name ?? $eval['grade'],
                'gpa'     => $eval['gpa'],
                'remark'  => $total >= 80 ? 'Commendable mastery in continuous assessments and theory.' : ($total >= 50 ? 'Satisfactory academic progression.' : 'Recommended for remedial academic support.'),
            ]);
        }

        if ($subjectRows->isEmpty() && $classSubjects->isNotEmpty()) {
            foreach ($classSubjects as $sub) {
                $subjectRows->push([
                    'name'    => $sub->name,
                    'code'    => strtoupper($sub->slug ?? substr($sub->name, 0, 3)),
                    'teacher' => $sub->teacher->name ?? 'Unassigned Faculty',
                    'ca1'     => 0,
                    'ca2'     => 0,
                    'exam'    => 0,
                    'total'   => 0,
                    'grade'   => 'Pending',
                    'gpa'     => 0.0,
                    'remark'  => 'Marks awaiting entry for ' . $termLabel . '.',
                ]);
            }
        }

        return $subjectRows;
    }

    private static function buildAnnualSubjectRow(string $subName, array $terms): array
    {
        $t1 = collect($terms['1']['subjects'])->firstWhere('name', $subName);
        $t2 = collect($terms['2']['subjects'])->firstWhere('name', $subName);
        $t3 = collect($terms['3']['subjects'])->firstWhere('name', $subName);

        $scores = array_filter([
            ($t1 && $t1['grade'] !== 'Pending') ? (float) $t1['total'] : null,
            ($t2 && $t2['grade'] !== 'Pending') ? (float) $t2['total'] : null,
            ($t3 && $t3['grade'] !== 'Pending') ? (float) $t3['total'] : null,
        ], fn ($v) => $v !== null);

        $annualTotal = array_sum($scores);
        $annualAvg = count($scores) > 0 ? round($annualTotal / count($scores), 1) : 0.0;
        $eval = self::gradeFromScore(count($scores) > 0 ? $annualAvg : null);
        $ref = $t3 ?: ($t2 ?: $t1);

        return [
            'name'          => $subName,
            'code'          => $ref['code'] ?? 'SUB',
            'teacher'       => $ref['teacher'] ?? 'Faculty Member',
            't1'            => $t1 ? (float) $t1['total'] : 0,
            't2'            => $t2 ? (float) $t2['total'] : 0,
            't3'            => $t3 ? (float) $t3['total'] : 0,
            'annual_total'  => $annualTotal,
            'annual_avg'    => $annualAvg,
            'grade'         => $eval['grade'],
            'gpa'           => $eval['gpa'],
            'annual_remark' => count($scores) > 0 ? 'Cumulative average calculated from recorded terms.' : 'Pending examination marks.',
        ];
    }
}
