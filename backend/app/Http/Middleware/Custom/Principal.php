<?php

namespace App\Http\Middleware\Custom;

use Closure;
use App\Helpers\Qs;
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
        $user = Qs::getActiveUser();
        if ($user && in_array($user->user_type, ['principal', 'school_owner', 'admin', 'super_admin', 'software_owner'])) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized action.'], 403);
        }

        return redirect()->route('login');
    }
}
