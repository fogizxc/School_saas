<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CredentialAuditLog;
use App\Models\MyClass;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Services\CredentialManagementService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AccountManagerApiController extends Controller
{
    public function __construct(
        protected CredentialManagementService $credentialService
    ) {
        $this->middleware(['auth:api', 'account_manager']);
    }

    /**
     * GET /api/v1/account-manager/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $school = TenantContext::getSchool();
        $schoolId = $school ? $school->id : null;

        $census = $this->credentialService->getCadreCensus($schoolId);
        $recentLogs = CredentialAuditLog::where('performed_by', $request->user()->id)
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
        $schoolId = $request->user()->school_id;
        $nurseryClasses = MyClass::where('name', 'LIKE', '%Nursery%')
            ->orWhere('name', 'LIKE', '%KG%')
            ->orWhere('name', 'LIKE', '%Creche%')
            ->get();

        $students = StudentRecord::whereHas('my_class', function ($q) {
            $q->where('name', 'LIKE', '%Nursery%')
              ->orWhere('name', 'LIKE', '%KG%')
              ->orWhere('name', 'LIKE', '%Creche%');
        })->with(['user', 'my_class', 'section'])->latest()->paginate(25);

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
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:150',
            'dob'        => 'required|date',
            'gender'     => 'required|in:Male,Female,male,female',
            'my_class_id'=> 'required|integer',
            'section_id' => 'required|integer',
            'parent_name'=> 'required|string|max:150',
            'parent_phone'=>'required|string|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $schoolId = $request->user()->school_id;

        DB::beginTransaction();
        try {
            // Create student user
            $studentUser = User::create([
                'name'      => $request->input('name'),
                'username'  => 'STU_' . Str::upper(Str::random(6)),
                'password'  => Hash::make('password123'),
                'user_type' => 'student',
                'dob'       => $request->input('dob'),
                'gender'    => $request->input('gender'),
                'school_id' => $schoolId,
            ]);

            // Create or match parent
            $parentUser = User::firstOrCreate(
                ['phone' => $request->input('parent_phone'), 'school_id' => $schoolId],
                [
                    'name'      => $request->input('parent_name'),
                    'username'  => 'PAR_' . Str::upper(Str::random(6)),
                    'password'  => Hash::make('password123'),
                    'user_type' => 'parent',
                    'school_id' => $schoolId,
                ]
            );

            // Create student record
            $record = StudentRecord::create([
                'user_id'      => $studentUser->id,
                'my_class_id'  => $request->input('my_class_id'),
                'section_id'   => $request->input('section_id'),
                'my_parent_id' => $parentUser->id,
                'adm_no'       => 'ADM/' . date('Y') . '/' . Str::upper(Str::random(4)),
                'session'      => date('Y') . '-' . (date('Y') + 1),
                'school_id'    => $schoolId,
            ]);

            DB::commit();

            return response()->json([
                'ok'      => true,
                'message' => 'Nursery candidate admitted and registered successfully.',
                'data'    => [
                    'student' => $studentUser,
                    'record'  => $record,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'ok'      => false,
                'message' => 'Error processing admission: ' . $e->getMessage(),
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
}
