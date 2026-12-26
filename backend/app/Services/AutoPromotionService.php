<?php

namespace App\Services;

use App\Helpers\Mk;
use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\FeeAuditLog;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Promotion;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\TermResultRelease;
use App\Scopes\SchoolScope;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AutoPromotionService
{
    /**
     * Preview system-wide promotion outcomes based on final exam results
     */
    public static function previewPromotion($schoolId = null, $examId = null): array
    {
        $curSession = Qs::getCurrentSession();
        $nextSession = Qs::getNextSession();

        $exam = $examId ? Exam::find($examId) : null;
        $exam ??= Exam::where('year', $curSession)->where('is_final', true)->first()
            ?? Exam::where('year', $curSession)->latest()->first()
            ?? Exam::first();

        $passPercentage = $exam ? ($exam->pass_percentage ?: 33) : 33;

        $classes = self::orderedClassesForSchool($schoolId, true);
        if ($classes->whereNotNull('pipeline_order')->count() === 0) {
            self::setupDefaultPipeline($schoolId);
            $classes = self::orderedClassesForSchool($schoolId, true);
        }

        $students = self::activeStudentsQuery($schoolId, $curSession)
            ->with(['user', 'my_class', 'section'])
            ->get();

        $markStudentIds = $students->pluck('user_id')->merge($students->pluck('id'))->filter()->unique()->values()->all();
        $marksByStudent = $markStudentIds !== []
            ? Mark::whereIn('student_id', $markStudentIds)
                ->where('year', $curSession)
                ->when($exam, fn ($q) => $q->where('exam_id', $exam->id))
                ->with('subject')
                ->get()
                ->groupBy('student_id')
            : collect();

        $promotedList = [];
        $retainedList = [];
        $graduatedList = [];
        $compartmentList = [];
        $texCol = 'tex' . ($exam && $exam->term ? (int) $exam->term : 1);

        foreach ($students as $sr) {
            $currentClass = $sr->my_class;
            if (!$currentClass) {
                continue;
            }

            $isTerminal = self::isTerminalClass($currentClass, $classes);
            $marks = $marksByStudent->get($sr->user_id, collect());
            if ($sr->id && $sr->id !== $sr->user_id) {
                $marks = $marks->merge($marksByStudent->get($sr->id, collect()))->unique('id');
            }

            $failedSubjects = [];
            $totalMarks = 0.0;
            $subjectCount = $marks->count();

            foreach ($marks as $mk) {
                $rawTermScore = $mk->$texCol ?? $mk->tex1;
                $score = (float) ($rawTermScore ?: (($mk->tca + $mk->exm) ?: ($mk->t1 + $mk->t2 + $mk->exm)));
                $totalMarks += $score;
                if ($score < $passPercentage) {
                    $failedSubjects[] = [
                        'subject_id' => $mk->subject_id,
                        'subject_name' => $mk->subject ? $mk->subject->name : 'Subject #' . $mk->subject_id,
                        'score' => $score,
                        'shortfall' => round($passPercentage - $score, 1),
                    ];
                }
            }

            $average = $subjectCount > 0 ? round($totalMarks / $subjectCount, 1) : 0.0;
            $passedAll = $subjectCount > 0 && $failedSubjects === [];
            $nextClass = self::resolveNextClass($currentClass, $classes);

            $evalItem = [
                'student_record_id' => $sr->id,
                'user_id' => $sr->user_id,
                'name' => $sr->user ? $sr->user->name : 'Student #' . $sr->id,
                'adm_no' => $sr->adm_no,
                'current_class_id' => $currentClass->id,
                'current_class_name' => $currentClass->name,
                'current_section' => $sr->section ? $sr->section->name : 'A',
                'target_class_id' => $nextClass ? $nextClass->id : $currentClass->id,
                'target_class_name' => $nextClass ? $nextClass->name : ($isTerminal ? 'Graduated (Alumni)' : $currentClass->name),
                'average' => $average,
                'failed_subjects' => $failedSubjects,
                'failed_count' => count($failedSubjects),
                'current_status' => $sr->promotion_status ?: 'regular',
            ];

            if ($isTerminal && $passedAll) {
                $graduatedList[] = $evalItem;
            } elseif ($passedAll || $sr->promotion_status === 'grace_promoted') {
                $promotedList[] = $evalItem;
            } else {
                if (count($failedSubjects) <= 2) {
                    $compartmentList[] = $evalItem;
                }
                $retainedList[] = $evalItem;
            }
        }

        $nurseryClass = $classes->first(fn ($c) => stripos($c->name, 'nursery') !== false) ?: $classes->first();
        $nurseryVacancies = $nurseryClass
            ? count(array_filter($promotedList, fn ($item) => $item['current_class_id'] == $nurseryClass->id))
            : 0;

        return [
            'exam' => $exam,
            'current_session' => $curSession,
            'next_session' => $nextSession,
            'pass_percentage' => $passPercentage,
            'total_evaluated' => $students->count(),
            'promoted_count' => count($promotedList),
            'retained_count' => count($retainedList),
            'graduated_count' => count($graduatedList),
            'compartment_count' => count($compartmentList),
            'nursery_vacancies' => $nurseryVacancies,
            'nursery_class' => $nurseryClass,
            'promoted' => $promotedList,
            'retained' => $retainedList,
            'graduated' => $graduatedList,
            'compartment' => $compartmentList,
        ];
    }

    /**
     * Execute full automated promotion based on final examination sign-off
     */
    public static function executeAutoPromotion($examId = null, $authorizedBy = null, $schoolId = null): array
    {
        $preview = self::previewPromotion($schoolId, $examId);
        $nextSession = $preview['next_session'];
        $curSession = $preview['current_session'];

        $promotedExecuted = 0;
        $retainedExecuted = 0;
        $graduatedExecuted = 0;

        DB::transaction(function () use ($preview, $curSession, $nextSession, $authorizedBy, $schoolId, &$promotedExecuted, &$retainedExecuted, &$graduatedExecuted) {
            $recordIds = array_values(array_unique(array_merge(
                array_column($preview['promoted'], 'student_record_id'),
                array_column($preview['graduated'], 'student_record_id'),
                array_column($preview['retained'], 'student_record_id')
            )));
            $recordsById = $recordIds !== [] ? StudentRecord::whereIn('id', $recordIds)->get()->keyBy('id') : collect();

            $targetClassIds = array_values(array_unique(array_filter(array_column($preview['promoted'], 'target_class_id'))));
            $sectionsByClass = $targetClassIds !== []
                ? Section::whereIn('my_class_id', $targetClassIds)->get()->unique('my_class_id')->keyBy('my_class_id')
                : collect();

            foreach ($preview['promoted'] as $p) {
                $sr = $recordsById->get($p['student_record_id']);
                if (!$sr) {
                    continue;
                }

                $targetClassId = $p['target_class_id'];
                $targetSection = $sectionsByClass->get($targetClassId);
                $targetSectionId = $targetSection ? $targetSection->id : $sr->section_id;

                self::recordAutoPromotion(
                    $sr,
                    [
                        'my_class_id' => $targetClassId,
                        'section_id' => $targetSectionId,
                        'session' => $nextSession,
                        'promotion_status' => $sr->promotion_status === 'grace_promoted' ? 'grace_promoted' : 'promoted',
                    ],
                    $targetClassId,
                    $targetSectionId,
                    0,
                    'P',
                    $curSession,
                    $nextSession,
                    $authorizedBy,
                    $schoolId
                );
                $promotedExecuted++;
            }

            foreach ($preview['graduated'] as $g) {
                $sr = $recordsById->get($g['student_record_id']);
                if (!$sr) {
                    continue;
                }

                self::recordAutoPromotion(
                    $sr,
                    [
                        'grad' => 1,
                        'grad_date' => $curSession,
                        'promotion_status' => 'graduated',
                    ],
                    $sr->my_class_id,
                    $sr->section_id,
                    1,
                    'G',
                    $curSession,
                    $nextSession,
                    $authorizedBy,
                    $schoolId
                );
                $graduatedExecuted++;
            }

            foreach ($preview['retained'] as $r) {
                $sr = $recordsById->get($r['student_record_id']);
                if (!$sr || $sr->promotion_status === 'grace_promoted') {
                    continue;
                }

                self::recordAutoPromotion(
                    $sr,
                    [
                        'session' => $nextSession,
                        'promotion_status' => 'retained',
                    ],
                    $sr->my_class_id,
                    $sr->section_id,
                    0,
                    'D',
                    $curSession,
                    $nextSession,
                    $authorizedBy,
                    $schoolId
                );
                $retainedExecuted++;
            }
        });

        return [
            'success' => true,
            'promoted_count' => $promotedExecuted,
            'retained_count' => $retainedExecuted,
            'graduated_count' => $graduatedExecuted,
            'nursery_vacancies' => $preview['nursery_vacancies'],
            'next_session' => $nextSession,
        ];
    }

    /**
     * Principal Executive Grace Promotion for a retained student
     */
    public static function grantGracePromotion($studentRecordId, string $reason, $authorizedBy): array
    {
        return DB::transaction(function () use ($studentRecordId, $reason, $authorizedBy) {
            $sr = StudentRecord::with('my_class')->findOrFail($studentRecordId);
            $classes = self::orderedClassesForSchool($sr->school_id);
            $nextClass = self::resolveNextClass($sr->my_class, $classes);

            if (!$nextClass) {
                throw new Exception("No next class mapped in academic pipeline for {$sr->my_class->name}.");
            }

            $curSession = Qs::getCurrentSession();
            $nextSession = Qs::getNextSession();

            $oldClass = $sr->my_class_id;
            $oldSection = $sr->section_id;

            $targetSection = Section::where('my_class_id', $nextClass->id)->first();
            $targetSectionId = $targetSection ? $targetSection->id : $oldSection;

            $sr->update([
                'my_class_id' => $nextClass->id,
                'section_id' => $targetSectionId,
                'session' => $nextSession,
                'promotion_status' => 'grace_promoted',
                'grace_notes' => $reason,
            ]);

            $promotion = Promotion::create([
                'student_id' => $sr->user_id,
                'from_class' => $oldClass,
                'from_section' => $oldSection,
                'to_class' => $nextClass->id,
                'to_section' => $targetSectionId,
                'grad' => 0,
                'from_session' => $curSession,
                'to_session' => $nextSession,
                'status' => 'P',
                'promotion_type' => 'grace_override',
                'grace_reason' => $reason,
                'authorized_by' => $authorizedBy,
                'school_id' => $sr->school_id ?: 1,
            ]);

            return [
                'success' => true,
                'student_record' => $sr,
                'target_class' => $nextClass,
                'promotion' => $promotion,
            ];
        });
    }

    /**
     * Mark student eligible for Compartment / Supplementary Re-Exam
     */
    public static function markCompartment($studentRecordId, array $subjectIds, string $notes, $authorizedBy): array
    {
        $sr = StudentRecord::findOrFail($studentRecordId);
        $sr->update([
            'promotion_status' => 'compartment',
            'grace_notes' => 'Compartment Eligible: ' . $notes,
        ]);

        return [
            'success' => true,
            'student_record' => $sr,
            'subject_ids' => $subjectIds,
        ];
    }

    /**
     * Resolve target progression class for a given class
     */
    public static function resolveNextClass(MyClass $currentClass, $allClasses)
    {
        if ($currentClass->next_class_id) {
            $nc = $allClasses->firstWhere('id', $currentClass->next_class_id);
            if ($nc) return $nc;
        }

        if ($currentClass->pipeline_order !== null) {
            $nc = $allClasses->where('pipeline_order', '>', $currentClass->pipeline_order)
                ->sortBy('pipeline_order')
                ->first();
            if ($nc) return $nc;
        }

        // Fallback by ID order
        return $allClasses->where('id', '>', $currentClass->id)->sortBy('id')->first();
    }

    /**
     * Check if a class is the highest/terminal class
     */
    public static function isTerminalClass(MyClass $currentClass, $allClasses): bool
    {
        if ($currentClass->pipeline_order !== null) {
            $maxOrder = $allClasses->max('pipeline_order');
            return $currentClass->pipeline_order >= $maxOrder;
        }

        return $allClasses->max('id') == $currentClass->id;
    }

    /**
     * Initialize progression pipeline order for existing classes
     */
    public static function setupDefaultPipeline($schoolId = null): void
    {
        $classesQuery = MyClass::query();
        if ($schoolId) {
            $classesQuery->where('school_id', $schoolId);
        }
        $classes = $classesQuery->orderBy('id')->get();

        $order = 1;
        $prevClass = null;

        foreach ($classes as $c) {
            $c->pipeline_order = $order++;
            $c->save();

            if ($prevClass) {
                $prevClass->next_class_id = $c->id;
                $prevClass->save();
            }
            $prevClass = $c;
        }
    }

    /**
     * Re-Evaluate Compartment / Supplementary Re-Exam Candidate
     */
    public static function resolveCompartmentReExam($studentRecordId, float $score, $authorizedBy): array
    {
        return DB::transaction(function () use ($studentRecordId, $score, $authorizedBy) {
            $sr = StudentRecord::with('my_class')->findOrFail($studentRecordId);
            $origClassId = $sr->my_class_id;
            $origSectionId = $sr->section_id;
            $classes = self::orderedClassesForSchool($sr->school_id);
            $nextClass = self::resolveNextClass($sr->my_class, $classes);

            $curSession = Qs::getCurrentSession();
            $nextSession = Qs::getNextSession();
            $passed = $score >= 33.0;

            if ($passed && $nextClass) {
                $targetSection = Section::where('my_class_id', $nextClass->id)->first();
                $sr->update([
                    'my_class_id' => $nextClass->id,
                    'section_id' => $targetSection ? $targetSection->id : $origSectionId,
                    'session' => $nextSession,
                    'promotion_status' => 'promoted_compartment',
                    'compartment_score' => $score,
                ]);

                Promotion::create([
                    'student_id' => $sr->user_id,
                    'from_class' => $origClassId,
                    'from_section' => $origSectionId,
                    'to_class' => $nextClass->id,
                    'to_section' => $targetSection ? $targetSection->id : $origSectionId,
                    'grad' => 0,
                    'from_session' => $curSession,
                    'to_session' => $nextSession,
                    'status' => 'P',
                    'promotion_type' => 'compartment_passed',
                    'promotion_code' => 'COMP-' . strtoupper(Str::random(8)),
                    'certificate_issued_at' => now(),
                    'authorized_by' => $authorizedBy,
                    'school_id' => $sr->school_id ?: 1,
                ]);

                return ['passed' => true, 'target_class' => $nextClass, 'score' => $score];
            } else {
                $sr->update([
                    'session' => $nextSession,
                    'promotion_status' => 'retained_compartment_failed',
                    'compartment_score' => $score,
                ]);
                return ['passed' => false, 'score' => $score];
            }
        });
    }

    /**
     * Smart Section Auto-Balancing (Academic Parity & Gender Ratio)
     */
    public static function balanceClassSections($classId, $strategy = 'academic_parity', $maxCapacity = 35): array
    {
        $myClass = MyClass::with('sections')->findOrFail($classId);
        $sections = $myClass->sections;
        if ($sections->isEmpty()) {
            throw new Exception("No sections exist for class {$myClass->name}.");
        }

        $students = self::activeStudentsQuery($myClass->school_id)
            ->where('my_class_id', $classId)
            ->with(['user'])
            ->get();

        $secCount = $sections->count();
        if ($strategy === 'gender') {
            $males = $students->filter(fn ($s) => $s->user && $s->user->gender === 'Male')->values();
            $females = $students->filter(fn ($s) => $s->user && $s->user->gender === 'Female')->values();
            $others = $students->reject(fn ($s) => in_array($s->user?->gender, ['Male', 'Female']))->values();

            $assignGroup = static function (Collection $group, int $startIdx = 0) use ($sections, $secCount): int {
                $idx = $startIdx;
                foreach ($group as $student) {
                    $student->update(['section_id' => $sections[$idx % $secCount]->id]);
                    $idx++;
                }
                return $idx;
            };

            $assignGroup($males);
            $femaleIdx = $assignGroup($females);
            $assignGroup($others, $femaleIdx);
        } else {
            $curSession = Qs::getCurrentSession();
            $ranked = $students->map(function ($s) use ($curSession) {
                $avg = (float) (Mark::where('student_id', $s->user_id)->where('year', $curSession)->avg('tex1') ?? 0.0);
                return ['record' => $s, 'avg' => $avg];
            })->sortByDesc('avg')->values();

            foreach ($ranked as $i => $item) {
                $targetSec = $sections[$i % $secCount];
                StudentRecord::where('id', $item['record']->id)->update(['section_id' => $targetSec->id]);
            }
        }

        $census = [];
        foreach ($sections as $sec) {
            $census[$sec->name] = StudentRecord::where('section_id', $sec->id)->count();
        }

        return [
            'success' => true,
            'class_name' => $myClass->name,
            'total_students' => $students->count(),
            'sections' => $census,
            'strategy' => $strategy,
        ];
    }

    /**
     * Academic Grade Distribution & Bell Curve Analytics
     */
    public static function getAcademicModerationRadar($examId = null, $schoolId = null): array
    {
        $curSession = Qs::getCurrentSession();
        $exam = $examId ? Exam::find($examId) : Exam::where('year', $curSession)->latest()->first();

        $query = Mark::with(['subject', 'my_class'])->where('year', $curSession);
        if ($exam) {
            $query->where('exam_id', $exam->id);
        }
        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

        $allMarks = $query->get();
        $grouped = $allMarks->groupBy('subject_id');

        $radar = [];
        foreach ($grouped as $subId => $marks) {
            $first = $marks->first();
            $subName = $first && $first->subject ? $first->subject->name : 'Subject #'.$subId;
            $className = $first && $first->my_class ? $first->my_class->name : 'General';
            $teacherName = $first && $first->subject && $first->subject->teacher ? $first->subject->teacher->name : 'Faculty Desk';

            $total = $marks->count();
            if ($total == 0) continue;

            $scoreFn = fn($m) => $m->tex1 !== null
                ? (float) $m->tex1
                : (($m->tca !== null || $m->exm !== null) ? (float) (($m->tca ?? 0) + ($m->exm ?? 0)) : null);
            $scoredMarks = $marks->filter(fn($m) => $scoreFn($m) !== null);
            $scoredTotal = $scoredMarks->count();
            $avg = $scoredTotal > 0 ? round($scoredMarks->avg($scoreFn), 1) : 0.0;
            $distinctions = $scoredMarks->filter(fn($m) => $scoreFn($m) >= 80)->count();
            $failures = $scoredMarks->filter(fn($m) => $scoreFn($m) < 33)->count();

            $distinctionRate = round(($distinctions / $total) * 100, 1);
            $failureRate = round(($failures / $total) * 100, 1);

            $status = 'normal';
            $alert = null;
            if ($distinctionRate >= 70 && $total >= 5) {
                $status = 'grade_inflation';
                $alert = 'Potential Grade Inflation: Anomaly detected with ' . $distinctionRate . '% distinctions.';
            } elseif ($failureRate >= 40 && $total >= 5) {
                $status = 'high_failure';
                $alert = 'Critical Deficit: High failure rate of ' . $failureRate . '%. Moderation review suggested.';
            }

            $radar[] = [
                'subject_id' => $subId,
                'subject_name' => $subName,
                'class_name' => $className,
                'teacher_name' => $teacherName,
                'total_candidates' => $total,
                'average_score' => $avg,
                'distinction_rate' => $distinctionRate,
                'failure_rate' => $failureRate,
                'status' => $status,
                'alert' => $alert,
            ];
        }

        return [
            'exam' => $exam,
            'session' => $curSession,
            'subjects' => $radar,
            'inflation_count' => count(array_filter($radar, fn($r) => $r['status'] === 'grade_inflation')),
            'deficit_count' => count(array_filter($radar, fn($r) => $r['status'] === 'high_failure')),
        ];
    }

    /**
     * Apply Moderation Scaling Factor across subject marks
     */
    public static function applyModerationScaling($examId, $subjectId, float $scalingFactor, $authorizedBy): int
    {
        if (Mk::examIsLocked()) {
            throw new RuntimeException('Examination window is locked. Moderation scaling cannot alter locked results.');
        }

        $exam = Exam::findOrFail($examId);
        $texCol = 'tex' . ($exam->term ? (int) $exam->term : 1);

        $marks = Mark::when($exam->school_id, fn ($q) => $q->where('school_id', $exam->school_id))
            ->where('exam_id', $examId)
            ->where('subject_id', $subjectId)
            ->get();
        $updated = 0;
        foreach ($marks as $m) {
            if (TermResultRelease::withoutGlobalScopes()
                ->where('school_id', $m->school_id)
                ->where('exam_id', $examId)
                ->where('is_released', true)
                ->exists()) {
                throw new RuntimeException('Cannot apply moderation scaling after results have been released to parents/students.');
            }
            $targetCol = ($m->$texCol !== null) ? $texCol : ($m->tex1 !== null ? 'tex1' : $texCol);
            $baseTotal = $m->$targetCol ?? $m->exm;
            if ($baseTotal === null) {
                continue;
            }
            $newScore = max(0, min(100, (float) $baseTotal + $scalingFactor));
            $m->$targetCol = $newScore;
            if ($targetCol !== $texCol) {
                $m->$texCol = $newScore;
            }
            if ($m->exm !== null) {
                $m->exm = max(0, min(60, (float) $m->exm + ($scalingFactor * 0.6)));
            }
            $m->save();
            $updated++;
        }
        return $updated;
    }

    /**
     * One-Click Annual Fee Schedule Rollover for Promoted Batches
     */
    public static function executeFeeRollover($schoolId = null, $session = null): array
    {
        $targetSession = $session ?: Qs::getNextSession();
        $curSession = Qs::getCurrentSession();
        $promotedStudents = self::activeStudentsQuery($schoolId, $targetSession, true)->get();

        $invoicesCreated = 0;
        $arrearsInvoicesCreated = 0;
        $totalArrearsCarried = 0.0;

        foreach ($promotedStudents as $sr) {
            $sid = $sr->school_id ?: ($schoolId ?: 1);
            $payments = Payment::withoutGlobalScopes()
                ->where('school_id', $sid)
                ->where('my_class_id', $sr->my_class_id)
                ->where('year', $targetSession)
                ->get();

            if ($payments->isEmpty()) {
                $prevPayments = Payment::withoutGlobalScopes()
                    ->where('school_id', $sid)
                    ->where('my_class_id', $sr->my_class_id)
                    ->where('year', $curSession)
                    ->get();
                foreach ($prevPayments as $pp) {
                    $newP = Payment::firstOrCreate(
                        ['school_id' => $sid, 'title' => $pp->title, 'my_class_id' => $sr->my_class_id, 'year' => $targetSession],
                        [
                            'amount' => $pp->amount,
                            'ref_no' => 'PAY/' . date('Y') . '/' . strtoupper(Str::random(6)),
                            'description' => 'Annual Rollover: ' . $pp->description,
                            'school_id' => $sid,
                        ]
                    );
                    $payments->push($newP);
                }
            }

            foreach ($payments as $pay) {
                $exists = PaymentRecord::where('student_id', $sr->user_id)
                    ->where('payment_id', $pay->id)
                    ->where('year', $targetSession)
                    ->exists();

                if (!$exists) {
                    PaymentRecord::create([
                        'student_id' => $sr->user_id,
                        'payment_id' => $pay->id,
                        'amt_paid' => 0,
                        'balance' => $pay->amount,
                        'paid' => false,
                        'year' => $targetSession,
                        'ref_no' => 'REC/' . date('Y') . '/' . strtoupper(Str::random(6)),
                        'status' => 'pending',
                        'school_id' => $sid,
                    ]);
                    $invoicesCreated++;
                }
            }

            // Academic Rollover Arrears Carry-Forward: Consolidate unpaid balances into official ARR/ line item
            $pastArrears = (float) PaymentRecord::withoutGlobalScopes()
                ->where('school_id', $sid)
                ->where('student_id', $sr->user_id)
                ->where('year', '!=', $targetSession)
                ->where('balance', '>', 0)
                ->sum('balance');

            if ($pastArrears > 0) {
                $arrearsPayment = Payment::withoutGlobalScopes()->firstOrCreate(
                    [
                        'title' => 'Outstanding Arrears (B/F)',
                        'year' => $targetSession,
                        'school_id' => $sid,
                    ],
                    [
                        'amount' => 0,
                        'ref_no' => 'PAY/' . date('Y') . '/ARR-' . strtoupper(Str::random(4)),
                        'description' => 'Brought forward unpaid fees from previous academic sessions',
                    ]
                );

                $arrearsRecord = PaymentRecord::withoutGlobalScopes()
                    ->where('student_id', $sr->user_id)
                    ->where('payment_id', $arrearsPayment->id)
                    ->where('year', $targetSession)
                    ->first();

                if (!$arrearsRecord) {
                    $arrearsRecord = PaymentRecord::create([
                        'student_id' => $sr->user_id,
                        'payment_id' => $arrearsPayment->id,
                        'amt_paid' => 0,
                        'balance' => $pastArrears,
                        'paid' => false,
                        'year' => $targetSession,
                        'ref_no' => 'ARR/' . date('Y') . '/' . strtoupper(Str::random(6)),
                        'status' => 'pending',
                        'school_id' => $sid,
                    ]);
                    $arrearsInvoicesCreated++;
                    $totalArrearsCarried += (float) $pastArrears;

                    if (class_exists(FeeAuditLog::class)) {
                        try {
                            FeeAuditLog::create([
                                'school_id' => $sid,
                                'user_id' => Auth::id() ?: $sr->user_id,
                                'payment_record_id' => $arrearsRecord->id,
                                'action' => 'arrears_carried_forward',
                                'amount' => $pastArrears,
                                'details' => "Automated Academic Rollover: ₹{$pastArrears} unpaid arrears brought forward to session {$targetSession}",
                            ]);
                        } catch (Throwable $e) {
                            Log::warning('AutoPromotionService arrears FeeAuditLog creation failed: ' . $e->getMessage());
                        }
                    }
                } else {
                    $updatedArrearsBal = max(0.0, (float) $pastArrears - (float) $arrearsRecord->amt_paid);
                    $arrearsRecord->update([
                        'balance' => $updatedArrearsBal,
                        'paid' => $updatedArrearsBal <= 0,
                        'status' => $updatedArrearsBal <= 0 ? 'paid' : ((float) $arrearsRecord->amt_paid > 0 ? 'partial' : 'pending'),
                    ]);
                    $arrearsInvoicesCreated++;
                    $totalArrearsCarried += (float) $updatedArrearsBal;
                }
            }
        }

        return [
            'success' => true,
            'session' => $targetSession,
            'students_evaluated' => $promotedStudents->count(),
            'invoices_created' => $invoicesCreated,
            'arrears_invoices_created' => $arrearsInvoicesCreated,
            'total_arrears_carried' => (float) $totalArrearsCarried,
        ];
    }

    /**
     * Multi-Year Cumulative Transcript Studio
     */
    public static function buildCumulativeTranscript($studentId): array
    {
        $student = StudentRecord::with(['user', 'my_class', 'section'])
            ->where(function ($q) use ($studentId) {
                $q->where('id', $studentId)->orWhere('user_id', $studentId);
            })
            ->firstOrFail();

        $promotions = Promotion::where('student_id', $student->user_id)
            ->with(['fc', 'tc'])
            ->orderBy('created_at')
            ->get();

        $allMarks = Mark::where('student_id', $student->user_id)
            ->with(['subject', 'my_class', 'exam'])
            ->get();

        $sessions = $allMarks->pluck('year')->merge($promotions->pluck('from_session'))->unique()->filter()->values();

        $history = [];
        $grandTotalEarned = 0;
        $grandTotalSubjects = 0;

        foreach ($sessions as $sess) {
            $sessMarks = $allMarks->where('year', $sess);
            $promo = $promotions->firstWhere('from_session', $sess);
            $className = $promo && $promo->fc ? $promo->fc->name : ($sessMarks->first()?->my_class?->name ?? 'Standard Grade');

            $totalScore = 0;
            $count = $sessMarks->count();
            $subjectsRoster = [];

            foreach ($sessMarks as $m) {
                $score = $m->tex1 !== null
                    ? floatval($m->tex1)
                    : (($m->tca !== null || $m->exm !== null) ? floatval(($m->tca ?? 0) + ($m->exm ?? 0)) : 0.0);
                $totalScore += $score;
                $subjectsRoster[] = [
                    'subject' => $m->subject ? $m->subject->name : 'Subject',
                    'score' => $score,
                    'grade' => match (true) {
                        $score >= 80 => 'A',
                        $score >= 65 => 'B',
                        $score >= 50 => 'C',
                        $score >= 33 => 'D',
                        default => 'F',
                    },
                ];
            }

            $avg = $count > 0 ? round($totalScore / $count, 1) : 0.0;
            if ($count > 0) {
                $grandTotalEarned += $totalScore;
                $grandTotalSubjects += $count;
            }

            $statusText = $promo ? ($promo->status === 'P' ? 'Promoted' : ($promo->status === 'G' ? 'Graduated' : 'Retained')) : 'Completed';

            $history[] = [
                'session' => $sess,
                'class_name' => $className,
                'average' => $avg,
                'subjects_count' => $count,
                'subjects' => $subjectsRoster,
                'status' => $statusText,
                'promotion_type' => $promo ? $promo->promotion_type : 'regular',
            ];
        }

        $cumulativeGpa = $grandTotalSubjects > 0 ? round(($grandTotalEarned / $grandTotalSubjects) / 25, 2) : 0.0;
        $cumulativeAvg = $grandTotalSubjects > 0 ? round($grandTotalEarned / $grandTotalSubjects, 1) : 0.0;

        return [
            'student' => $student,
            'sessions_count' => count($history),
            'history' => $history,
            'cumulative_average' => $cumulativeAvg,
            'cumulative_gpa' => $cumulativeGpa,
            'verification_code' => 'TRANS-' . strtoupper(substr(hash('sha256', $student->adm_no . 'TRANSCRIPT'), 0, 10)),
        ];
    }

    /**
     * Retrieve Digital Annual Advancement Certificate Payload
     */
    public static function getPromotionCertificate($codeOrId, bool $allowNumericLookup = true): array
    {
        $promoQuery = static fn () => Promotion::withoutGlobalScope(SchoolScope::class)->with(['student', 'fc', 'tc', 'authorizer']);

        $promo = ($allowNumericLookup && is_numeric($codeOrId))
            ? $promoQuery()->find($codeOrId)
            : $promoQuery()->where('promotion_code', $codeOrId)->first();

        if (!$promo && $allowNumericLookup) {
            $student = StudentRecord::withoutGlobalScope(SchoolScope::class)
                ->with(['user', 'my_class', 'section'])
                ->where(function ($q) use ($codeOrId) {
                    $q->where('id', $codeOrId)->orWhere('user_id', $codeOrId);
                })
                ->first();
            if ($student) {
                $promo = $promoQuery()->where('student_id', $student->user_id)->latest()->first();
            }
        }

        if (!$promo) {
            throw new Exception('Promotion Certificate record not found.');
        }

        $studentUser = $promo->student;
        $fromClass = $promo->fc ? $promo->fc->name : 'Previous Grade';
        $toClass = $promo->tc ? $promo->tc->name : ($promo->grad ? 'Graduated (Alumni)' : 'Advanced Grade');

        return [
            'promotion' => $promo,
            'code' => $promo->promotion_code ?: ('PROM-' . strtoupper(substr(hash('sha256', $promo->id . 'SEAL'), 0, 8))),
            'student_name' => $studentUser ? $studentUser->name : 'Scholar',
            'adm_no' => $studentUser && $studentUser->student_record ? $studentUser->student_record->adm_no : 'N/A',
            'from_class' => $fromClass,
            'to_class' => $toClass,
            'from_session' => $promo->from_session,
            'to_session' => $promo->to_session,
            'status' => $promo->status === 'P' ? 'OFFICIALLY PROMOTED' : ($promo->grad ? 'GRADUATED WITH DISTINCTION' : 'RETAINED'),
            'promotion_type' => $promo->promotion_type,
            'grace_reason' => $promo->grace_reason,
            'issued_at' => $promo->certificate_issued_at ? Carbon::parse($promo->certificate_issued_at)->format('d F Y') : now()->format('d F Y'),
            'gold_seal_hash' => strtoupper(substr(hash('sha256', $promo->id . $fromClass . $toClass), 0, 16)),
        ];
    }

    private static function orderedClassesForSchool($schoolId = null, bool $withSections = false): Collection
    {
        return MyClass::when($withSections, fn ($q) => $q->with('sections'))
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->orderBy('pipeline_order')
            ->orderBy('id')
            ->get();
    }

    private static function activeStudentsQuery($schoolId = null, ?string $session = null, bool $withoutGlobalScopes = false): Builder
    {
        $query = $withoutGlobalScopes ? StudentRecord::withoutGlobalScopes() : StudentRecord::query();

        return $query
            ->when($session !== null, fn ($q) => $q->where('session', $session))
            ->where('grad', 0)
            ->where(function ($q) {
                $q->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            })
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId));
    }

    private static function recordAutoPromotion(
        StudentRecord $sr,
        array $recordUpdate,
        $toClassId,
        $toSectionId,
        int $grad,
        string $status,
        $curSession,
        $nextSession,
        $authorizedBy,
        $schoolId
    ): void {
        $oldClass = $sr->my_class_id;
        $oldSection = $sr->section_id;
        $sr->update($recordUpdate);

        Promotion::create([
            'student_id' => $sr->user_id,
            'from_class' => $oldClass,
            'from_section' => $oldSection,
            'to_class' => $toClassId,
            'to_section' => $toSectionId,
            'grad' => $grad,
            'from_session' => $curSession,
            'to_session' => $nextSession,
            'status' => $status,
            'promotion_type' => 'auto_final_exam',
            'authorized_by' => $authorizedBy,
            'school_id' => $sr->school_id ?: ($schoolId ?: 1),
        ]);
    }
}
