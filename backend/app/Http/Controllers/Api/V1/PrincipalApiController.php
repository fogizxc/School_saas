<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Services\AutoPromotionService;
use App\Services\PrincipalCollaborationService;
use App\Services\ReportCardService;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PrincipalApiController extends Controller
{
    public function __construct(
        protected PrincipalCollaborationService $principalService,
        protected AutoPromotionService $autoPromotionService
    ) {
        $this->middleware(['auth:api', 'principal']);
    }

    /**
     * GET /api/v1/principal/dashboard
     */
    public function dashboard(): JsonResponse
    {
        $schoolId = Auth::user()->school_id;

        $stats = [
            'total_students' => StudentRecord::count(),
            'total_faculty'  => User::where('user_type', 'teacher')->count(),
            'total_classes'  => MyClass::count(),
            'recent_exams'   => Exam::latest()->take(5)->get(),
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
        $faculty = User::where('user_type', 'teacher')
            ->select('id', 'name', 'email', 'phone', 'gender', 'photo', 'created_at')
            ->withCount(['staff_records as subjects_count'])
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
        $validator = Validator::make($request->all(), [
            'teacher_id' => 'required|exists:users,id',
            'status'     => 'required|in:Present,Absent,Late,Half-Day',
            'date'       => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $res = $this->principalService->recordFacultyAttendance(
            $request->input('teacher_id'),
            $request->input('status'),
            $request->input('date', date('Y-m-d'))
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
        $classId = $request->input('class_id', MyClass::value('id'));

        $radarData = $this->principalService->getModerationRadarData($examId, $classId);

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
        $validator = Validator::make($request->all(), [
            'exam_id'    => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
            'class_id'   => 'required|exists:my_classes,id',
            'scale_factor' => 'required|numeric|min:0.5|max:2.0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $res = $this->principalService->applyGradeScaling(
            $request->input('exam_id'),
            $request->input('subject_id'),
            $request->input('class_id'),
            (float) $request->input('scale_factor')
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

        $candidates = [];
        if ($fromClassId) {
            $candidates = $this->autoPromotionService->evaluateClassCandidates($fromClassId, $toClassId);
        }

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
        $validator = Validator::make($request->all(), [
            'from_class_id' => 'required|exists:my_classes,id',
            'to_class_id'   => 'required|exists:my_classes,id',
            'passing_mark'  => 'nullable|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $result = $this->autoPromotionService->executeBatchPromotion(
            $request->input('from_class_id'),
            $request->input('to_class_id'),
            $request->input('passing_mark', 40.0)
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
        $examId  = $request->input('exam_id');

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
        $validator = Validator::make($request->all(), [
            'title'   => 'required|string|max:190',
            'message' => 'required|string',
            'target'  => 'required|in:all,parents,teachers,students',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $broadcast = $this->principalService->dispatchEmergencyBroadcast(
            $request->input('title'),
            $request->input('message'),
            $request->input('target')
        );

        return response()->json([
            'ok'      => true,
            'message' => 'Campus emergency broadcast dispatched successfully.',
            'data'    => $broadcast,
        ]);
    }
}
