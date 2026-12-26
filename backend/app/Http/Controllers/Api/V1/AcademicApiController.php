<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassType;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\State;
use App\Models\Subject;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AcademicApiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if (!$user || !in_array($user->user_type, ['school_owner', 'super_admin'])) {
                return response()->json(['ok' => false, 'message' => 'Unauthorized action. Only the School Owner is authorized to create classes.'], 403);
            }
            return $next($request);
        })->only(['storeClass']);

        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if (!$user || !in_array($user->user_type, ['admin', 'school_owner', 'principal', 'super_admin'])) {
                return response()->json(['ok' => false, 'message' => 'Unauthorized academic management access.'], 403);
            }
            return $next($request);
        })->only(['storeSubject']);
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
     * GET /api/v1/academic/classes
     */
    public function classes(): JsonResponse
    {
        $classes = MyClass::with('sections')->get();
        return response()->json([
            'ok'   => true,
            'data' => $classes,
        ]);
    }

    /**
     * POST /api/v1/academic/classes
     */
    public function storeClass(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'name'          => 'required|string|max:100',
            'class_type_id' => 'required|exists:class_types,id',
        ])) {
            return $error;
        }

        $data = $request->only(['name', 'class_type_id']);
        $data['school_id'] = $request->user()->school_id;
        $class = MyClass::create($data);

        return response()->json([
            'ok'      => true,
            'message' => 'Class created successfully.',
            'data'    => $class,
        ]);
    }

    /**
     * GET /api/v1/academic/sections
     */
    public function sections(Request $request): JsonResponse
    {
        $sections = Section::with('my_class')
            ->when($request->input('class_id'), fn($q, $cid) => $q->where('my_class_id', $cid))
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $sections,
        ]);
    }

    /**
     * GET /api/v1/academic/subjects
     */
    public function subjects(Request $request): JsonResponse
    {
        $subjects = Subject::with(['my_class', 'teacher'])
            ->when($request->input('class_id'), fn($q, $cid) => $q->where('my_class_id', $cid))
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => $subjects,
        ]);
    }

    /**
     * POST /api/v1/academic/subjects
     */
    public function storeSubject(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'name'        => 'required|string|max:100',
            'slug'        => 'nullable|string|max:50',
            'my_class_id' => 'required|exists:my_classes,id',
            'teacher_id'  => 'nullable|exists:users,id',
        ])) {
            return $error;
        }

        $user = $request->user();
        MyClass::where('id', $request->my_class_id)->where('school_id', $user->school_id)->firstOrFail();

        if ($request->filled('teacher_id')) {
            User::where('id', $request->teacher_id)->where('school_id', $user->school_id)->firstOrFail();
        }

        $data = $request->only(['name', 'slug', 'my_class_id', 'teacher_id']);
        $data['school_id'] = $user->school_id;
        $subject = Subject::create($data);

        return response()->json([
            'ok'      => true,
            'message' => 'Subject created successfully.',
            'data'    => $subject,
        ]);
    }

    /**
     * GET /api/v1/academic/exams
     */
    public function exams(): JsonResponse
    {
        $exams = Exam::latest()->get();
        return response()->json([
            'ok'   => true,
            'data' => $exams,
        ]);
    }

    /**
     * GET /api/v1/academic/grades
     */
    public function grades(): JsonResponse
    {
        $grades = Grade::with('class_type')->get();
        return response()->json([
            'ok'   => true,
            'data' => $grades,
        ]);
    }

    /**
     * GET /api/v1/academic/class-types
     */
    public function classTypes(): JsonResponse
    {
        return response()->json([
            'ok'   => true,
            'data' => ClassType::orderBy('id')->get(['id', 'name', 'code']),
        ]);
    }

    /**
     * GET /api/v1/academic/states
     */
    public function states(): JsonResponse
    {
        return response()->json([
            'ok'   => true,
            'data' => State::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
