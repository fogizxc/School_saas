<?php

namespace App\Http\Middleware;

use App\Helpers\Qs;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequireTwoFactorAuth
{
    /**
     * Handle an incoming request.
     * Enforce MFA enrollment and verification for privileged staff users.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        // Exempt routes
        $currentRoute = $request->route() ? $request->route()->getName() : '';
        $exemptRouteNames = [
            'mfa.enroll',
            'mfa.enroll.post',
            'mfa.verify',
            'mfa.verify.post',
            'mfa.recovery',
            'mfa.recovery.post',
            'logout',
            'logout.get',
            'my_account',
            'my_account.change_pass',
        ];

        if (in_array($currentRoute, $exemptRouteNames)) {
            return $next($request);
        }

        // Check if MFA is enforced for this user:
        // 1. User has already enrolled (two_factor_confirmed_at is set)
        // 2. User has explicit two_factor_enforced flag set
        // 3. User is staff and STAFF_MFA_ENFORCED env / config is enabled
        $isStaff = in_array($user->user_type, array_merge(Qs::getStaff(), ['account_manager']), true);
        $isGloballyEnforced = (bool) config('auth.staff_mfa_enforced', false);
        $mustEnforce = $user->two_factor_enforced || ($isStaff && $isGloballyEnforced) || !is_null($user->two_factor_confirmed_at);

        if (!$mustEnforce) {
            return $next($request);
        }

        // Case 1: Staff user has NOT enrolled in MFA yet
        if (!$user->hasTwoFactorEnabled()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Mandatory two-factor authentication enrollment required.',
                    'mfa_enrollment_required' => true,
                ], 403);
            }
            return redirect()->route('mfa.enroll')->with('flash_danger', 'Security Requirement: Staff accounts must complete Two-Factor Authentication enrollment.');
        }

        // Case 2: User is enrolled, but current session is not verified
        if (!session('mfa_verified')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Two-factor authentication challenge required.',
                    'mfa_verification_required' => true,
                ], 403);
            }
            return redirect()->route('mfa.verify')->with('flash_warning', 'Please complete Two-Factor Authentication to access your account.');
        }

        return $next($request);
    }
}
