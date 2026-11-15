<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RequestCorrelationMiddleware
{
    /**
     * Handle an incoming request, assigning and propagating a unique Request Correlation ID.
     * Compatible with Cloudflare CF-Ray and enterprise observability tooling.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $requestId = $request->header('X-Request-ID')
            ?: $request->header('CF-Ray')
            ?: (string) Str::uuid();

        $request->attributes->set('request_id', $requestId);

        if (method_exists(Log::class, 'withContext')) {
            Log::withContext([
                'request_id' => $requestId,
                'ip' => $request->ip(),
                'method' => $request->method(),
                'uri' => $request->getRequestUri(),
            ]);
        }

        $response = $next($request);

        if (isset($response->headers)) {
            $response->headers->set('X-Request-ID', $requestId);
        }

        return $response;
    }
}
