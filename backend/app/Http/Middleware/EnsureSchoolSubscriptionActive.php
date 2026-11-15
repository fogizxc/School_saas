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

        // Guest or Platform Super Admin bypasses subscription gate
        if (!$user || $user->user_type === 'super_admin') {
            return $next($request);
        }

        $school = TenantContext::getSchool();
        if (!$school && $user->school_id) {
            $school = \App\Models\School::find($user->school_id);
        }

        if (!$school) {
            return $next($request);
        }

        // Check subscription status
        if (!$school->isSubscriptionActive()) {
            // Allow access to subscription routes, logout, and my_account
            $allowedRoutes = [
                'school.subscription',
                'school.subscription.update',
                'logout',
                'my_account',
            ];

            if (in_array($request->route()?->getName(), $allowedRoutes)) {
                return $next($request);
            }

            if ($user->user_type === 'admin') {
                return redirect()->route('school.subscription')->with('flash_danger', 'Notice: Your school subscription is inactive or expired. Please renew your subscription below to resume all school services.');
            }

            // For other users (teachers, parents, students)
            return response()->view('errors.subscription_expired', compact('school'), 402);
        }

        return $next($request);
    }
}
