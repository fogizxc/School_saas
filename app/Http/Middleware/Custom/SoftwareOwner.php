<?php

namespace App\Http\Middleware\Custom;

use Closure;
use Illuminate\Support\Facades\Auth;

class SoftwareOwner
{
    /**
     * Only the platform super_admin (the SaaS owner) can access.
     */
    public function handle($request, Closure $next)
    {
        return (Auth::check() && in_array(Auth::user()->user_type, ['super_admin', 'software_owner']))
            ? $next($request)
            : redirect()->route('login');
    }
}
