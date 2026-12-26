<?php

namespace App\Http\Middleware;

use App\Helpers\Qs;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnforceApiSecurityGates
{
    /**
     * Enforce forced-password-change and MFA security gates on API endpoints,
     * closing the gap where web/mobile callers bypassed web middleware via /api/v1/*.
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->is(
            'api/v1/auth/login',
            'api/v1/auth/logout',
            'api/v1/auth/logout-all',
            'api/v1/auth/me',
            'api/v1/auth/change-password',
            'api/v1/auth/mfa/verify',
            'api/v1/auth/mfa/recovery'
        )) {
            return $next($request);
        }

        $user = Auth::guard('api')->user() ?: (Auth::guard('web')->user() ?: $request->user());
        if (!$user) {
            return $next($request);
        }

        if ($user->must_change_password) {
            return response()->json([
                'ok'                       => false,
                'password_change_required' => true,
                'message'                  => 'Security Requirement: You must change your temporary initial password before accessing API resources.',
            ], 403);
        }

        if ($request->is('api/v1/auth/mfa/enroll', 'api/v1/auth/mfa/confirm')) {
            return $next($request);
        }

        $isStaff = in_array($user->user_type, array_merge(Qs::getStaff(), ['account_manager']), true);
        $mustEnrollMfa = $user->two_factor_enforced
            || ($isStaff && (bool) config('auth.staff_mfa_enforced', false))
            || !is_null($user->two_factor_confirmed_at);

        if ($mustEnrollMfa && !$user->hasTwoFactorEnabled()) {
            return response()->json([
                'ok'                      => false,
                'mfa_enrollment_required' => true,
                'message'                 => 'Mandatory two-factor authentication enrollment required.',
            ], 403);
        }

        // If authenticated via browser session cookie (no Bearer token), require MFA verification flag
        if (
            !$request->bearerToken()
            && !Auth::guard('api')->check()
            && Auth::guard('web')->check()
            && $mustEnrollMfa
            && $request->hasSession()
            && !session('mfa_verified')
        ) {
            return response()->json([
                'ok'                        => false,
                'mfa_verification_required' => true,
                'message'                   => 'Two-factor authentication challenge required for active web session.',
            ], 403);
        }

        return $next($request);
    }
}
