<?php

namespace App\Http\Middleware\Custom;

use Closure;
use Illuminate\Support\Facades\Auth;

class Principal
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        return (Auth::check() && in_array(Auth::user()->user_type, ['principal', 'school_owner', 'admin', 'super_admin', 'software_owner']))
            ? $next($request)
            : redirect()->route('login');
    }
}
