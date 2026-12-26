<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\MyClass;
use App\Models\PrincipalAnnouncement;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\TeacherAttendance;
use App\Services\AutoPromotionService;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PrincipalApiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api', 'principal']);
    }

    protected function validateJson(Request $request, array $rules): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);
        if (!$validator->fails()) {
            return null;
        }

        return response()->json([
            'ok'      => false,
            'message' => 'Validation error',
            'errors'  => $validator->errors(),
        ], 422);
    }

    /**
     * GET /api/v1/principal/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $schoolId = $request->user()?->school_id;
        if (!$schoolId && !in_array($request->user()?->user_type, ['super_admin', 'software_owner'], true)) {
            return response()->json(['ok' => false, 'message' => 'Principal account must be bound to an active institution.'], 403);
        }

        $stats = [
            'total_students' => StudentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->count(),
            'total_faculty'  => User::withoutGlobalScopes()->where('user_type', 'teacher')->when($schoolId, fn($q) => $q->where('school_id', $schoolId))->count(),
            'total_classes'  => MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->count(),
            'recent_exams'   => Exam::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->latest()->take(5)->get(),
        ];

        return response()->json([
            'ok'   => true,
            'data' => $stats,
        ]);
    }

    /**
     * GET /api/v1/principal/faculty
     */
    public function faculty(Request $request): JsonResponse
    {
        $schoolId = $request->user()?->school_id;
        if (!$schoolId && !in_array($request->user()?->user_type, ['super_admin', 'software_owner'], true)) {
            return response()->json(['ok' => false, 'message' => 'Principal account must be bound to an active institution.'], 403);
        }

        $faculty = User::withoutGlobalScopes()
            ->where('user_type', 'teacher')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->select('id', 'name', 'email', 'phone', 'gender', 'photo', 'created_at')
            ->withCount(['staff_record as subjects_count'])
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $faculty,
        ]);
    }

    /**
     * POST /api/v1/principal/faculty/attendance
     */
    public function markTeacherAttendance(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'teacher_id' => 'required|exists:users,id',
            'status'     => 'required|in:Present,Absent,Late,Half-Day',
            'date'       => 'nullable|date',
        ])) {
            return $error;
        }

        $schoolId = $request->user()?->school_id;
        $teacher = User::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->find($request->input('teacher_id'));
        if (!$teacher) {
            return response()->json([
                'ok'      => false,
                'message' => 'TENANT SECURITY VIOLATION: Teacher does not belong to your institution.',
            ], 403);
        }

        $status = strtolower(str_replace('-', '_', $request->input('status')));
        $date = $request->input('date', date('Y-m-d'));

        $res = TeacherAttendance::updateOrCreate(
            ['teacher_id' => $request->input('teacher_id'), 'attendance_date' => $date],
            [
                'school_id'    => $schoolId,
                'status'       => $status,
                'arrival_time' => in_array($status, ['present', 'late'], true) ? now()->format('h:i A') : null,
                'marked_by'    => $request->user()?->id,
            ]
        );

        return response()->json([
            'ok'      => true,
            'message' => 'Faculty attendance marked successfully.',
            'data'    => $res,
        ]);
    }

    /**
     * GET /api/v1/principal/moderation-radar
     */
    public function moderationRadar(Request $request): JsonResponse
    {
        $examId = $request->input('exam_id', Exam::latest()->value('id'));
        $radarData = AutoPromotionService::getAcademicModerationRadar($examId, $request->user()?->school_id);

        return response()->json([
            'ok'   => true,
            'data' => $radarData,
        ]);
    }

    /**
     * POST /api/v1/principal/moderation-scaling
     */
    public function applyModerationScaling(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'exam_id'      => 'required|exists:exams,id',
            'subject_id'   => 'required|exists:subjects,id',
            'class_id'     => 'required|exists:my_classes,id',
            'scale_factor' => 'required|numeric|min:0.5|max:2.0',
        ])) {
            return $error;
        }

        $schoolId = $request->user()?->school_id;
        Exam::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->findOrFail($request->input('exam_id'));
        Subject::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->findOrFail($request->input('subject_id'));
        MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->findOrFail($request->input('class_id'));

        $res = AutoPromotionService::applyModerationScaling(
            $request->input('exam_id'),
            $request->input('subject_id'),
            (float) $request->input('scale_factor'),
            $request->user()->id
        );

        return response()->json([
            'ok'      => true,
            'message' => 'Grade moderation scaling applied successfully.',
            'data'    => $res,
        ]);
    }

    /**
     * GET /api/v1/principal/promotions
     */
    public function promotionsHub(Request $request): JsonResponse
    {
        $fromClassId = $request->input('from_class_id');
        $toClassId   = $request->input('to_class_id');

        $candidates = AutoPromotionService::previewPromotion(
            $request->user()?->school_id,
            $request->input('exam_id')
        );

        return response()->json([
            'ok'   => true,
            'data' => [
                'from_class_id' => $fromClassId,
                'to_class_id'   => $toClassId,
                'candidates'    => $candidates,
                'classes'       => MyClass::with('sections')->get(),
            ],
        ]);
    }

    /**
     * POST /api/v1/principal/promotions/execute
     */
    public function executeAnnualPromotion(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'from_class_id' => 'required|exists:my_classes,id',
            'to_class_id'   => 'required|exists:my_classes,id',
            'passing_mark'  => 'nullable|numeric|min:0|max:100',
        ])) {
            return $error;
        }

        $schoolId = $request->user()?->school_id;
        MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->findOrFail($request->input('from_class_id'));
        MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->findOrFail($request->input('to_class_id'));

        $result = AutoPromotionService::executeAutoPromotion(
            $request->input('exam_id'),
            $request->user()->id,
            $schoolId
        );

        return response()->json([
            'ok'      => true,
            'message' => 'Batch promotion pipeline executed successfully.',
            'data'    => $result,
        ]);
    }

    /**
     * GET /api/v1/principal/report-cards
     */
    public function reportCards(Request $request): JsonResponse
    {
        $classId = $request->input('class_id');

        $recordsQuery = StudentRecord::with(['user', 'my_class', 'section']);
        if ($classId) {
            $recordsQuery->where('my_class_id', $classId);
        }

        $records = $recordsQuery->paginate(30);

        return response()->json([
            'ok'   => true,
            'data' => $records,
        ]);
    }

    /**
     * POST /api/v1/principal/emergency-broadcast
     */
    public function emergencyBroadcast(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'title'   => 'required|string|max:190',
            'message' => 'required|string',
            'target'  => 'required|in:all,parents,teachers,students',
        ])) {
            return $error;
        }

        $broadcast = PrincipalAnnouncement::create([
            'school_id'   => $request->user()?->school_id,
            'author_id'   => $request->user()?->id,
            'author_name' => $request->user()?->name ?: 'Principal Desk',
            'title'       => $request->input('title'),
            'message'     => $request->input('message'),
            'audience'    => $request->input('target'),
            'priority'    => 'urgent',
            'is_active'   => true,
        ]);

        return response()->json([
            'ok'      => true,
            'message' => 'Campus emergency broadcast dispatched successfully.',
            'data'    => $broadcast,
        ]);
    }
}
