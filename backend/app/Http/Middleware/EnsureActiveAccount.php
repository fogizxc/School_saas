<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActiveAccount
{
    /**
     * Immediately terminate requests for deactivated/inactive accounts across Web and API guards.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('web')->user() ?: (Auth::guard('api')->user() ?: $request->user());

        if ($user && in_array($user->status ?? 'active', ['inactive', 'suspended'], true)) {
            $user->api_token = null;
            $user->remember_token = null;
            $user->save();
            \App\Models\ApiDeviceToken::where('user_id', $user->id)->delete();

            if (Auth::guard('web')->check() && $request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This account has been deactivated. Contact school or platform administration.',
                ], 401);
            }

            return redirect()->route('login')
                ->withErrors(['identity' => 'This account has been deactivated. Contact school or platform administration.']);
        }

        return $next($request);
    }
}
