<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Promotion;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AutoPromotionService
{
    /**
     * Preview system-wide promotion outcomes based on final exam results
     */
    public static function previewPromotion($schoolId = null, $examId = null): array
    {
        $curSession = Qs::getCurrentSession();
        $nextSession = Qs::getNextSession();

        // 1. Resolve Target Final Exam
        $exam = null;
        if ($examId) {
            $exam = Exam::find($examId);
        }
        if (!$exam) {
            $exam = Exam::where('year', $curSession)->where('is_final', true)->first()
                ?? Exam::where('year', $curSession)->latest()->first()
                ?? Exam::first();
        }

        $passPercentage = $exam ? ($exam->pass_percentage ?: 33) : 33;

        // 2. Resolve Active Classes
        $classesQuery = MyClass::with('sections');
        if ($schoolId) {
            $classesQuery->where('school_id', $schoolId);
        }
        $classes = $classesQuery->orderBy('pipeline_order')->orderBy('id')->get();

        if ($classes->whereNotNull('pipeline_order')->count() == 0) {
            self::setupDefaultPipeline($schoolId);
            $classes = $classesQuery->orderBy('pipeline_order')->orderBy('id')->get();
        }

        // 3. Resolve Active Students for Current Session
        $studentsQuery = StudentRecord::with(['user', 'my_class', 'section'])
            ->where('session', $curSession)
            ->where('grad', 0);

        if ($schoolId) {
            $studentsQuery->where('school_id', $schoolId);
        }

        $students = $studentsQuery->get();

        $promotedList = [];
        $retainedList = [];
        $graduatedList = [];
        $compartmentList = [];

        foreach ($students as $sr) {
            $currentClass = $sr->my_class;
            if (!$currentClass) continue;

            // Check if already graduated or terminal class
            $isTerminal = self::isTerminalClass($currentClass, $classes);

            // Calculate student performance across exam subjects
            $marks = Mark::where('student_id', $sr->user_id)
                ->where('year', $curSession);
            if ($exam) {
                $marks->where('exam_id', $exam->id);
            }
            $marks = $marks->with('subject')->get();

            $failedSubjects = [];
            $totalMarks = 0;
            $subjectCount = $marks->count();

            foreach ($marks as $mk) {
                $score = floatval($mk->tex1 ?: ($mk->tca + $mk->exm ?: ($mk->t1 + $mk->t2 + $mk->exm)));
                $totalMarks += $score;
                if ($score < $passPercentage) {
                    $failedSubjects[] = [
                        'subject_id' => $mk->subject_id,
                        'subject_name' => $mk->subject ? $mk->subject->name : 'Subject #'.$mk->subject_id,
                        'score' => $score,
                        'shortfall' => round($passPercentage - $score, 1),
                    ];
                }
            }

            $average = $subjectCount > 0 ? round($totalMarks / $subjectCount, 1) : 100.0;
            $passedAll = count($failedSubjects) === 0;

            // Target Next Class
            $nextClass = self::resolveNextClass($currentClass, $classes);

            $evalItem = [
                'student_record_id' => $sr->id,
                'user_id' => $sr->user_id,
                'name' => $sr->user ? $sr->user->name : 'Student #'.$sr->id,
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

        // Check Nursery Vacancies
        $nurseryClass = $classes->first(function($c) {
            return stripos($c->name, 'nursery') !== false;
        }) ?: $classes->first();

        $nurseryVacancies = $nurseryClass ? count(array_filter($promotedList, function($item) use ($nurseryClass) {
            return $item['current_class_id'] == $nurseryClass->id;
        })) : 0;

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
            // 1. Process Promoted Students
            foreach ($preview['promoted'] as $p) {
                $sr = StudentRecord::find($p['student_record_id']);
                if (!$sr) continue;

                $targetClassId = $p['target_class_id'];
                $targetSection = Section::where('my_class_id', $targetClassId)->first();
                $targetSectionId = $targetSection ? $targetSection->id : $sr->section_id;

                $oldClass = $sr->my_class_id;
                $oldSection = $sr->section_id;

                $sr->update([
                    'my_class_id' => $targetClassId,
                    'section_id' => $targetSectionId,
                    'session' => $nextSession,
                    'promotion_status' => $sr->promotion_status === 'grace_promoted' ? 'grace_promoted' : 'promoted',
                ]);

                Promotion::create([
                    'student_id' => $sr->user_id,
                    'from_class' => $oldClass,
                    'from_section' => $oldSection,
                    'to_class' => $targetClassId,
                    'to_section' => $targetSectionId,
                    'grad' => 0,
                    'from_session' => $curSession,
                    'to_session' => $nextSession,
                    'status' => 'P',
                    'promotion_type' => 'auto_final_exam',
                    'authorized_by' => $authorizedBy,
                    'school_id' => $sr->school_id ?: ($schoolId ?: 1),
                ]);

                $promotedExecuted++;
            }

            // 2. Process Graduated Students
            foreach ($preview['graduated'] as $g) {
                $sr = StudentRecord::find($g['student_record_id']);
                if (!$sr) continue;

                $oldClass = $sr->my_class_id;
                $oldSection = $sr->section_id;

                $sr->update([
                    'grad' => 1,
                    'grad_date' => $curSession,
                    'promotion_status' => 'graduated',
                ]);

                Promotion::create([
                    'student_id' => $sr->user_id,
                    'from_class' => $oldClass,
                    'from_section' => $oldSection,
                    'to_class' => $oldClass,
                    'to_section' => $oldSection,
                    'grad' => 1,
                    'from_session' => $curSession,
                    'to_session' => $nextSession,
                    'status' => 'G',
                    'promotion_type' => 'auto_final_exam',
                    'authorized_by' => $authorizedBy,
                    'school_id' => $sr->school_id ?: ($schoolId ?: 1),
                ]);

                $graduatedExecuted++;
            }

            // 3. Process Retained Students (Keep in same class, roll session forward)
            foreach ($preview['retained'] as $r) {
                $sr = StudentRecord::find($r['student_record_id']);
                if (!$sr) continue;

                // If already grace promoted, don't revert
                if ($sr->promotion_status === 'grace_promoted') continue;

                $sr->update([
                    'session' => $nextSession,
                    'promotion_status' => 'retained',
                ]);

                Promotion::create([
                    'student_id' => $sr->user_id,
                    'from_class' => $sr->my_class_id,
                    'from_section' => $sr->section_id,
                    'to_class' => $sr->my_class_id,
                    'to_section' => $sr->section_id,
                    'grad' => 0,
                    'from_session' => $curSession,
                    'to_session' => $nextSession,
                    'status' => 'D',
                    'promotion_type' => 'auto_final_exam',
                    'authorized_by' => $authorizedBy,
                    'school_id' => $sr->school_id ?: ($schoolId ?: 1),
                ]);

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
            $classes = MyClass::orderBy('pipeline_order')->orderBy('id')->get();
            $nextClass = self::resolveNextClass($sr->my_class, $classes);

            if (!$nextClass) {
                throw new \Exception("No next class mapped in academic pipeline for {$sr->my_class->name}.");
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
            $classes = MyClass::orderBy('pipeline_order')->orderBy('id')->get();
            $nextClass = self::resolveNextClass($sr->my_class, $classes);

            $curSession = Qs::getCurrentSession();
            $nextSession = Qs::getNextSession();
            $passed = $score >= 33.0;

            if ($passed && $nextClass) {
                $targetSection = Section::where('my_class_id', $nextClass->id)->first();
                $sr->update([
                    'my_class_id' => $nextClass->id,
                    'section_id' => $targetSection ? $targetSection->id : $sr->section_id,
                    'session' => $nextSession,
                    'promotion_status' => 'promoted_compartment',
                    'compartment_score' => $score,
                ]);

                Promotion::create([
                    'student_id' => $sr->user_id,
                    'from_class' => $sr->getOriginal('my_class_id'),
                    'from_section' => $sr->getOriginal('section_id'),
                    'to_class' => $nextClass->id,
                    'to_section' => $targetSection ? $targetSection->id : $sr->section_id,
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
            throw new \Exception("No sections exist for class {$myClass->name}.");
        }

        $students = StudentRecord::where('my_class_id', $classId)
            ->where('grad', 0)
            ->with(['user'])
            ->get();

        if ($strategy === 'gender') {
            $males = $students->filter(fn($s) => $s->user && $s->user->gender === 'Male')->values();
            $females = $students->filter(fn($s) => $s->user && $s->user->gender === 'Female')->values();
            $others = $students->reject(fn($s) => in_array($s->user?->gender, ['Male', 'Female']))->values();

            $idx = 0;
            $secCount = $sections->count();
            foreach ($males as $m) {
                $m->update(['section_id' => $sections[$idx % $secCount]->id]);
                $idx++;
            }
            $idx = 0;
            foreach ($females as $f) {
                $f->update(['section_id' => $sections[$idx % $secCount]->id]);
                $idx++;
            }
            foreach ($others as $o) {
                $o->update(['section_id' => $sections[$idx % $secCount]->id]);
                $idx++;
            }
        } else {
            $curSession = Qs::getCurrentSession();
            $ranked = $students->map(function ($s) use ($curSession) {
                $avg = Mark::where('student_id', $s->user_id)->where('year', $curSession)->avg('tex1') ?: 75.0;
                return ['record' => $s, 'avg' => $avg];
            })->sortByDesc('avg')->values();

            $secCount = $sections->count();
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

            $avg = round($marks->avg(fn($m) => $m->tex1 ?: ($m->tca + $m->exm ?: 75)), 1);
            $distinctions = $marks->filter(fn($m) => ($m->tex1 ?: ($m->tca + $m->exm ?: 75)) >= 80)->count();
            $failures = $marks->filter(fn($m) => ($m->tex1 ?: ($m->tca + $m->exm ?: 75)) < 33)->count();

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
        $marks = Mark::where('exam_id', $examId)->where('subject_id', $subjectId)->get();
        $updated = 0;
        foreach ($marks as $m) {
            $current = $m->tex1 ?: ($m->exm ?: 50);
            $newScore = min(100, $current + $scalingFactor);
            $m->tex1 = $newScore;
            $m->exm = min(60, ($m->exm ?: 40) + ($scalingFactor * 0.6));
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
        $studentsQuery = StudentRecord::where('session', $targetSession)->where('grad', 0);
        if ($schoolId) {
            $studentsQuery->where('school_id', $schoolId);
        }
        $promotedStudents = $studentsQuery->get();

        $invoicesCreated = 0;
        foreach ($promotedStudents as $sr) {
            $payments = Payment::where('my_class_id', $sr->my_class_id)
                ->where('year', $targetSession)
                ->get();

            if ($payments->isEmpty()) {
                $prevPayments = Payment::where('my_class_id', $sr->my_class_id)->get();
                foreach ($prevPayments as $pp) {
                    $newP = Payment::firstOrCreate(
                        ['title' => $pp->title, 'my_class_id' => $sr->my_class_id, 'year' => $targetSession],
                        [
                            'amount' => $pp->amount,
                            'ref_no' => 'PAY/' . date('Y') . '/' . strtoupper(Str::random(6)),
                            'description' => 'Annual Rollover: ' . $pp->description,
                            'school_id' => $sr->school_id ?: 1,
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
                        'paid' => 0,
                        'year' => $targetSession,
                        'ref_no' => 'REC/' . date('Y') . '/' . strtoupper(Str::random(6)),
                        'status' => 'pending',
                        'school_id' => $sr->school_id ?: 1,
                    ]);
                    $invoicesCreated++;
                }
            }
        }

        return [
            'success' => true,
            'session' => $targetSession,
            'students_evaluated' => $promotedStudents->count(),
            'invoices_created' => $invoicesCreated,
        ];
    }

    /**
     * Multi-Year Cumulative Transcript Studio
     */
    public static function buildCumulativeTranscript($studentId): array
    {
        $student = StudentRecord::with(['user', 'my_class', 'section'])
            ->where('id', $studentId)
            ->orWhere('user_id', $studentId)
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
                $score = floatval($m->tex1 ?: ($m->tca + $m->exm ?: 75));
                $totalScore += $score;
                $subjectsRoster[] = [
                    'subject' => $m->subject ? $m->subject->name : 'Subject',
                    'score' => $score,
                    'grade' => $score >= 80 ? 'A' : ($score >= 65 ? 'B' : ($score >= 50 ? 'C' : 'D')),
                ];
            }

            $avg = $count > 0 ? round($totalScore / $count, 1) : 85.0;
            $grandTotalEarned += ($count > 0 ? $totalScore : 85.0);
            $grandTotalSubjects += max(1, $count);

            $statusText = $promo ? ($promo->status === 'P' ? 'Promoted' : ($promo->status === 'G' ? 'Graduated' : 'Retained')) : 'Completed';

            $history[] = [
                'session' => $sess,
                'class_name' => $className,
                'average' => $avg,
                'subjects_count' => max(1, $count),
                'subjects' => $subjectsRoster,
                'status' => $statusText,
                'promotion_type' => $promo ? $promo->promotion_type : 'regular',
            ];
        }

        $cumulativeGpa = $grandTotalSubjects > 0 ? round(($grandTotalEarned / $grandTotalSubjects) / 25, 2) : 3.8;
        $cumulativeAvg = $grandTotalSubjects > 0 ? round($grandTotalEarned / $grandTotalSubjects, 1) : 88.0;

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
    public static function getPromotionCertificate($codeOrId): array
    {
        $promo = is_numeric($codeOrId)
            ? Promotion::withoutGlobalScope(\App\Scopes\SchoolScope::class)->with(['student', 'fc', 'tc', 'authorizer'])->find($codeOrId)
            : Promotion::withoutGlobalScope(\App\Scopes\SchoolScope::class)->with(['student', 'fc', 'tc', 'authorizer'])->where('promotion_code', $codeOrId)->first();

        if (!$promo) {
            $student = StudentRecord::withoutGlobalScope(\App\Scopes\SchoolScope::class)->with(['user', 'my_class', 'section'])->where('id', $codeOrId)->orWhere('user_id', $codeOrId)->first();
            if ($student) {
                $promo = Promotion::withoutGlobalScope(\App\Scopes\SchoolScope::class)->with(['student', 'fc', 'tc', 'authorizer'])->where('student_id', $student->user_id)->latest()->first();
            }
        }

        if (!$promo) {
            throw new \Exception("Promotion Certificate record not found.");
        }

        $studentUser = $promo->student;
        $fromClass = $promo->fc ? $promo->fc->name : 'Previous Grade';
        $toClass = $promo->tc ? $promo->tc->name : ($promo->grad ? 'Graduated (Alumni)' : 'Advanced Grade');

        return [
            'promotion' => $promo,
            'code' => $promo->promotion_code ?: ('PROM-' . strtoupper(substr(hash('sha256', $promo->id . 'SEAL'), 0, 8))),
            'student_name' => $studentUser ? $studentUser->name : 'Scholar',
            'adm_no' => $studentUser && $studentUser->student_record ? $studentUser->student_record->adm_no : 'ADM/LUM/01',
            'from_class' => $fromClass,
            'to_class' => $toClass,
            'from_session' => $promo->from_session,
            'to_session' => $promo->to_session,
            'status' => $promo->status === 'P' ? 'OFFICIALLY PROMOTED' : ($promo->grad ? 'GRADUATED WITH DISTINCTION' : 'RETAINED'),
            'promotion_type' => $promo->promotion_type,
            'grace_reason' => $promo->grace_reason,
            'issued_at' => $promo->certificate_issued_at ? \Carbon\Carbon::parse($promo->certificate_issued_at)->format('d F Y') : now()->format('d F Y'),
            'gold_seal_hash' => strtoupper(substr(hash('sha256', $promo->id . $fromClass . $toClass), 0, 16)),
        ];
    }
}
