<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Helpers\Mk;
use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $subjects = Subject::where('teacher_id', $user->id)->get();
        $studentCount = StudentRecord::where('school_id', $schoolId)->count();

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
        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');

        $query = StudentRecord::with(['user', 'my_class', 'section']);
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
        $validator = Validator::make($request->all(), [
            'class_id'   => 'required|integer',
            'section_id' => 'required|integer',
            'subject_id' => 'required|integer',
            'exam_id'    => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $subjectId = $request->input('subject_id');
        $examId    = $request->input('exam_id');

        $students = StudentRecord::where('my_class_id', $classId)
            ->where('section_id', $sectionId)
            ->with('user')
            ->get();

        $marks = Mark::where('my_class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('subject_id', $subjectId)
            ->where('exam_id', $examId)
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

        $validator = Validator::make($request->all(), [
            'class_id'   => 'required|integer',
            'section_id' => 'required|integer',
            'subject_id' => 'required|integer',
            'exam_id'    => 'required|integer',
            'marks'      => 'required|array',
            'marks.*.student_id' => 'required|integer',
            'marks.*.t1'         => 'nullable|numeric|min:0|max:30',
            'marks.*.t2'         => 'nullable|numeric|min:0|max:30',
            'marks.*.exm'        => 'nullable|numeric|min:0|max:70',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Boundary validation failure: ensure CA marks are 0-30 and Exam marks are 0-70.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $subjectId = $request->input('subject_id');
        $examId    = $request->input('exam_id');
        $year      = Qs::getCurrentSession();

        DB::beginTransaction();
        try {
            foreach ($request->input('marks') as $m) {
                $studentId = $m['student_id'];
                $t1  = floatval($m['t1'] ?? 0);
                $t2  = floatval($m['t2'] ?? 0);
                $exm = floatval($m['exm'] ?? 0);
                $total = $t1 + $t2 + $exm;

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
                        't1'   => $t1,
                        't2'   => $t2,
                        'exm'  => $exm,
                        'tex1' => $total,
                    ]
                );
            }
            DB::commit();

            return response()->json([
                'ok'      => true,
                'message' => 'Gradebook marks synchronized and verified successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'ok'      => false,
                'message' => 'Error recording marks: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/v1/teacher/attendance
     */
    public function markAttendance(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'class_id'   => 'required|exists:my_classes,id',
            'section_id' => 'required|exists:sections,id',
            'date'       => 'required|date',
            'records'    => 'required|array|min:1',
            'records.*.student_id' => 'required|integer',
            'records.*.status'     => 'required|in:Present,Absent,Late,Excused',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $date = $request->input('date');
        $records = $request->input('records');
        $schoolId = $user->school_id;

        DB::transaction(function () use ($records, $date, $schoolId, $user) {
            foreach ($records as $item) {
                $sr = StudentRecord::where('user_id', $item['student_id'])
                    ->where('school_id', $schoolId)
                    ->first();

                StudentDailyAttendance::updateOrCreate(
                    [
                        'student_id'      => $item['student_id'],
                        'attendance_date' => $date,
                    ],
                    [
                        'school_id'         => $schoolId,
                        'student_record_id' => $sr ? $sr->id : null,
                        'status'            => $item['status'],
                        'marked_by'         => $user->id,
                        'remarks'           => $item['remarks'] ?? null,
                    ]
                );
            }
        });

        return response()->json([
            'ok'                    => true,
            'message'               => 'Class attendance captured and persisted successfully.',
            'date'                  => $date,
            'total_students_marked' => count($records),
        ]);
    }
}
