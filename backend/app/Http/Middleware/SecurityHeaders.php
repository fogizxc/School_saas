<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    /**
     * Handle an incoming request and enforce enterprise HTTP security headers.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (isset($response->headers)) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->remove('X-XSS-Protection');
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

            // Apply Content Security Policy strictly to HTML/web document responses (not API JSON payloads)
            if (!$request->is('api/*') && !$request->expectsJson()) {
                $csp = "default-src 'self'; "
                    . "script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com https://checkout.razorpay.com; "
                    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
                    . "font-src 'self' https://fonts.gstatic.com data:; "
                    . "img-src 'self' data: blob: https:; "
                    . "frame-src 'self' https://api.razorpay.com https://checkout.razorpay.com https://challenges.cloudflare.com; "
                    . "frame-ancestors 'self'; "
                    . "object-src 'none'; "
                    . "base-uri 'self'; "
                    . "form-action 'self' https://api.razorpay.com https://checkout.razorpay.com; "
                    . "connect-src 'self' https://challenges.cloudflare.com https://api.razorpay.com https://lumberjack.razorpay.com https://checkout.razorpay.com;";
                $response->headers->set('Content-Security-Policy', $csp);
            }

            // Conditionally enforce Strict-Transport-Security on HTTPS/Cloudflare connections
            if ($request->isSecure() || $request->header('X-Forwarded-Proto') === 'https') {
                $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            }
        }

        return $response;
    }
}
