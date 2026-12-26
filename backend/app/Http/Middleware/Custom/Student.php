<?php

namespace App\Http\Middleware\Custom;

use Closure;
use App\Helpers\Qs;

class Student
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
        if (Qs::userIsStudent() || Qs::userIsSuperAdmin()) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized action.'], 403);
        }

        return redirect()->route('login');
    }
}
