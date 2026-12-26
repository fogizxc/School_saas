<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;
use Illuminate\Support\Facades\Auth;

class VerifyCsrfToken extends Middleware
{
    /**
     * Indicates whether the XSRF-TOKEN cookie should be set on the response.
     *
     * @var bool
     */
    protected $addHttpCookie = true;

    /**
     * The URIs that should be excluded from CSRF verification.
     * Note: Stateful cookie-authenticated /api/* requests still require CSRF unless carrying a Bearer token.
     *
     * @var array
     */
    protected $except = [
        'mobile/*',
        'payments/webhook/*',
    ];

    protected function shouldPassThrough($request)
    {
        if ($request->is('api/*') && ($request->bearerToken() || $request->is('api/v1/auth/login', 'api/v1/auth/mfa/*', 'api/v1/payments/webhook/*', 'api/v1/webhooks/*'))) {
            return true;
        }

        if ($request->is('api/*') && !Auth::guard('web')->check()) {
            return true;
        }

        return parent::shouldPassThrough($request);
    }
}
