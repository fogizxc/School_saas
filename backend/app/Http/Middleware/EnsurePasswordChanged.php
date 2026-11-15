<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsurePasswordChanged
{
    /**
     * Handle an incoming request.
     * If the user must change password, restrict navigation to password reset.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && Auth::user()->must_change_password) {
            $currentRoute = $request->route() ? $request->route()->getName() : '';

            $exemptRoutes = [
                'my_account',
                'my_account.change_pass',
                'logout',
                'logout.get',
            ];

            if (!in_array($currentRoute, $exemptRoutes)) {
                return redirect()->route('my_account')->with('flash_danger', 'Security Requirement: You must change your temporary initial password before proceeding.');
            }
        }

        return $next($request);
    }
}
