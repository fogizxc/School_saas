<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\ExamRecord;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\PrincipalHonor;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentDailyAttendance;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\SyllabusTracker;
use App\Models\TimeTable;
use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TeacherWorkspaceService
{
    private const SUBJECT_PALETTE = ['#2563EB', '#10B981', '#7C3AED', '#D5AF62', '#0D9488', '#E11D48'];

    public function getTeacherContext(?User $user): array
    {
        $schoolId = $this->resolveSchoolId($user);
        $school = TenantContext::getSchool() ?: ($schoolId ? School::find($schoolId) : null);

        $assignedSection = $user
            ? Section::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('teacher_id', $user->id)
                ->with('my_class')
                ->first()
            : null;

        $assignedSubject = $user
            ? Subject::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('teacher_id', $user->id)
                ->first()
            : null;

        $activeClass = $assignedSection
            ? trim(($assignedSection->my_class?->name ?? 'Class') . ($assignedSection->name ? '-' . $assignedSection->name : ''))
            : (Qs::getTeacherHomeroomClass() ?: 'Assigned Class');
        $activeSubject = $assignedSubject?->name ?: 'Subject Curriculum';

        return [$user, $school, $activeClass, $activeSubject];
    }

    public function getTeachingScheduleAndCourses(?User $user, array $sessionAttendance = []): array
    {
        $schoolId = $this->resolveSchoolId($user);
        $today = Carbon::today()->toDateString();
        $dayName = Carbon::today()->format('l');

        $mySections = $user
            ? Section::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('teacher_id', $user->id)
                ->with('my_class')
                ->get()
            : collect();

        $mySubjects = $user
            ? Subject::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('teacher_id', $user->id)
                ->with(['my_class', 'teacher'])
                ->get()
            : collect();

        $homeroomClassIds = $mySections->pluck('my_class_id')->filter()->unique()->values();
        $relevantClassIds = $homeroomClassIds->merge($mySubjects->pluck('my_class_id'))->filter()->unique()->values();

        $allRelevantSubjects = $relevantClassIds->isNotEmpty()
            ? Subject::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->whereIn('my_class_id', $relevantClassIds)
                ->with(['my_class', 'teacher'])
                ->orderBy('my_class_id')
                ->orderBy('name')
                ->get()
            : $mySubjects;

        if ($allRelevantSubjects->isEmpty()) {
            $allRelevantSubjects = Subject::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->with(['my_class', 'teacher'])
                ->orderBy('my_class_id')
                ->orderBy('name')
                ->take(10)
                ->get();
        }

        $classIds = $allRelevantSubjects->pluck('my_class_id')->merge($relevantClassIds)->filter()->unique()->values();

        $activeStudents = $classIds->isNotEmpty()
            ? $this->activeStudentRecordsQuery($schoolId)->whereIn('my_class_id', $classIds)->get()
            : collect();

        $formatRosterItem = static fn (StudentRecord $sr): array => [
            'id'     => $sr->user_id,
            'name'   => $sr->user->name,
            'adm_no' => $sr->adm_no ?: ('STU-' . $sr->id),
            'avatar' => $sr->user->photo ?: Qs::getDefaultUserImage(),
        ];

        $rostersByClass = $activeStudents->groupBy('my_class_id')
            ->map(fn ($group) => $group->filter(fn ($sr) => $sr->user !== null)->map($formatRosterItem)->values()->all())
            ->all();

        $studentUserIds = $activeStudents->pluck('user_id')->filter()->unique()->values();
        $todayAttByUser = $studentUserIds->isNotEmpty()
            ? StudentDailyAttendance::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('attendance_date', $today)
                ->whereIn('student_id', $studentUserIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $ttEntries = $allRelevantSubjects->isNotEmpty()
            ? TimeTable::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->whereIn('subject_id', $allRelevantSubjects->pluck('id'))
                ->with(['time_slot', 'subject.my_class', 'subject.teacher', 'tt_record.my_class'])
                ->orderBy('timestamp_from')
                ->get()
            : collect();

        $syllabusBySub = SyllabusTracker::withoutGlobalScopes()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->when($classIds->isNotEmpty(), fn ($q) => $q->whereIn('my_class_id', $classIds))
            ->get();

        $todayClasses = [];
        $periodNum = 1;

        $todayTt = $ttEntries->filter(fn ($tt) => strcasecmp((string) $tt->day, $dayName) === 0 || (string) $tt->exam_date === $today);
        if ($todayTt->isEmpty()) {
            $todayTt = $ttEntries->take(8);
        }

        if ($todayTt->isNotEmpty()) {
            foreach ($todayTt as $tt) {
                $sub = $tt->subject;
                if (!$sub) {
                    continue;
                }
                $cId = (int) ($sub->my_class_id ?: $tt->tt_record?->my_class_id);
                $todayClasses[] = $this->buildTodayClassCard(
                    'TT-' . $tt->id,
                    $sub,
                    $cId,
                    $periodNum++,
                    $tt->time_slot?->full ?: 'Scheduled Slot',
                    $sub->my_class?->name ?: ($tt->tt_record?->my_class?->name ?: 'Class'),
                    $rostersByClass[$cId] ?? [],
                    $todayAttByUser,
                    $sessionAttendance,
                    $user,
                    $mySections
                );
            }
        } else {
            foreach ($allRelevantSubjects as $sub) {
                $cId = (int) $sub->my_class_id;
                $todayClasses[] = $this->buildTodayClassCard(
                    'SUB-' . $sub->id,
                    $sub,
                    $cId,
                    $periodNum++,
                    'Timetable Slot Pending',
                    $sub->my_class?->name ?: 'Class',
                    $rostersByClass[$cId] ?? [],
                    $todayAttByUser,
                    $sessionAttendance,
                    $user,
                    $mySections
                );
            }
        }

        $courseSubjects = $mySubjects->isNotEmpty() ? $mySubjects : $allRelevantSubjects;
        $classesList = [];
        foreach ($courseSubjects as $idx => $sub) {
            $cId = (int) $sub->my_class_id;
            $roster = $rostersByClass[$cId] ?? [];
            $subTt = $ttEntries->where('subject_id', $sub->id);
            $schedDays = $subTt->pluck('day')->filter()->unique()->implode(', ');
            $firstSlot = $subTt->first()?->time_slot?->full;
            $scheduleStr = trim($schedDays ? $schedDays . ($firstSlot ? ' • ' . $firstSlot : '') : ($firstSlot ?: 'Active Term Timetable'));

            $trackers = $syllabusBySub->where('subject_id', $sub->id);
            if ($trackers->isEmpty()) {
                $trackers = $syllabusBySub->where('my_class_id', $cId);
            }
            $syllabusPct = $trackers->isNotEmpty() ? (int) round((float) $trackers->avg('completion_percent')) : 0;

            $classesList[] = [
                'id'               => $sub->id,
                'class_id'         => $cId,
                'class_name'       => $sub->my_class?->name ?: 'Class',
                'subject'          => $sub->name,
                'code'             => strtoupper($sub->slug ?: substr(preg_replace('/[^A-Za-z0-9]/', '', $sub->name), 0, 5)),
                'students_count'   => count($roster),
                'schedule'         => $scheduleStr,
                'room'             => 'Academic Block',
                'syllabus_covered' => min(100, max(0, $syllabusPct)),
                'color'            => self::SUBJECT_PALETTE[$idx % count(self::SUBJECT_PALETTE)],
            ];
        }

        $flatRoster = $activeStudents->filter(fn ($sr) => $sr->user !== null)->map($formatRosterItem)->values()->all();

        return [
            'todayClasses'  => $todayClasses,
            'classesList'   => $classesList,
            'rostersByClass'=> $rostersByClass,
            'defaultRoster' => $flatRoster,
        ];
    }

    protected function resolvePeriodAttendance(string $periodKey, array $roster, $todayAttByUser, array $sessionAttendance): array
    {
        if (isset($sessionAttendance[$periodKey])) {
            return [
                'attendance_status' => $sessionAttendance[$periodKey]['status'] ?? 'Marked',
                'attendance_rate'   => $sessionAttendance[$periodKey]['rate'] ?? 100,
                'present_count'     => $sessionAttendance[$periodKey]['present'] ?? 0,
                'absent_count'      => $sessionAttendance[$periodKey]['absent'] ?? 0,
            ];
        }

        if (empty($roster)) {
            return [
                'attendance_status' => 'Pending',
                'attendance_rate'   => null,
                'present_count'     => null,
                'absent_count'      => null,
            ];
        }

        $logged = 0;
        $present = 0;
        $absent = 0;
        foreach ($roster as $member) {
            $rec = $todayAttByUser->get($member['id']);
            if ($rec) {
                $logged++;
                if (in_array($rec->status, ['present', 'late', 'excused'], true)) {
                    $present++;
                } elseif ($rec->status === 'absent') {
                    $absent++;
                }
            }
        }

        if ($logged === 0) {
            return [
                'attendance_status' => 'Pending',
                'attendance_rate'   => null,
                'present_count'     => null,
                'absent_count'      => null,
            ];
        }

        return [
            'attendance_status' => 'Marked',
            'attendance_rate'   => (int) round(($present / max(1, count($roster))) * 100),
            'present_count'     => $present,
            'absent_count'      => $absent,
        ];
    }

    public function getClassPerformanceData(?User $user): array
    {
        $schoolId = $this->resolveSchoolId($user);
        $currentSession = Qs::getCurrentSession() ?: (date('Y') . '-' . (date('Y') + 1));

        $homeroomSection = $user
            ? Section::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('teacher_id', $user->id)
                ->with('my_class')
                ->first()
            : null;

        $targetClassId = $homeroomSection?->my_class_id;
        if (!$targetClassId && $user) {
            $assignedSub = Subject::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('teacher_id', $user->id)
                ->first();
            $targetClassId = $assignedSub?->my_class_id;
        }
        if (!$targetClassId) {
            $targetClassId = MyClass::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->value('id');
        }

        $targetClass = $targetClassId ? MyClass::withoutGlobalScopes()->find($targetClassId) : null;
        $classLabel = $homeroomSection
            ? trim(($targetClass?->name ?? 'Class') . ($homeroomSection->name ? '-' . $homeroomSection->name : ''))
            : ($targetClass?->name ?? (Qs::getTeacherHomeroomClass() ?: 'Assigned Class'));

        $dbSubjects = $targetClassId
            ? Subject::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('my_class_id', $targetClassId)
                ->with('teacher')
                ->orderBy('name')
                ->get()
            : collect();

        $subjects = $dbSubjects->map(fn ($sub) => [
            'id'       => $sub->id,
            'name'     => $sub->name,
            'code'     => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $sub->name), 0, 3)) ?: 'SUB',
            'teacher'  => $sub->teacher?->name ?? 'Subject Teacher',
            'max_ca1'  => 20,
            'max_ca2'  => 20,
            'max_exam' => 60,
        ])->values()->all();

        $studentRecords = $this->activeStudentRecordsQuery($schoolId)
            ->when($targetClassId, fn ($q) => $q->where('my_class_id', $targetClassId))
            ->when($homeroomSection, fn ($q) => $q->where('section_id', $homeroomSection->id))
            ->get();

        $studentUserIds = $studentRecords->pluck('user_id')->filter()->unique()->values();
        $studentLookupIds = $studentUserIds->merge($studentRecords->pluck('id'))->filter()->unique()->values();
        $marksByStudent = $studentLookupIds->isNotEmpty()
            ? Mark::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->whereIn('student_id', $studentLookupIds)
                ->where('year', $currentSession)
                ->with(['subject', 'grade'])
                ->get()
            : collect();

        $attByStudent = $this->attendanceSummaryByStudent($schoolId, $studentUserIds);

        $exrByStudent = $studentUserIds->isNotEmpty()
            ? ExamRecord::withoutGlobalScopes()
                ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->whereIn('student_id', $studentUserIds)
                ->where('year', $currentSession)
                ->get()
                ->groupBy('student_id')
            : collect();

        $students = [];
        foreach ($studentRecords as $sr) {
            $u = $sr->user;
            if (!$u) {
                continue;
            }
            $stMarks = $marksByStudent->filter(fn ($m) => $m->student_id == $u->id || $m->student_id == $sr->id);
            $subjectMap = [];
            $grandTotal = 0.0;
            $scoredSubjects = 0;

            foreach ($subjects as $subMeta) {
                $mk = $stMarks->firstWhere('subject_id', $subMeta['id']);
                $ca1 = $mk ? (float) ($mk->t1 ?? 0) : 0.0;
                $ca2 = $mk ? (float) ($mk->t2 ?? 0) : 0.0;
                $exm = $mk ? (float) ($mk->exm ?? 0) : 0.0;
                $tot = $mk && $mk->tex1 !== null ? (float) $mk->tex1 : ($ca1 + $ca2 + $exm);
                $eval = StudentMarksheetDataService::gradeFromScore($mk ? $tot : null);
                if ($mk) {
                    $grandTotal += $tot;
                    $scoredSubjects++;
                }
                $subjectMap[$subMeta['name']] = [
                    'ca1'     => $ca1,
                    'ca2'     => $ca2,
                    'exam'    => $exm,
                    'total'   => $tot,
                    'grade'   => $eval['grade'],
                    'remarks' => $mk?->grade?->remark ?: ($mk ? 'Assessed' : 'Pending'),
                ];
            }

            $maxTotal = max(1, count($subjects)) * 100;
            $avg = $scoredSubjects > 0 ? round($grandTotal / $scoredSubjects, 1) : 0.0;
            $overallEval = StudentMarksheetDataService::gradeFromScore($scoredSubjects > 0 ? $avg : null);
            $attStats = $attByStudent->get($u->id);
            $attTotal = (int) ($attStats->total_days ?? 0);
            $attPres = (int) ($attStats->present_days ?? 0);
            $attStr = $attTotal > 0 ? "{$attPres} / {$attTotal} Days (" . round(($attPres / $attTotal) * 100, 1) . '%)' : 'No Roll Call Logged';
            $stExr = $exrByStudent->get($u->id, collect())->first();

            $students[] = [
                'id'                => $sr->id,
                'user_id'           => $u->id,
                'name'              => $u->name,
                'adm_no'            => $sr->adm_no ?: ('STU-' . $sr->id),
                'gender'            => $u->gender ?: 'N/A',
                'dob'               => $u->dob ?: 'N/A',
                'class'             => ($sr->my_class?->name ?? 'Class') . ($sr->section ? ('-' . $sr->section->name) : ''),
                'avatar'            => $u->photo ?: Qs::getDefaultUserImage(),
                'attendance_days'   => $attStr,
                'conduct'           => 'Good Standing',
                'teacher_remarks'   => $stExr?->t_comment ?: 'Marks synchronized from faculty ledger.',
                'principal_remarks' => $stExr?->p_comment ?: 'Pending Principal verification.',
                'subjects'          => $subjectMap,
                'grand_total'       => $grandTotal,
                'max_total'         => $maxTotal,
                'average'           => $avg,
                'gpa'               => number_format((float) $overallEval['gpa'], 2),
                'overall_grade'     => $overallEval['grade'],
                'standing'          => $avg >= 85 ? 'Honors' : ($avg >= 60 ? 'Satisfactory' : ($scoredSubjects > 0 ? 'Needs Support' : 'Pending Marks')),
            ];
        }

        usort($students, fn ($a, $b) => $b['grand_total'] <=> $a['grand_total']);
        foreach ($students as $index => &$st) {
            $st['rank'] = $index + 1;
        }
        unset($st);

        return [
            'is_class_teacher'    => Qs::teacherIsClassTeacher(),
            'class_teacher_class' => $classLabel,
            'subjects'            => $subjects,
            'students'            => $students,
            'class_size'          => count($students),
            'term'                => 'Academic Session ' . $currentSession,
            'session'             => $currentSession,
        ];
    }

    public function getStudentRoster(?User $user): array
    {
        $schoolId = $this->resolveSchoolId($user);

        $dbRecords = $this->activeStudentRecordsQuery($schoolId)
            ->with('my_parent')
            ->orderBy('id')
            ->get();

        if ($dbRecords->isEmpty()) {
            return [];
        }

        $userIds = $dbRecords->pluck('user_id')->filter()->unique()->values();
        $recordIds = $dbRecords->pluck('id')->unique()->values();

        $honors = PrincipalHonor::withoutGlobalScopes()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->where(fn ($q) => $q->whereIn('student_id', $userIds)->orWhereIn('student_id', $recordIds))
            ->select(['student_id'])
            ->toBase()
            ->get();
        $discStudentIds = StudentDisciplinaryRecord::withoutGlobalScopes()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->whereIn('student_id', $recordIds)
            ->pluck('student_id')
            ->flip();
        $attByStudent = $this->attendanceSummaryByStudent($schoolId, $userIds);
        $exrByStudent = ExamRecord::withoutGlobalScopes()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->whereIn('student_id', $userIds)
            ->get()
            ->groupBy('student_id');

        $students = [];
        foreach ($dbRecords as $sr) {
            if (!$sr->user) {
                continue;
            }
            $hasH = $honors->contains(fn ($h) => $h->student_id == $sr->user_id || $h->student_id == $sr->id);
            $hasD = $discStudentIds->has($sr->id);
            $attStats = $attByStudent->get($sr->user_id);
            $attTotal = (int) ($attStats->total_days ?? 0);
            $attPres = (int) ($attStats->present_days ?? 0);
            $attRate = $attTotal > 0 ? (int) round(($attPres / $attTotal) * 100) : 0;
            $ave = (float) ($exrByStudent->get($sr->user_id, collect())->first()?->ave ?? 0);
            $eval = StudentMarksheetDataService::gradeFromScore($ave > 0 ? $ave : null);

            $students[] = [
                'id'               => $sr->id,
                'name'             => $sr->user->name,
                'adm_no'           => $sr->adm_no ?: ('STU-' . $sr->id),
                'class'            => ($sr->my_class?->name ?? 'Class') . ($sr->section ? ('-' . $sr->section->name) : ''),
                'avatar'           => $sr->user->photo ?: Qs::getDefaultUserImage(),
                'parent_name'      => $sr->father_name ?: ($sr->my_parent?->name ?? 'Parent / Guardian'),
                'parent_phone'     => $sr->father_phone ?: ($sr->mother_phone ?: ($sr->my_parent?->phone ?? 'N/A')),
                'parent_email'     => $sr->my_parent?->email ?: ($sr->guardian2_email ?? 'N/A'),
                'attendance_rate'  => $attRate,
                'gpa'              => $ave > 0 ? (number_format((float) $eval['gpa'], 2) . ' (Grade ' . $eval['grade'] . ')') : 'Pending Assessment',
                'academic_status'  => $hasH ? 'Principal Golden Distinction' : ($hasD ? 'Conduct Notice Active' : 'Good Standing'),
                'has_honor'        => $hasH,
                'has_disciplinary' => $hasD,
                'badge'            => $hasH ? 'warning' : ($hasD ? 'danger' : 'success'),
            ];
        }

        return $students;
    }

    private function resolveSchoolId(?User $user)
    {
        return $user?->school_id ?: TenantContext::getSchoolId();
    }

    private function activeStudentRecordsQuery($schoolId): Builder
    {
        return StudentRecord::withoutGlobalScopes()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->where('grad', 0)
            ->where(function ($q) {
                $q->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            })
            ->with(['user', 'my_class', 'section']);
    }

    private function attendanceSummaryByStudent($schoolId, Collection $studentUserIds): Collection
    {
        if ($studentUserIds->isEmpty()) {
            return collect();
        }

        return StudentDailyAttendance::withoutGlobalScopes()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->whereIn('student_id', $studentUserIds)
            ->selectRaw("student_id, COUNT(*) as total_days, SUM(CASE WHEN status IN ('present', 'excused', 'late') THEN 1 ELSE 0 END) as present_days")
            ->groupBy('student_id')
            ->toBase()
            ->get()
            ->keyBy('student_id');
    }

    private function buildTodayClassCard(
        string $periodKey,
        Subject $sub,
        int $classId,
        int $periodNum,
        string $timeLabel,
        string $className,
        array $roster,
        Collection $todayAttByUser,
        array $sessionAttendance,
        ?User $user,
        Collection $mySections
    ): array {
        $attStats = $this->resolvePeriodAttendance($periodKey, $roster, $todayAttByUser, $sessionAttendance);
        $isMine = $user && ((int) $sub->teacher_id === (int) $user->id || $mySections->contains('my_class_id', $classId));

        return [
            'id'                => $periodKey,
            'class_id'          => $classId,
            'subject_id'        => $sub->id,
            'period'            => 'Period ' . $periodNum,
            'time'              => $timeLabel,
            'class_name'        => $className,
            'subject'           => $sub->name,
            'code'              => strtoupper($sub->slug ?: substr(preg_replace('/[^A-Za-z0-9]/', '', $sub->name), 0, 5)),
            'room'              => 'Assigned Classroom',
            'students_count'    => count($roster),
            'color'             => self::SUBJECT_PALETTE[($periodNum - 1) % count(self::SUBJECT_PALETTE)],
            'status'            => $attStats['attendance_status'] === 'Marked' ? 'Completed' : 'Scheduled',
            'teacher'           => $sub->teacher ? ($sub->teacher->name . ((int) $sub->teacher_id === (int) ($user?->id) ? ' (You)' : ' (Subject Teacher)')) : 'Faculty Member',
            'is_assigned_to_me' => $isMine,
            'attendance_status' => $attStats['attendance_status'],
            'attendance_rate'   => $attStats['attendance_rate'],
            'present_count'     => $attStats['present_count'],
            'absent_count'      => $attStats['absent_count'],
            'roster'            => $roster,
        ];
    }
}
