<?php

namespace App\Http\Middleware\Custom;

use Closure;
use App\Helpers\Qs;

class AccountManager
{
    /**
     * Only account_manager users (or super_admin) can access.
     */
    public function handle($request, Closure $next)
    {
        if (Qs::userIsAccountManager() || Qs::userIsSuperAdmin()) {
            return $next($request);
        }

        if (auth()->check()) {
            abort(403, 'Unauthorized access to Account Manager portal.');
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized action.'], 403);
        }

        return redirect()->route('login');
    }
}
