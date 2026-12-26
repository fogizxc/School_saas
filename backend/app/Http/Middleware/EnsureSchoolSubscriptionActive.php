<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureSchoolSubscriptionActive
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        // Guest, Platform Super Admin, Software Owner & Account Manager bypass tenant subscription gate
        if (!$user || in_array($user->user_type, ['super_admin', 'software_owner', 'account_manager'])) {
            return $next($request);
        }

        $school = TenantContext::getSchool();
        if (!$school && $user->school_id) {
            $school = \App\Models\School::find($user->school_id);
        }

        if (!$school) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'No active institutional tenant is bound to your account.',
                ], 403);
            }
            abort(403, 'Institutional tenant context missing or unassigned.');
        }

        // Check subscription status
        if (!$school->isSubscriptionActive()) {
            // Allow access to subscription/billing/auth/account routes
            $routeName = (string) ($request->route()?->getName() ?? '');
            $allowedPrefixes = [
                'school.subscription',
                'owner.subscription',
                'owner.offline_commission',
                'logout',
                'my_account',
                'mfa.',
                'password.',
            ];

            foreach ($allowedPrefixes as $prefix) {
                if (str_starts_with($routeName, $prefix)) {
                    return $next($request);
                }
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                if ($request->is('api/v1/school-owner/subscription*') || $request->is('api/v1/subscriptions*')) {
                    return $next($request);
                }
                return response()->json([
                    'ok'      => false,
                    'message' => 'Your institutional subscription is inactive or expired. Please renew to restore API access.',
                ], 402);
            }

            if ($user->user_type === 'school_owner') {
                return redirect()->route('owner.subscription')->with('flash_danger', 'Your institutional subscription is inactive or expired. Please renew below to restore portal access.');
            }

            if ($user->user_type === 'admin') {
                return redirect()->route('school.subscription')->with('flash_danger', 'Notice: Your school subscription is inactive or expired. Please renew your subscription below to resume all school services.');
            }

            // For other users (teachers, parents, students, staff)
            return response()->view('errors.subscription_expired', compact('school'), 402);
        }

        return $next($request);
    }
}
