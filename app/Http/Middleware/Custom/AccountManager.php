<?php

namespace App\Http\Middleware\Custom;

use Closure;
use Illuminate\Support\Facades\Auth;

class AccountManager
{
    /**
     * Only account_manager users (or super_admin) can access.
     */
    public function handle($request, Closure $next)
    {
        return (Auth::check() && in_array(Auth::user()->user_type, ['account_manager', 'super_admin']))
            ? $next($request)
            : redirect()->route('login');
    }
}
