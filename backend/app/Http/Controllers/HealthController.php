<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class HealthController extends Controller
{
    /**
     * Kubernetes / Cloudflare Liveness Probe.
     * Verifies that the PHP runtime and web worker are executing.
     */
    public function live(): JsonResponse
    {
        return response()->json([
            'status' => 'UP',
            'service' => 'lumora-multi-school-saas',
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
        ], 200);
    }

    /**
     * Kubernetes / Cloudflare Readiness Probe.
     * Verifies that essential dependencies (Database, Cache, Filesystem) are operable.
     */
    public function ready(): JsonResponse
    {
        $dbStatus = false;
        $dbLatencyMs = null;
        $cacheStatus = false;
        $diskStatus = false;

        // 1. Database Check
        try {
            $t0 = microtime(true);
            DB::connection()->select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $t0) * 1000, 2);
            $dbStatus = true;
        } catch (\Throwable $e) {
            $dbStatus = false;
        }

        // 2. Cache Check
        try {
            $cacheKey = 'health_check_' . microtime(true);
            Cache::put($cacheKey, 1, 10);
            $cacheStatus = (Cache::get($cacheKey) === 1);
            Cache::forget($cacheKey);
        } catch (\Throwable $e) {
            $cacheStatus = false;
        }

        // 3. Storage Check
        try {
            $diskStatus = is_writable(storage_path('framework/views'));
        } catch (\Throwable $e) {
            $diskStatus = false;
        }

        $isHealthy = $dbStatus && $cacheStatus && $diskStatus;
        $statusCode = $isHealthy ? 200 : 503;

        return response()->json([
            'status' => $isHealthy ? 'READY' : 'DEGRADED',
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'checks' => [
                'database' => [
                    'status' => $dbStatus ? 'UP' : 'DOWN',
                    'latency_ms' => $dbLatencyMs,
                ],
                'cache' => [
                    'status' => $cacheStatus ? 'UP' : 'DOWN',
                ],
                'storage' => [
                    'status' => $diskStatus ? 'UP' : 'DOWN',
                ],
            ],
        ], $statusCode);
    }

    /**
     * Comprehensive Application Health & Operational Telemetry.
     * Restricted to authenticated monitoring agents or private network VPC IPs.
     */
    public function status(Request $request): JsonResponse
    {
        if (!$this->authorizeTelemetry($request)) {
            return response()->json(['error' => 'Unauthorized telemetry access.'], 403);
        }

        $diskFreeBytes = @disk_free_space(base_path());
        $diskTotalBytes = @disk_total_space(base_path());

        return response()->json([
            'application' => 'Inspired Academy — Lumora SaaS',
            'version' => config('app.version', '5.0.0-release'),
            'environment' => config('app.env'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database_driver' => config('database.default'),
            'cache_driver' => config('cache.default'),
            'queue_connection' => config('queue.default'),
            'disk_storage' => [
                'free_gb' => $diskFreeBytes ? round($diskFreeBytes / (1024 * 1024 * 1024), 2) : null,
                'total_gb' => $diskTotalBytes ? round($diskTotalBytes / (1024 * 1024 * 1024), 2) : null,
            ],
            'memory_usage_mb' => round(memory_get_usage(true) / (1024 * 1024), 2),
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
        ]);
    }

    /**
     * Prometheus Metric Exporter for SRE & Infrastructure Telemetry.
     * Restricted to authenticated scrapers or private VPC subnet.
     */
    public function metrics(Request $request): Response
    {
        if (!$this->authorizeTelemetry($request)) {
            return response('Unauthorized telemetry access.', 403, ['Content-Type' => 'text/plain']);
        }

        $dbUp = 0;
        $dbLatencyMs = 0;
        try {
            $t0 = microtime(true);
            DB::connection()->select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $t0) * 1000, 2);
            $dbUp = 1;
        } catch (\Throwable $e) {
            $dbUp = 0;
        }

        $memBytes = memory_get_usage(true);
        $memPeakBytes = memory_get_peak_usage(true);
        $diskFree = @disk_free_space(base_path()) ?: 0;

        $payload = implode("\n", [
            '# HELP lumora_up Application availability status (1 = UP, 0 = DOWN)',
            '# TYPE lumora_up gauge',
            'lumora_up 1',
            '',
            '# HELP lumora_db_up Database connection status (1 = UP, 0 = DOWN)',
            '# TYPE lumora_db_up gauge',
            "lumora_db_up {$dbUp}",
            '',
            '# HELP lumora_db_latency_ms Database ping latency in milliseconds',
            '# TYPE lumora_db_latency_ms gauge',
            "lumora_db_latency_ms {$dbLatencyMs}",
            '',
            '# HELP lumora_memory_usage_bytes Current PHP process memory usage in bytes',
            '# TYPE lumora_memory_usage_bytes gauge',
            "lumora_memory_usage_bytes {$memBytes}",
            '',
            '# HELP lumora_memory_peak_bytes Peak PHP process memory usage in bytes',
            '# TYPE lumora_memory_peak_bytes gauge',
            "lumora_memory_peak_bytes {$memPeakBytes}",
            '',
            '# HELP lumora_disk_free_bytes Available free disk space in bytes',
            '# TYPE lumora_disk_free_bytes gauge',
            "lumora_disk_free_bytes {$diskFree}",
            '',
        ]);

        return response($payload, 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Determine if request is authorized to view deep telemetry.
     */
    protected function authorizeTelemetry(Request $request): bool
    {
        $token = env('MONITORING_SECRET_TOKEN');
        if (!empty($token)) {
            return $request->header('X-Monitoring-Token') === $token || $request->bearerToken() === $token;
        }

        // When token not explicitly configured, restrict to local / RFC 1918 private VPC addresses
        $ip = $request->ip();
        if (in_array($ip, ['127.0.0.1', '::1'])) {
            return true;
        }

        foreach (['10.', '192.168.', '172.16.', '172.17.', '172.18.', '172.19.', '172.20.', '172.21.', '172.22.', '172.23.', '172.24.', '172.25.', '172.26.', '172.27.', '172.28.', '172.29.', '172.30.', '172.31.'] as $subnet) {
            if (str_starts_with($ip, $subnet)) {
                return true;
            }
        }

        return false;
    }
}
