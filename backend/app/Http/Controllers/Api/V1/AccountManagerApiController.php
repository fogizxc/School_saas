<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\CredentialAuditLog;
use App\Models\MyClass;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Services\CentralizedStudentManagementService;
use App\Services\CredentialManagementService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class AccountManagerApiController extends Controller
{
    public function __construct(
        protected CredentialManagementService $credentialService
    ) {
        $this->middleware(['auth:api', 'account_manager']);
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
     * GET /api/v1/account-manager/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolId = $user?->school_id ?: (TenantContext::getSchool()?->id ?: null);
        if (!$schoolId && !in_array($user?->user_type, ['super_admin', 'software_owner'], true)) {
            return response()->json(['ok' => false, 'message' => 'No school tenant bound to account manager.'], 403);
        }

        $census = $this->credentialService->getCadreCensus($schoolId);
        $recentLogs = CredentialAuditLog::where('performed_by', $user->id)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->latest()
            ->take(10)
            ->get();

        return response()->json([
            'ok'   => true,
            'data' => [
                'census'      => $census,
                'recent_logs' => $recentLogs,
            ],
        ]);
    }

    /**
     * GET /api/v1/account-manager/nursery-intake
     */
    public function nurseryIntake(Request $request): JsonResponse
    {
        $like = Qs::likeOperator();
        $nurseryFilter = function ($q) use ($like) {
            $q->where('name', $like, '%Nursery%')
                ->orWhere('name', $like, '%KG%')
                ->orWhere('name', $like, '%Creche%');
        };

        $nurseryClasses = MyClass::where($nurseryFilter)->get();
        $students = StudentRecord::whereHas('my_class', $nurseryFilter)
            ->with(['user', 'my_class', 'section'])
            ->latest()
            ->paginate(25);

        return response()->json([
            'ok'   => true,
            'data' => [
                'nursery_classes' => $nurseryClasses,
                'students'        => $students,
            ],
        ]);
    }

    /**
     * POST /api/v1/account-manager/nursery-intake
     */
    public function storeNurseryIntake(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'name'         => 'required|string|max:150',
            'dob'          => 'required|date',
            'gender'       => 'required|in:Male,Female,male,female',
            'my_class_id'  => 'required|integer',
            'section_id'   => 'required|integer',
            'parent_name'  => 'required|string|max:150',
            'parent_phone' => 'required|string|max:30',
        ])) {
            return $error;
        }

        $schoolId = $request->user()->school_id;
        if (!$schoolId) {
            return response()->json(['ok' => false, 'message' => 'No school tenant bound to account manager.'], 403);
        }
        $classExists = MyClass::where('school_id', $schoolId)->where('id', $request->input('my_class_id'))->exists();
        $sectionExists = Section::where('school_id', $schoolId)
            ->where('id', $request->input('section_id'))
            ->where('my_class_id', $request->input('my_class_id'))
            ->exists();

        if (!$classExists || !$sectionExists) {
            return response()->json([
                'ok'      => false,
                'message' => 'Invalid class or section for your school tenant.',
            ], 422);
        }

        $school = School::find($schoolId);
        if ($school && $school->hasReachedStudentCapacity(1)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Subscription student capacity exceeded for your institution plan.',
            ], 422);
        }

        $dobPass = User::formatDobPassword($request->input('dob')) ?: Str::random(10);
        $parentTempPass = 'Par@' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            $result = DB::transaction(function () use ($request, $schoolId, $dobPass, $parentTempPass) {
                do {
                    $stuUsername = 'STU_' . Str::upper(Str::random(6));
                } while (User::withoutGlobalScopes()->where('username', $stuUsername)->exists());

                do {
                    $admNo = 'ADM/' . date('Y') . '/' . Str::upper(Str::random(5));
                } while (StudentRecord::withoutGlobalScopes()->where('school_id', $schoolId)->where('adm_no', $admNo)->exists());

                // Create student user
                $studentUser = User::create([
                    'name'                 => $request->input('name'),
                    'username'             => $stuUsername,
                    'password'             => Hash::make($dobPass),
                    'must_change_password' => true,
                    'user_type'            => 'student',
                    'dob'                  => $request->input('dob'),
                    'gender'               => $request->input('gender'),
                    'school_id'            => $schoolId,
                ]);
                $studentUser->setInitialTempPassword($dobPass);
                $studentUser->save();

                // Create or match parent within same school
                $parentUser = User::where('phone', $request->input('parent_phone'))
                    ->where('school_id', $schoolId)
                    ->where('user_type', 'parent')
                    ->first();

                $parentPhoneDigits = preg_replace('/\D+/', '', (string) $request->input('parent_phone'));
                $baseParentUsername = $parentPhoneDigits ?: ('PAR_' . Str::upper(Str::random(6)));
                $parentUsername = $baseParentUsername;
                $suffix = 1;
                while (User::withoutGlobalScopes()->where('username', $parentUsername)->exists()) {
                    $parentUsername = $baseParentUsername . '_' . $suffix++;
                }

                if (!$parentUser) {
                    $parentUser = User::create([
                        'name'                 => $request->input('parent_name'),
                        'phone'                => $request->input('parent_phone'),
                        'username'             => $parentUsername,
                        'password'             => Hash::make($parentTempPass),
                        'must_change_password' => true,
                        'user_type'            => 'parent',
                        'school_id'            => $schoolId,
                    ]);
                    $parentUser->setInitialTempPassword($parentTempPass);
                    $parentUser->save();
                }

                // Create student record
                $record = StudentRecord::create([
                    'user_id'      => $studentUser->id,
                    'my_class_id'  => $request->input('my_class_id'),
                    'section_id'   => $request->input('section_id'),
                    'my_parent_id' => $parentUser->id,
                    'adm_no'       => $admNo,
                    'session'      => date('Y') . '-' . (date('Y') + 1),
                    'school_id'    => $schoolId,
                ]);

                return ['student' => $studentUser, 'record' => $record];
            });

            return response()->json([
                'ok'      => true,
                'message' => 'Nursery candidate admitted and registered successfully.',
                'data'    => $result,
            ]);
        } catch (Throwable $e) {
            Log::warning('AccountManagerApiController::storeNurseryIntake failed: ' . $e->getMessage());
            return response()->json([
                'ok'      => false,
                'message' => 'Error processing admission. Please verify submitted fields and try again.',
            ], 500);
        }
    }

    /**
     * GET /api/v1/account-manager/audit-log
     */
    public function auditLog(Request $request): JsonResponse
    {
        $logs = CredentialAuditLog::where('performed_by', $request->user()->id)
            ->latest()
            ->paginate(30);

        return response()->json([
            'ok'   => true,
            'data' => $logs,
        ]);
    }

    /**
     * GET /api/v1/account-manager/students
     */
    public function students(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $like = Qs::likeOperator();
        $schoolId = $request->user()->school_id;

        $students = StudentRecord::with(['user:id,name,email,username,phone', 'my_parent:id,name,email,phone', 'my_class:id,name', 'section:id,name'])
            ->when($schoolId, fn ($sq) => $sq->where('school_id', $schoolId))
            ->when($q !== '', function ($query) use ($q, $like) {
                $query->where(function ($sub) use ($q, $like) {
                    $sub->where('adm_no', $like, "%{$q}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', $like, "%{$q}%")->orWhere('email', $like, "%{$q}%"));
                });
            })
            ->latest()
            ->take(40)
            ->get()
            ->map(fn($sr) => [
                'id'           => $sr->id,
                'user_id'      => $sr->user_id,
                'adm_no'       => $sr->adm_no,
                'name'         => $sr->user?->name,
                'email'        => $sr->user?->email,
                'class_name'   => $sr->my_class?->name,
                'section_name' => $sr->section?->name,
                'parent_name'  => $sr->my_parent?->name,
                'parent_phone' => $sr->my_parent?->phone,
            ]);

        return response()->json(['ok' => true, 'data' => $students]);
    }

    /**
     * POST /api/v1/account-manager/students
     */
    public function storeStudent(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'name'         => 'required|string|max:150',
            'dob'          => 'required|date',
            'gender'       => 'required|in:Male,Female,Other',
            'my_class_id'  => 'required|integer',
            'section_id'   => 'nullable|integer',
            'parent_name'  => 'required|string|max:150',
            'parent_phone' => 'required|string|max:30',
            'parent_email' => 'nullable|email|max:150',
        ])) {
            return $error;
        }

        $schoolId = $request->user()->school_id;
        if (!$schoolId) {
            return response()->json(['ok' => false, 'message' => 'No school tenant bound to account manager.'], 403);
        }

        $classExists = MyClass::where('school_id', $schoolId)->where('id', $request->input('my_class_id'))->exists();
        if (!$classExists) {
            return response()->json(['ok' => false, 'message' => 'Invalid class for your school tenant.'], 422);
        }

        if ($request->filled('section_id')) {
            $sectionExists = Section::where('school_id', $schoolId)
                ->where('id', $request->input('section_id'))
                ->where('my_class_id', $request->input('my_class_id'))
                ->exists();
            if (!$sectionExists) {
                return response()->json(['ok' => false, 'message' => 'Invalid section for selected class and school tenant.'], 422);
            }
        }

        try {
            $payload = $request->only([
                'name', 'dob', 'gender', 'my_class_id', 'section_id',
                'parent_name', 'parent_phone', 'parent_email',
                'phone', 'address', 'email', 'father_name', 'father_phone', 'mother_name', 'mother_phone',
            ]);
            if (empty($payload['father_name']) && !empty($payload['parent_name'])) {
                $payload['father_name'] = $payload['parent_name'];
            }
            if (empty($payload['father_phone']) && !empty($payload['parent_phone'])) {
                $payload['father_phone'] = $payload['parent_phone'];
            }
            if (empty($payload['guardian_email']) && !empty($payload['parent_email'])) {
                $payload['guardian_email'] = $payload['parent_email'];
            }
            $res = CentralizedStudentManagementService::createStudent(
                array_merge($payload, ['school_id' => $schoolId]),
                $request->user()
            );

            return response()->json([
                'ok'      => true,
                'message' => 'Student admitted and Student/Parent credentials generated.',
                'data'    => $res,
            ], 201);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
