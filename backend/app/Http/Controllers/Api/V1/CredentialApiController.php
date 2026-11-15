<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\CredentialManagementService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CredentialApiController extends Controller
{
    public function __construct(
        protected CredentialManagementService $credentialService
    ) {
        $this->middleware('auth:web,api');
    }

    /**
     * GET /api/v1/credentials/census
     * Returns total accounts and cadre census breakdown.
     */
    public function census(Request $request): JsonResponse
    {
        if ($deny = $this->authorizeCredentialAdmin()) {
            return $deny;
        }

        $schoolId = $request->input('school_id') ?: (TenantContext::getSchool()?->id ?: Auth::user()->school_id);
        $census = $this->credentialService->getCadreCensus($schoolId ? (int) $schoolId : null);

        return response()->json([
            'ok'     => true,
            'status' => 'success',
            'data'   => $census,
        ]);
    }

    /**
     * POST /api/v1/credentials
     * Create single credential account.
     */
    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->authorizeCredentialAdmin()) {
            return $deny;
        }
        $validator = Validator::make($request->all(), [
            'name'      => 'required|string|max:150',
            'email'     => 'required|email|unique:users,email',
            'user_type' => 'required|string',
            'phone'     => 'nullable|string|max:30',
            'school_id' => 'nullable|exists:schools,id',
            'password'  => 'nullable|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            $user = $this->credentialService->createCredential(
                $request->all(),
                Auth::user(),
                $request->input('school_id')
            );

            return response()->json([
                'ok'            => true,
                'status'        => 'success',
                'message'       => 'Credential provisioned successfully.',
                'user'          => $user,
                'data'          => ['user' => $user],
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /api/v1/credentials/bulk
     * Batch generate credentials.
     */
    public function bulk(Request $request): JsonResponse
    {
        if ($deny = $this->authorizeCredentialAdmin()) {
            return $deny;
        }

        $validator = Validator::make($request->all(), [
            'school_id'   => 'required|exists:schools,id',
            'user_type'   => 'required|string',
            'count'       => 'required|integer|min:1|max:100',
            'name_prefix' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            $result = $this->credentialService->bulkCreateCredentials(
                schoolId: (int) $request->input('school_id'),
                userType: $request->input('user_type'),
                count: (int) $request->input('count'),
                namePrefix: $request->input('name_prefix'),
                performer: Auth::user()
            );

            return response()->json([
                'ok'     => true,
                'status' => 'success',
                'data'   => $result,
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /api/v1/credentials/{user}/force-reset
     * Secure automated password rotation with immediate temporary password output.
     */
    public function forceReset(User $user): JsonResponse
    {
        if ($deny = $this->authorizeCredentialAdmin()) {
            return $deny;
        }

        if (!$this->credentialService->canManage(Auth::user(), $user)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'Unauthorized to manage credentials for this user.'], 403);
        }

        try {
            $result = $this->credentialService->forceResetPassword($user, Auth::user());

            return response()->json([
                'ok'     => true,
                'status' => 'success',
                'data'   => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * POST /api/v1/credentials/{user}/reset-password
     * Manual password set.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        if ($deny = $this->authorizeCredentialAdmin()) {
            return $deny;
        }

        if (!$this->credentialService->canManage(Auth::user(), $user)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'Unauthorized to manage credentials for this user.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            $this->credentialService->manualResetPassword($user, $request->input('password'), Auth::user());

            return response()->json([
                'ok'      => true,
                'status'  => 'success',
                'message' => "Password updated for {$user->name}",
            ]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * POST /api/v1/credentials/{user}/toggle-status
     * Toggle active / suspended status.
     */
    public function toggleStatus(User $user): JsonResponse
    {
        if ($deny = $this->authorizeCredentialAdmin()) {
            return $deny;
        }

        if (!$this->credentialService->canManage(Auth::user(), $user)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'Unauthorized to manage credentials for this user.'], 403);
        }

        try {
            $newStatus = $this->credentialService->toggleUserStatus($user, Auth::user());

            return response()->json([
                'ok'         => true,
                'status'     => 'success',
                'new_status' => $newStatus,
                'message'    => "Account state updated for {$user->name}",
            ]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Check if user has credential management clearance.
     */
    protected function authorizeCredentialAdmin(): ?JsonResponse
    {
        $user = Auth::user();
        if (!$user || !in_array($user->user_type, ['software_owner', 'super_admin', 'account_manager', 'school_owner', 'admin'])) {
            return response()->json([
                'ok'      => false,
                'status'  => 'error',
                'message' => 'Unauthorized access to institutional credential directory services.',
            ], 403);
        }
        return null;
    }
}
