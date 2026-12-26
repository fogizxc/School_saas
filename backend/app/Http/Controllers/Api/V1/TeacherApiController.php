<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Mk;
use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AttendanceExcuse;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\TermResultRelease;
use App\Models\TimeTableRecord;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TeacherApiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api', 'teacher']);
    }

    /**
     * GET /api/v1/teacher/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        $classes = MyClass::where('school_id', $schoolId)->with('sections')->get();
        $subjects = Subject::where('teacher_id', $user->id)->where('school_id', $schoolId)->get();
        $studentCount = $this->activeStudentsQuery($schoolId)->count();

        return response()->json([
            'ok'   => true,
            'data' => [
                'teacher'       => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ],
                'stats' => [
                    'classes_count'  => $classes->count(),
                    'subjects_count' => $subjects->count(),
                    'students_count' => $studentCount,
                ],
                'subjects' => $subjects,
                'classes'  => $classes,
            ],
        ]);
    }

    /**
     * GET /api/v1/teacher/classes
     */
    public function classes(Request $request): JsonResponse
    {
        $user = $request->user();
        $classes = MyClass::where('school_id', $user->school_id)
            ->with(['sections', 'subjects' => function ($q) use ($user) {
                $q->where('teacher_id', $user->id);
            }])
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $classes,
        ]);
    }

    /**
     * GET /api/v1/teacher/students
     */
    public function students(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolId = $user->school_id;
        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');

        $query = $this->activeStudentsQuery($schoolId)
            ->with(['user', 'my_class', 'section']);
        if ($classId) {
            $query->where('my_class_id', $classId);
        }
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }

        $students = $query->paginate(30);

        return response()->json([
            'ok'   => true,
            'data' => $students,
        ]);
    }

    /**
     * GET /api/v1/teacher/gradebook
     */
    public function gradebook(Request $request): JsonResponse
    {
        if ($invalid = $this->validateJson($request, [
            'class_id'   => 'required|integer',
            'section_id' => 'required|integer',
            'subject_id' => 'required|integer',
            'exam_id'    => 'required|integer',
        ])) {
            return $invalid;
        }

        $user = $request->user();
        $schoolId = $user->school_id;
        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $subjectId = $request->input('subject_id');
        $examId    = $request->input('exam_id');

        MyClass::where('id', $classId)->where('school_id', $schoolId)->firstOrFail();

        $students = $this->activeStudentsQuery($schoolId)
            ->where('my_class_id', $classId)
            ->where('section_id', $sectionId)
            ->with('user')
            ->get();

        $marks = Mark::where('my_class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('subject_id', $subjectId)
            ->where('exam_id', $examId)
            ->whereIn('student_id', $students->pluck('user_id'))
            ->get()
            ->keyBy('student_id');

        $rows = $students->map(function ($sr) use ($marks) {
            $mark = $marks->get($sr->user_id);
            return [
                'student_id' => $sr->user_id,
                'name'       => $sr->user->name,
                'adm_no'     => $sr->adm_no,
                't1'         => $mark ? $mark->t1 : 0, // CA1
                't2'         => $mark ? $mark->t2 : 0, // CA2
                'exm'        => $mark ? $mark->exm : 0, // Exam
                'tex1'       => $mark ? ($mark->t1 + $mark->t2 + $mark->exm) : 0, // Total
                'grade_id'   => $mark ? $mark->grade_id : null,
            ];
        });

        return response()->json([
            'ok'   => true,
            'data' => [
                'exam_locked' => Mk::examIsLocked(),
                'students'    => $rows,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/gradebook
     */
    public function saveGradebook(Request $request): JsonResponse
    {
        if (Mk::examIsLocked() && !Qs::userIsTeamSA()) {
            return response()->json([
                'ok'      => false,
                'message' => 'EXAMINATION SECURITY LOCK: Official examination marks for this term have been finalized and locked by the Principal.',
            ], 403);
        }

        if ($invalid = $this->validateJson($request, [
            'class_id'   => 'required|integer',
            'section_id' => 'required|integer',
            'subject_id' => 'required|integer',
            'exam_id'    => 'required|integer',
            'marks'      => 'required|array',
            'marks.*.student_id' => 'required|integer',
            'marks.*.t1'         => 'nullable|numeric|min:0|max:30',
            'marks.*.t2'         => 'nullable|numeric|min:0|max:30',
            'marks.*.exm'        => 'nullable|numeric|min:0|max:70',
        ], 'Boundary validation failure: ensure CA marks are 0-30 and Exam marks are 0-70.')) {
            return $invalid;
        }

        $user = $request->user();
        $schoolId = $user->school_id;
        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $subjectId = $request->input('subject_id');
        $examId    = $request->input('exam_id');
        $year      = Qs::getCurrentSession();

        MyClass::where('id', $classId)->where('school_id', $schoolId)->firstOrFail();
        Section::where('id', $sectionId)->where('my_class_id', $classId)->firstOrFail();
        $subject = Subject::where('id', $subjectId)->where('my_class_id', $classId)->firstOrFail();
        if ($user->user_type === 'teacher' && $subject->teacher_id && (int) $subject->teacher_id !== (int) $user->id) {
            return response()->json([
                'ok'      => false,
                'message' => 'SECURITY VIOLATION: You are not assigned to teach this subject.',
            ], 403);
        }
        $exam = Exam::where('id', $examId)->where('school_id', $schoolId)->firstOrFail();
        $isReleased = TermResultRelease::where('school_id', $schoolId)
            ->where('term', (int) ($exam->term ?: 1))
            ->where('is_released', true)
            ->exists();
        if ($isReleased && !Qs::userIsTeamSA()) {
            return response()->json([
                'ok'      => false,
                'message' => 'EXAMINATION SECURITY LOCK: Published term results cannot be edited after release.',
            ], 403);
        }

        $validStudentIds = StudentRecord::where('school_id', $schoolId)
            ->where('my_class_id', $classId)
            ->where('section_id', $sectionId)
            ->pluck('user_id')
            ->map(fn($id) => (int) $id)
            ->all();

        $termCol = 'tex' . min(3, max(1, (int) ($exam->term ?: 1)));

        DB::beginTransaction();
        try {
            foreach ($request->input('marks') as $m) {
                $studentId = (int) $m['student_id'];
                if (!in_array($studentId, $validStudentIds, true)) {
                    DB::rollBack();
                    return response()->json([
                        'ok'      => false,
                        'message' => "TENANT / ROSTER SECURITY VIOLATION: Student #{$studentId} is not enrolled in this class section.",
                    ], 403);
                }

                $t1  = floatval($m['t1'] ?? 0);
                $t2  = floatval($m['t2'] ?? 0);
                $exm = floatval($m['exm'] ?? 0);
                $total = $t1 + $t2 + $exm;
                if ($total > 100) {
                    DB::rollBack();
                    return response()->json([
                        'ok'      => false,
                        'message' => "Total mark ({$total}) cannot exceed 100 for student #{$studentId}.",
                    ], 422);
                }

                Mark::updateOrCreate(
                    [
                        'student_id'  => $studentId,
                        'my_class_id' => $classId,
                        'section_id'  => $sectionId,
                        'subject_id'  => $subjectId,
                        'exam_id'     => $examId,
                        'year'        => $year,
                    ],
                    [
                        't1'     => $t1,
                        't2'     => $t2,
                        'exm'    => $exm,
                        $termCol => $total,
                    ]
                );
            }
            DB::commit();

            return response()->json([
                'ok'      => true,
                'message' => 'Gradebook marks synchronized and verified successfully.',
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('TeacherApiController::saveGradebook failed: ' . $e->getMessage());
            return response()->json([
                'ok'      => false,
                'message' => 'Failed to record gradebook marks.',
            ], 500);
        }
    }

    /**
     * POST /api/v1/teacher/attendance
     */
    public function markAttendance(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($invalid = $this->validateJson($request, [
            'class_id'   => 'required|exists:my_classes,id',
            'section_id' => 'required|exists:sections,id',
            'date'       => 'required|date',
            'records'    => 'required|array|min:1',
            'records.*.student_id' => 'required|integer',
            'records.*.status'     => 'required|in:Present,Absent,Late,Excused,present,absent,late,excused',
        ])) {
            return $invalid;
        }

        $date = $request->input('date');
        $records = $request->input('records');
        $schoolId = $user->school_id;

        MyClass::where('id', $request->input('class_id'))->where('school_id', $schoolId)->firstOrFail();
        Section::where('id', $request->input('section_id'))
            ->where('my_class_id', $request->input('class_id'))
            ->where('school_id', $schoolId)
            ->firstOrFail();

        $studentIds = collect($records)->pluck('student_id')->filter()->unique()->values();
        $studentsByUserId = $studentIds->isNotEmpty()
            ? $this->activeStudentsQuery($schoolId)->whereIn('user_id', $studentIds)->get()->keyBy('user_id')
            : collect();

        $markedCount = 0;
        DB::transaction(function () use ($records, $date, $schoolId, $user, $studentsByUserId, &$markedCount) {
            foreach ($records as $item) {
                $sr = $studentsByUserId->get($item['student_id']);

                if (!$sr) {
                    continue;
                }

                StudentDailyAttendance::updateOrCreate(
                    [
                        'student_id'      => $item['student_id'],
                        'attendance_date' => $date,
                    ],
                    [
                        'school_id'         => $schoolId,
                        'student_record_id' => $sr->id,
                        'status'            => strtolower($item['status']),
                        'marked_by'         => $user->id,
                        'remarks'           => $item['remarks'] ?? null,
                    ]
                );
                $markedCount++;
            }
        });

        return response()->json([
            'ok'                    => true,
            'message'               => 'Class attendance captured and persisted successfully.',
            'date'                  => $date,
            'total_students_marked' => $markedCount,
        ]);
    }

    /**
     * GET /api/v1/teacher/assignments
     */
    public function assignments(Request $request): JsonResponse
    {
        $schoolId = $request->user()->school_id;
        $rows = Assignment::where('school_id', $schoolId)
            ->withCount('submissions')
            ->latest()
            ->take(30)
            ->get()
            ->map(fn($a) => [
                'id'                => $a->id,
                'title'             => $a->title,
                'class_name'        => $a->class_name,
                'subject_name'      => $a->subject_name,
                'due_date'          => optional($a->due_date)->toDateString(),
                'points'            => $a->points,
                'status'            => $a->status,
                'submissions_count' => $a->submissions_count,
                'instructions'      => $a->instructions,
            ]);

        return response()->json(['ok' => true, 'data' => $rows]);
    }

    /**
     * POST /api/v1/teacher/assignments
     */
    public function storeAssignment(Request $request): JsonResponse
    {
        if ($invalid = $this->validateJson($request, [
            'title'       => 'required|string|max:150',
            'my_class_id' => 'required|integer',
            'subject'     => 'required|string|max:100',
            'due_date'    => 'required|date',
            'points'      => 'nullable|numeric|min:1|max:500',
            'instructions'=> 'required|string|max:2000',
        ])) {
            return $invalid;
        }

        $user = $request->user();
        $cls = MyClass::where('id', $request->integer('my_class_id'))->where('school_id', $user->school_id)->firstOrFail();

        $assignment = Assignment::create([
            'school_id'    => $user->school_id,
            'teacher_id'   => $user->id,
            'my_class_id'  => $cls->id,
            'class_name'   => $cls->name,
            'subject_name' => trim((string) $request->input('subject')),
            'title'        => trim((string) $request->input('title')),
            'instructions' => trim((string) $request->input('instructions')),
            'due_date'     => $request->input('due_date'),
            'points'       => $request->input('points', 100),
            'category'     => 'Homework',
            'status'       => 'active',
        ]);

        return response()->json([
            'ok'      => true,
            'message' => 'Assignment published to class roster.',
            'data'    => $assignment,
        ], 201);
    }

    /**
     * GET /api/v1/teacher/timetable
     */
    public function timetable(Request $request): JsonResponse
    {
        $schoolId = $request->user()->school_id;
        $records = TimeTableRecord::whereHas('my_class', fn($q) => $q->where('school_id', $schoolId))
            ->with(['my_class', 'tt_entries.subject.teacher:id,name', 'tt_entries.time_slot'])
            ->get()
            ->map(fn($rec) => [
                'id'      => $rec->id,
                'name'    => $rec->name,
                'class'   => $rec->my_class?->name,
                'entries' => $rec->tt_entries->map(fn($e) => [
                    'id'           => $e->id,
                    'day'          => $e->day,
                    'subject_name' => $e->subject?->name,
                    'teacher_name' => $e->subject?->teacher?->name,
                    'time_range'   => $e->time_slot?->full,
                ])->values(),
            ]);

        return response()->json(['ok' => true, 'data' => $records]);
    }

    /**
     * GET /api/v1/teacher/excuses
     */
    public function excuses(Request $request): JsonResponse
    {
        $schoolId = $request->user()->school_id;
        $rows = AttendanceExcuse::where('school_id', $schoolId)
            ->with(['student:id,name', 'submitter:id,name'])
            ->latest()
            ->take(30)
            ->get();

        return response()->json(['ok' => true, 'data' => $rows]);
    }

    /**
     * POST /api/v1/teacher/excuses/{id}
     */
    public function reviewExcuse(Request $request, int $id): JsonResponse
    {
        if ($invalid = $this->validateJson($request, [
            'status' => 'required|in:approved,rejected',
        ])) {
            return $invalid;
        }

        $user = $request->user();
        $excuse = AttendanceExcuse::where('school_id', $user->school_id)->findOrFail($id);
        $excuse->update([
            'status'      => $request->input('status'),
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        return response()->json(['ok' => true, 'message' => 'Absence notice updated.', 'data' => $excuse]);
    }

    protected function validateJson(Request $request, array $rules, string $message = 'Validation error'): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => $message,
                'errors'  => $validator->errors(),
            ], 422);
        }

        return null;
    }

    protected function activeStudentsQuery(int $schoolId)
    {
        return StudentRecord::where('school_id', $schoolId)
            ->where('grad', 0)
            ->where(function ($q) {
                $q->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
            });
    }
}
