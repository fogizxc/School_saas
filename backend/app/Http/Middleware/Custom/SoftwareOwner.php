<?php

namespace App\Http\Middleware\Custom;

use Closure;
use App\Helpers\Qs;

class SoftwareOwner
{
    /**
     * Only the platform super_admin / software_owner can access.
     */
    public function handle($request, Closure $next)
    {
        if (Qs::userIsSoftwareOwner() || Qs::userIsSuperAdmin()) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized action.'], 403);
        }

        return redirect()->route('login');
    }
}
