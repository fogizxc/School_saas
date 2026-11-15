<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiDeviceToken;
use App\Models\School;
use App\Services\PwnedPasswordService;
use App\Services\TwoFactorAuthService;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthApiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api')->only([
            'logout', 'me', 'updateProfile', 'changePassword', 'mfaEnroll', 'mfaConfirm'
        ]);
    }

    /**
     * POST /api/v1/auth/login
     * Authenticate user with username or email + password.
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $login = $request->input('login');
        $password = $request->input('password');

        $user = User::where('username', $login)
            ->orWhere('email', $login)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Invalid credentials provided.',
            ], 401);
        }

        // Check if MFA is active for this account
        if ($user->hasTwoFactorEnabled()) {
            $challengeToken = Str::random(40);
            Cache::put("mfa_challenge_{$challengeToken}", $user->id, 300); // 5 min expiry

            return response()->json([
                'ok'              => true,
                'mfa_required'    => true,
                'challenge_token' => $challengeToken,
                'message'         => 'Two-Factor Authentication code required.',
            ]);
        }

        // Generate persistent/bearer api_token with multi-device registry
        $token = Str::random(60);
        $user->api_token = $token;
        $user->save();

        $deviceName = $request->input('device_name', $request->header('User-Agent', 'Web Client'));
        ApiDeviceToken::create([
            'user_id'     => $user->id,
            'device_name' => substr((string) $deviceName, 0, 100),
            'token_hash'  => hash('sha256', $token),
            'last_used_at'=> now(),
            'expires_at'  => now()->addDays(30),
        ]);

        return response()->json([
            'ok'           => true,
            'message'      => 'Login successful',
            'token'        => $token,
            'token_type'   => 'Bearer',
            'device'       => substr((string) $deviceName, 0, 100),
            'user'         => $this->formatUserResponse($user),
        ]);
    }

    /**
     * POST /api/v1/auth/mfa/verify
     * Verify TOTP code using challenge_token.
     */
    public function mfaVerify(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'challenge_token' => 'required|string',
            'code'            => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $token = $request->input('challenge_token');
        $code = $request->input('code');

        $userId = Cache::get("mfa_challenge_{$token}");
        if (!$userId) {
            return response()->json([
                'ok'      => false,
                'message' => 'MFA challenge has expired. Please log in again.',
            ], 401);
        }

        $user = User::find($userId);
        if (!$user) {
            return response()->json([
                'ok'      => false,
                'message' => 'User not found.',
            ], 404);
        }

        $verified = TwoFactorAuthService::verifyCode($user->two_factor_secret, $code, $user->id);
        if (!$verified) {
            return response()->json([
                'ok'      => false,
                'message' => 'Invalid two-factor authentication code.',
            ], 422);
        }

        Cache::forget("mfa_challenge_{$token}");

        $apiToken = Str::random(60);
        $user->api_token = $apiToken;
        $user->save();

        return response()->json([
            'ok'         => true,
            'message'    => 'MFA authentication successful',
            'token'      => $apiToken,
            'token_type' => 'Bearer',
            'user'       => $this->formatUserResponse($user),
        ]);
    }

    /**
     * POST /api/v1/auth/mfa/recovery
     * Verify one-time recovery code using challenge_token.
     */
    public function mfaRecovery(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'challenge_token' => 'required|string',
            'recovery_code'   => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $token = $request->input('challenge_token');
        $recoveryCode = $request->input('recovery_code');

        $userId = Cache::get("mfa_challenge_{$token}");
        if (!$userId) {
            return response()->json([
                'ok'      => false,
                'message' => 'MFA challenge has expired. Please log in again.',
            ], 401);
        }

        $user = User::find($userId);
        if (!$user) {
            return response()->json([
                'ok'      => false,
                'message' => 'User not found.',
            ], 404);
        }

        $hashedCodes = json_decode($user->two_factor_recovery_codes ?? '[]', true);
        $remainingCodes = TwoFactorAuthService::consumeRecoveryCode($recoveryCode, $hashedCodes);

        if ($remainingCodes === false) {
            return response()->json([
                'ok'      => false,
                'message' => 'Invalid or already consumed recovery code.',
            ], 422);
        }

        $user->two_factor_recovery_codes = json_encode($remainingCodes);
        $apiToken = Str::random(60);
        $user->api_token = $apiToken;
        $user->save();

        Cache::forget("mfa_challenge_{$token}");

        return response()->json([
            'ok'         => true,
            'message'    => 'Recovery code accepted. Login successful.',
            'token'      => $apiToken,
            'token_type' => 'Bearer',
            'user'       => $this->formatUserResponse($user),
        ]);
    }

    /**
     * POST /api/v1/auth/logout
     * Invalidate API token for the current device.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $bearer = $request->bearerToken() ?: $user->api_token;
            if ($bearer) {
                ApiDeviceToken::where('user_id', $user->id)
                    ->where('token_hash', hash('sha256', $bearer))
                    ->delete();
            }
            $user->api_token = null;
            $user->save();
        }

        return response()->json([
            'ok'      => true,
            'message' => 'Logged out successfully from current device.',
        ]);
    }

    /**
     * POST /api/v1/auth/logout-all
     * Invalidate API tokens across all active devices.
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            ApiDeviceToken::where('user_id', $user->id)->delete();
            $user->api_token = null;
            $user->save();
        }

        return response()->json([
            'ok'      => true,
            'message' => 'Successfully logged out from all active devices.',
        ]);
    }

    /**
     * GET /api/v1/auth/me
     * Return currently authenticated user profile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json([
            'ok'   => true,
            'user' => $this->formatUserResponse($user),
        ]);
    }

    /**
     * PUT /api/v1/auth/profile
     * Update user profile data.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name'       => 'sometimes|string|max:150',
            'email'      => 'sometimes|email|unique:users,email,' . $user->id,
            'phone'      => 'sometimes|nullable|string|max:30',
            'phone2'     => 'sometimes|nullable|string|max:30',
            'address'    => 'sometimes|nullable|string|max:255',
            'first_name' => 'sometimes|nullable|string|max:80',
            'last_name'  => 'sometimes|nullable|string|max:80',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user->fill($request->only(['name', 'email', 'phone', 'phone2', 'address', 'first_name', 'last_name']));
        $user->save();

        return response()->json([
            'ok'      => true,
            'message' => 'Profile updated successfully.',
            'user'    => $this->formatUserResponse($user),
        ]);
    }

    /**
     * PUT /api/v1/auth/change-password
     * Update user password with breach check.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Current password does not match.',
            ], 422);
        }

        $newPassword = $request->input('password');

        // Check if password has been compromised
        $pwnedCheck = PwnedPasswordService::check($newPassword);
        if (!empty($pwnedCheck['pwned'])) {
            return response()->json([
                'ok'      => false,
                'message' => 'This password has appeared in a known public data breach. Please choose a more secure password.',
            ], 422);
        }

        $user->password = Hash::make($newPassword);
        $user->must_change_password = 0;
        $user->api_token = null;
        $user->save();

        // Revoke all existing tokens across all active devices for security
        ApiDeviceToken::where('user_id', $user->id)->delete();

        return response()->json([
            'ok'      => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    /**
     * POST /api/v1/auth/mfa/enroll
     * Initiate MFA enrollment.
     */
    public function mfaEnroll(Request $request): JsonResponse
    {
        $user = $request->user();
        $secret = TwoFactorAuthService::generateSecret();
        $schoolName = $user->school ? $user->school->name : 'Lumora Cluster';
        $qrUri = TwoFactorAuthService::getQrCodeUri($schoolName, $user->username ?: $user->email, $secret);

        // Store secret in cache pending verification
        Cache::put("mfa_enroll_{$user->id}", $secret, 600); // 10 minutes

        return response()->json([
            'ok'         => true,
            'secret'     => $secret,
            'qr_uri'     => $qrUri,
            'message'    => 'MFA enrollment initiated. Scan QR code and verify with code.',
        ]);
    }

    /**
     * POST /api/v1/auth/mfa/confirm
     * Confirm MFA enrollment with TOTP code.
     */
    public function mfaConfirm(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $secret = Cache::get("mfa_enroll_{$user->id}");
        if (!$secret) {
            return response()->json([
                'ok'      => false,
                'message' => 'MFA enrollment session has expired. Please initiate enrollment again.',
            ], 422);
        }

        $code = $request->input('code');
        if (!TwoFactorAuthService::verifyCode($secret, $code, $user->id)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Invalid confirmation code.',
            ], 422);
        }

        $recovery = TwoFactorAuthService::generateRecoveryCodes(8);

        $user->two_factor_secret = $secret;
        $user->two_factor_confirmed_at = now();
        $user->two_factor_recovery_codes = json_encode($recovery['hashed']);
        $user->save();

        Cache::forget("mfa_enroll_{$user->id}");

        return response()->json([
            'ok'             => true,
            'message'        => 'Two-Factor Authentication successfully enabled.',
            'recovery_codes' => $recovery['plaintext'],
        ]);
    }

    /**
     * Format standardized User response.
     */
    protected function formatUserResponse(User $user): array
    {
        return [
            'id'                   => $user->id,
            'name'                 => $user->name,
            'username'             => $user->username,
            'email'                => $user->email,
            'phone'                => $user->phone,
            'user_type'            => $user->user_type,
            'photo'                => $user->photo,
            'school_id'            => $user->school_id,
            'mfa_enabled'          => $user->hasTwoFactorEnabled(),
            'must_change_password' => (bool) $user->must_change_password,
            'school'               => $user->school ? [
                'id'       => $user->school->id,
                'name'     => $user->school->name,
                'code'     => $user->school->code,
                'initials' => $user->school->initials,
                'status'   => $user->school->status,
            ] : null,
        ];
    }
}
