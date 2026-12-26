<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class EnsureIdempotentFinancialRequest
{
    /**
     * Handle an incoming financial request with strict idempotency protection.
     * Prevents duplicate credit card/POS charges, redundant receipts, and webhook replay loops.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  int  $ttlSeconds
     * @return mixed
     */
    public function handle(Request $request, Closure $next, int $ttlSeconds = 120)
    {
        // Only guard state-mutating requests (POST, PUT, PATCH, DELETE)
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            return $next($request);
        }

        $schoolId = TenantContext::getSchoolId() ?: auth()->user()?->school_id ?: 'platform';

        // Check for explicit Idempotency-Key header, form field, or fallback transaction reference.
        $idempotencyKey = $request->header('Idempotency-Key')
            ?: $request->header('X-Idempotency-Key')
            ?: $request->input('idempotency_key');

        if (!$idempotencyKey) {
            $txRef = $request->input('transaction_reference') ?: $request->input('reference_no');
            if ($txRef && strlen($txRef) >= 6) {
                $idempotencyKey = "tx_ref_{$schoolId}_{$txRef}";
            }
        }

        if (!$idempotencyKey) {
            return $next($request);
        }

        $userId = auth()->id() ?: 'guest';
        $routeScope = $request->method() . ':' . $request->path();
        $cacheKey = 'idempotency:' . hash('sha256', "{$schoolId}|{$userId}|{$routeScope}|{$idempotencyKey}");
        $cached = Cache::get($cacheKey);
        $conflict = fn () => response()->json([
            'error'   => 'Conflict',
            'message' => 'Concurrent duplicate financial transaction in progress. Please wait.',
        ], 409);

        if ($cached) {
            if (($cached['status'] ?? '') === 'in_flight') {
                return $conflict();
            }

            $response = response($cached['content'], $cached['code'], $cached['headers'] ?? []);
            $response->headers->set('X-Idempotent-Replayed', 'true');
            return $response;
        }

        if (!Cache::add($cacheKey, ['status' => 'in_flight'], 30)) {
            return $conflict();
        }

        try {
            $response = $next($request);

            if ($response->getStatusCode() < 500) {
                $headers = [
                    'Content-Type' => $response->headers->get('Content-Type', 'text/html; charset=UTF-8'),
                ];
                if ($response->headers->has('Location')) {
                    $headers['Location'] = $response->headers->get('Location');
                }
                Cache::put($cacheKey, [
                    'status' => 'completed',
                    'code' => $response->getStatusCode(),
                    'content' => $response->getContent(),
                    'headers' => $headers,
                ], $ttlSeconds);
            } else {
                Cache::forget($cacheKey);
            }

            return $response;
        } catch (Throwable $e) {
            Cache::forget($cacheKey);
            throw $e;
        }
    }
}
