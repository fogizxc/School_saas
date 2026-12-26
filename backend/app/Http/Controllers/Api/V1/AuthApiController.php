<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\ApiDeviceToken;
use App\Models\StudentRecord;
use App\Services\PwnedPasswordService;
use App\Services\TwoFactorAuthService;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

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
        if ($invalid = $this->validateJson($request, [
            'login'    => 'required|string',
            'password' => 'required|string',
        ])) {
            return $invalid;
        }

        $login = trim((string) $request->input('login'));
        $password = (string) $request->input('password');

        $user = User::withoutGlobalScopes()
            ->where(function ($q) use ($login) {
                $q->where('username', $login)
                  ->orWhere('email', $login);
            })
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['inactive', 'suspended']);
            })
            ->first();

        if (!$user) {
            $sr = StudentRecord::withoutGlobalScopes()
                ->whereRaw('LOWER(adm_no) = ?', [strtolower($login)])
                ->with('user')
                ->first();
            if ($sr && $sr->user && !in_array($sr->user->status ?? 'active', ['inactive', 'suspended'], true)) {
                $user = $sr->user;
            }
        }

        if (!$user) {
            $digits = preg_replace('/\D+/', '', $login);
            if (strlen($digits) >= 7) {
                $lastTen = strlen($digits) >= 10 ? substr($digits, -10) : null;
                $candidates = User::withoutGlobalScopes()
                    ->where(function ($q) use ($login, $digits, $lastTen) {
                        $q->where('username', $digits)
                          ->orWhere('phone', $login)
                          ->orWhere('phone', $digits);
                        if ($lastTen) {
                            $q->orWhere('username', 'like', '%' . $lastTen)
                              ->orWhere('phone', 'like', '%' . $lastTen);
                        }
                    })
                    ->orderByRaw("CASE WHEN user_type = 'parent' THEN 0 ELSE 1 END")
                    ->get();

                $matching = $candidates->filter(fn($u) => !in_array($u->status ?? 'active', ['inactive', 'suspended'], true) && Hash::check($password, $u->password));
                if ($matching->count() === 1) {
                    $user = $matching->first();
                }
            }
        }

        if (!$user || in_array($user->status ?? 'active', ['inactive', 'suspended'], true) || !Hash::check($password, $user->password)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Invalid credentials provided or account inactive.',
            ], 401);
        }

        // Check if MFA is active or mandatory for this account
        if ($user->hasTwoFactorEnabled()) {
            $challengeToken = Str::random(40);
            Cache::put("mfa_challenge_{$challengeToken}", $user->id, 300); // 5 min expiry
            Cache::put("mfa_challenge_attempts_{$challengeToken}", 0, 300);

            return response()->json([
                'ok'              => true,
                'mfa_required'    => true,
                'challenge_token' => $challengeToken,
                'message'         => 'Two-Factor Authentication code required.',
            ]);
        }

        $isStaff = in_array($user->user_type, array_merge(Qs::getStaff(), ['account_manager']), true);
        if ($user->two_factor_enforced || ($isStaff && (bool) config('auth.staff_mfa_enforced', false))) {
            return response()->json([
                'ok'                      => false,
                'mfa_enrollment_required' => true,
                'message'                 => 'Mandatory Two-Factor Authentication enrollment is required via the web security portal before API login.',
            ], 403);
        }

        // Generate bearer token persisted only as SHA-256 hash in ApiDeviceToken
        [$token, $deviceName] = $this->issueDeviceToken($user, $request, 'Web Client');

        return response()->json([
            'ok'           => true,
            'message'      => 'Login successful',
            'token'        => $token,
            'token_type'   => 'Bearer',
            'device'       => $deviceName,
            'user'         => $this->formatUserResponse($user),
        ]);
    }

    /**
     * POST /api/v1/auth/mfa/verify
     * Verify TOTP code using challenge_token.
     */
    public function mfaVerify(Request $request): JsonResponse
    {
        if ($invalid = $this->validateJson($request, [
            'challenge_token' => 'required|string',
            'code'            => 'required|string|size:6',
        ])) {
            return $invalid;
        }

        $token = $request->input('challenge_token');
        $code = $request->input('code');

        $user = $this->resolveMfaChallengeUser($token);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        try {
            $secret = Crypt::decryptString((string) $user->two_factor_secret);
        } catch (Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'MFA configuration error. Please contact your system administrator.',
            ], 422);
        }

        $verified = $secret && TwoFactorAuthService::verifyCode($secret, $code, $user->id);
        if (!$verified) {
            $attempts = (int) Cache::increment("mfa_challenge_attempts_{$token}");
            if ($attempts >= 5) {
                Cache::forget("mfa_challenge_{$token}");
                Cache::forget("mfa_challenge_attempts_{$token}");
            }
            return response()->json([
                'ok'      => false,
                'message' => $attempts >= 5
                    ? 'Too many failed two-factor attempts. Please log in again.'
                    : 'Invalid two-factor authentication code.',
            ], 422);
        }

        Cache::forget("mfa_challenge_{$token}");
        Cache::forget("mfa_challenge_attempts_{$token}");

        [$apiToken] = $this->issueDeviceToken($user, $request, 'API Client');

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
        if ($invalid = $this->validateJson($request, [
            'challenge_token' => 'required|string',
            'recovery_code'   => 'required|string',
        ])) {
            return $invalid;
        }

        $token = $request->input('challenge_token');
        $recoveryCode = $request->input('recovery_code');

        $user = $this->resolveMfaChallengeUser($token);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $outcome = DB::transaction(function () use ($user, $recoveryCode) {
            $lockedUser = User::withoutGlobalScopes()->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $hashedCodes = json_decode($lockedUser->two_factor_recovery_codes ?? '[]', true);
            $recoveryResult = TwoFactorAuthService::verifyAndConsumeRecoveryCode(
                $recoveryCode,
                is_array($hashedCodes) ? $hashedCodes : []
            );

            if (empty($recoveryResult['valid'])) {
                return ['valid' => false, 'user' => $lockedUser];
            }

            $lockedUser->two_factor_recovery_codes = json_encode($recoveryResult['remaining_hashed'] ?? []);
            $lockedUser->save();

            return ['valid' => true, 'user' => $lockedUser];
        });

        if (empty($outcome['valid'])) {
            $attempts = (int) Cache::increment("mfa_challenge_attempts_{$token}");
            if ($attempts >= 5) {
                Cache::forget("mfa_challenge_{$token}");
                Cache::forget("mfa_challenge_attempts_{$token}");
            }
            return response()->json([
                'ok'      => false,
                'message' => $attempts >= 5
                    ? 'Too many failed recovery attempts. Please log in again.'
                    : 'Invalid or already consumed recovery code.',
            ], 422);
        }

        [$apiToken] = $this->issueDeviceToken($outcome['user'], $request, 'API Client');

        Cache::forget("mfa_challenge_{$token}");
        Cache::forget("mfa_challenge_attempts_{$token}");

        return response()->json([
            'ok'         => true,
            'message'    => 'Recovery code accepted. Login successful.',
            'token'      => $apiToken,
            'token_type' => 'Bearer',
            'user'       => $this->formatUserResponse($outcome['user']),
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

        if ($invalid = $this->validateJson($request, [
            'name'       => 'sometimes|string|max:150',
            'email'      => 'sometimes|email|unique:users,email,' . $user->id,
            'phone'      => 'sometimes|nullable|string|max:30',
            'phone2'     => 'sometimes|nullable|string|max:30',
            'address'    => 'sometimes|nullable|string|max:255',
            'first_name' => 'sometimes|nullable|string|max:80',
            'last_name'  => 'sometimes|nullable|string|max:80',
        ])) {
            return $invalid;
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

        if ($invalid = $this->validateJson($request, [
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ])) {
            return $invalid;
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
        $user->initial_password_encrypted = null;
        $user->must_change_password = 0;
        $user->api_token = null;
        $user->setRememberToken(Str::random(60));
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
        if ($user->hasTwoFactorEnabled()) {
            $currentPassword = (string) $request->input('current_password', '');
            if ($currentPassword === '' || !Hash::check($currentPassword, $user->password)) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'MFA is already enabled. Verify your current password to re-enroll.',
                ], 403);
            }
        }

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
        if ($user->hasTwoFactorEnabled()) {
            $currentPassword = (string) $request->input('current_password', '');
            if ($currentPassword === '' || !Hash::check($currentPassword, $user->password)) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'MFA is already enabled. Re-authentication required to replace existing MFA secret.',
                ], 403);
            }
        }

        if ($invalid = $this->validateJson($request, [
            'code' => 'required|string|size:6',
        ])) {
            return $invalid;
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

        $user->two_factor_secret = Crypt::encryptString($secret);
        $user->two_factor_confirmed_at = now();
        $user->two_factor_enforced = true;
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

    protected function validateJson(Request $request, array $rules): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return null;
    }

    protected function resolveMfaChallengeUser(string $token): User|JsonResponse
    {
        $userId = Cache::get("mfa_challenge_{$token}");
        if (!$userId) {
            return response()->json([
                'ok'      => false,
                'message' => 'MFA challenge has expired. Please log in again.',
            ], 401);
        }

        $user = User::find($userId);
        if (!$user || in_array($user->status ?? 'active', ['inactive', 'suspended'], true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'User account is unavailable or deactivated.',
            ], 401);
        }

        return $user;
    }

    protected function issueDeviceToken(User $user, Request $request, string $defaultDevice): array
    {
        $token = Str::random(60);
        $deviceName = substr((string) $request->input('device_name', $request->header('User-Agent', $defaultDevice)), 0, 100);

        ApiDeviceToken::create([
            'user_id'     => $user->id,
            'device_name' => $deviceName,
            'token_hash'  => hash('sha256', $token),
            'last_used_at'=> now(),
            'expires_at'  => now()->addDays(30),
        ]);

        return [$token, $deviceName];
    }
}
