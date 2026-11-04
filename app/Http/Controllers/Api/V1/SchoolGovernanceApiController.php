<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\SchoolGovernanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SchoolGovernanceApiController extends Controller
{
    public function __construct(
        protected SchoolGovernanceService $governanceService
    ) {
        $this->middleware('auth:web,api');
    }

    /**
     * GET /api/v1/schools/{school}/telemetry
     * Returns health scores, operating runway, enrollment capacity, and gate state.
     */
    public function telemetry(School $school): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canViewTelemetry($user, $school)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'Unauthorized access to institutional telemetry.'], 403);
        }

        $data = $this->governanceService->getGovernanceTelemetry($school);

        return response()->json([
            'ok'     => true,
            'status' => 'success',
            'data'   => $data,
        ]);
    }

    /**
     * POST /api/v1/schools/{school}/result-gate
     * Publish or lock examination results platform-wide.
     */
    public function toggleResultGate(Request $request, School $school): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageSchoolGovernance($user, $school)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'Unauthorized. Only school leadership or software owners may toggle result publication gates.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'release' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'status' => 'error', 'errors' => $validator->errors()], 422);
        }

        $release = (bool) $request->input('release');
        $this->governanceService->toggleResultGate($school, $release, $user);

        return response()->json([
            'ok'       => true,
            'status'   => 'success',
            'message'  => $release ? 'Examination results gate published.' : 'Examination results gate locked.',
            'released' => $release,
            'data'     => [
                'result_gate_released' => $release,
            ],
        ]);
    }

    /**
     * POST /api/v1/schools/{school}/suspend
     * Suspend school platform license (Software Owner clearance).
     */
    public function suspend(Request $request, School $school): JsonResponse
    {
        $user = Auth::user();
        if (!$this->isPlatformSuperAdmin($user)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'Unauthorized. Suspending an institutional license requires platform software owner clearance.'], 403);
        }

        $this->governanceService->suspendSchool($school, $user, $request->input('reason'));

        return response()->json([
            'ok'      => true,
            'status'  => 'success',
            'message' => "School {$school->name} has been suspended.",
        ]);
    }

    /**
     * POST /api/v1/schools/{school}/activate
     * Re-activate school platform license (Software Owner clearance).
     */
    public function activate(School $school): JsonResponse
    {
        $user = Auth::user();
        if (!$this->isPlatformSuperAdmin($user)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'Unauthorized. Re-activating an institutional license requires platform software owner clearance.'], 403);
        }

        $this->governanceService->activateSchool($school, $user);

        return response()->json([
            'ok'      => true,
            'status'  => 'success',
            'message' => "School {$school->name} has been activated.",
        ]);
    }

    /**
     * Check if user is software platform owner or root super admin.
     */
    protected function isPlatformSuperAdmin($user): bool
    {
        return $user && in_array($user->user_type, ['software_owner', 'super_admin']);
    }

    /**
     * Check if user can view institutional telemetry.
     */
    protected function canViewTelemetry($user, School $school): bool
    {
        if ($this->isPlatformSuperAdmin($user)) {
            return true;
        }

        return $user && in_array($user->user_type, ['school_owner', 'admin']) && (int) $user->school_id === (int) $school->id;
    }

    /**
     * Check if user has institutional leadership governance over the school.
     */
    protected function canManageSchoolGovernance($user, School $school): bool
    {
        if ($this->isPlatformSuperAdmin($user)) {
            return true;
        }

        return $user && in_array($user->user_type, ['school_owner', 'admin']) && (int) $user->school_id === (int) $school->id;
    }
}
