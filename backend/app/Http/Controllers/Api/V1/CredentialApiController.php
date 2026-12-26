<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Rules\UnpwnedPassword;
use App\Services\CredentialManagementService;
use App\Services\TenantContext;
use App\User;
use Exception;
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

    protected function validateJson(Request $request, array $rules, array $messages = []): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules, $messages);
        if (!$validator->fails()) {
            return null;
        }

        return response()->json(['ok' => false, 'status' => 'error', 'errors' => $validator->errors()], 422);
    }

    protected function authorizeManageTarget(User $target): ?JsonResponse
    {
        if ($deny = $this->authorizeCredentialAdmin()) {
            return $deny;
        }

        if (!$this->credentialService->canManage(Auth::user(), $target)) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'Unauthorized to manage credentials for this user.'], 403);
        }

        return null;
    }

    protected function rejectCrossTenant(?int $targetSchoolId, string $message, bool $strictMatch = false): ?JsonResponse
    {
        $actor = Auth::user();
        if (!$actor || in_array($actor->user_type, ['super_admin', 'software_owner'], true)) {
            return null;
        }

        $mismatch = $strictMatch
            ? (int) $actor->school_id !== (int) $targetSchoolId
            : ($actor->school_id && $targetSchoolId && (int) $actor->school_id !== $targetSchoolId);

        return $mismatch
            ? response()->json(['ok' => false, 'status' => 'error', 'message' => $message], 403)
            : null;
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

        $requestedSchoolId = (int) $request->input('school_id');
        $schoolId = $requestedSchoolId > 0
            ? $requestedSchoolId
            : (TenantContext::getSchool()?->id ?: Auth::user()?->school_id);
        if ($deny = $this->rejectCrossTenant($schoolId ? (int) $schoolId : null, 'Unauthorized cross-tenant credential census request.')) {
            return $deny;
        }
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
        if ($error = $this->validateJson($request, [
            'name'      => 'required|string|max:150',
            'email'     => 'required|email|unique:users,email',
            'user_type' => 'required|string',
            'phone'     => 'nullable|string|max:30',
            'school_id' => 'nullable|exists:schools,id',
            'password'  => 'nullable|string|min:8',
        ])) {
            return $error;
        }

        $actor = Auth::user();
        $requestedSchoolId = $request->filled('school_id') ? (int) $request->input('school_id') : ($actor?->school_id ? (int) $actor->school_id : null);
        if ($deny = $this->rejectCrossTenant($requestedSchoolId, 'Unauthorized cross-tenant credential creation request.')) {
            return $deny;
        }

        try {
            $user = $this->credentialService->createCredential(
                $request->only(['name', 'first_name', 'email', 'user_type', 'phone', 'password', 'username', 'code']),
                $actor,
                $requestedSchoolId
            );

            return response()->json([
                'ok'            => true,
                'status'        => 'success',
                'message'       => 'Credential provisioned successfully.',
                'user'          => $user,
                'data'          => ['user' => $user],
            ], 201);
        } catch (Exception $e) {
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

        if ($deny = $this->rejectCrossTenant((int) $request->input('school_id'), 'Unauthorized cross-tenant bulk creation request.', true)) {
            return $deny;
        }

        if ($error = $this->validateJson($request, [
            'school_id'   => 'required|exists:schools,id',
            'user_type'   => 'required|in:student',
            'class_id'    => 'nullable|exists:my_classes,id',
            'count'       => 'required|integer|min:1|max:100',
            'name_prefix' => 'required|string|max:100',
        ], [
            'user_type.in' => 'Bulk creation is strictly restricted to students. Staff and administrative roles must be provisioned individually.',
        ])) {
            return $error;
        }

        try {
            $result = $this->credentialService->bulkCreateCredentials(
                schoolId: (int) $request->input('school_id'),
                userType: $request->input('user_type'),
                count: (int) $request->input('count'),
                namePrefix: $request->input('name_prefix'),
                performer: Auth::user(),
                classId: $request->filled('class_id') ? (int) $request->input('class_id') : null
            );

            return response()->json([
                'ok'     => true,
                'status' => 'success',
                'data'   => $result,
            ], 201);
        } catch (Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /api/v1/credentials/{user}/force-reset
     * Secure automated password rotation with immediate temporary password output.
     */
    public function forceReset(User $user): JsonResponse
    {
        if ($deny = $this->authorizeManageTarget($user)) {
            return $deny;
        }

        try {
            $result = $this->credentialService->forceResetPassword($user, Auth::user());

            return response()->json([
                'ok'     => true,
                'status' => 'success',
                'data'   => $result,
            ]);
        } catch (Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * POST /api/v1/credentials/{user}/reset-password
     * Manual password set.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        if ($deny = $this->authorizeManageTarget($user)) {
            return $deny;
        }

        if ($error = $this->validateJson($request, [
            'password' => ['required', 'string', 'min:8', 'confirmed', new UnpwnedPassword],
        ])) {
            return $error;
        }

        try {
            $this->credentialService->manualResetPassword($user, $request->input('password'), Auth::user());

            return response()->json([
                'ok'      => true,
                'status'  => 'success',
                'message' => "Password updated for {$user->name}",
            ]);
        } catch (Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * POST /api/v1/credentials/{user}/toggle-status
     * Toggle active / suspended status.
     */
    public function toggleStatus(User $user): JsonResponse
    {
        if ($deny = $this->authorizeManageTarget($user)) {
            return $deny;
        }

        try {
            $newStatus = $this->credentialService->toggleUserStatus($user, Auth::user());

            return response()->json([
                'ok'         => true,
                'status'     => 'success',
                'new_status' => $newStatus,
                'message'    => "Account state updated for {$user->name}",
            ]);
        } catch (Exception $e) {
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
