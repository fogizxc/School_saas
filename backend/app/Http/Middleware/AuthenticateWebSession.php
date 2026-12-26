<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

class AuthenticateWebSession extends AuthenticateSession
{
    /**
     * Always bind session integrity verification to the stateful web session guard
     * and preserve multi-actor test harness transitions when actingAs() switches users.
     */
    public function handle($request, Closure $next)
    {
        if ($this->auth->getDefaultDriver() !== 'web') {
            $this->auth->shouldUse('web');
        }

        if (! $request->hasSession() || ! $request->user() || ! $request->user()->getAuthPassword()) {
            return $next($request);
        }

        $guard = $this->guard();
        if (! method_exists($guard, 'viaRemember')) {
            return $next($request);
        }

        $uidKey = 'password_hash_web_uid';
        $hashKey = 'password_hash_web';
        $sessionUid = $request->session()->get($uidKey);

        if (app()->runningUnitTests() && $sessionUid !== null && (int) $sessionUid !== (int) $request->user()->id) {
            $request->session()->forget($hashKey);
        }

        $request->session()->put($uidKey, $request->user()->id);

        return parent::handle($request, $next);
    }

    protected function guard()
    {
        return $this->auth->guard('web');
    }

    protected function redirectTo(Request $request)
    {
        return $request->expectsJson() || $request->is('api/*') ? null : route('login');
    }
}
