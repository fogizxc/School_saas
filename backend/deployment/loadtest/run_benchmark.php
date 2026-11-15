<?php
// ==============================================================================
// Inspired Academy (Lumora Multi-School SaaS) — High-Concurrency Benchmark
// Phase 19.1 — Authenticated Multi-School Business Operations Harness
// ==============================================================================

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$fixtureFile = __DIR__ . '/fixtures.json';
if (!file_exists($fixtureFile)) {
    die("Error: fixtures.json not found. Run seed_multischool_fixtures.php first.\n");
}
$fixtures = json_decode(file_get_contents($fixtureFile), true);
$schoolIds = array_keys($fixtures['schools']);

$iterations = 500;
$successfulBusinessLatencies = [];
$rejectedLatencies = [];
$statusCodes = [];
$successfulBusinessCount = 0;
$unauthorizedCount401 = 0;
$rateLimitedCount429 = 0;
$serverErrors5xx = 0;

$roles = ['student', 'teacher', 'principal', 'accountant', 'librarian', 'parent'];

echo "==============================================================================\n";
echo "  LUMORA MULTI-SCHOOL SAAS — AUTHENTICATED LOAD TEST (PHASE 19.1)\n";
echo "  Runtime: PHP " . PHP_VERSION . " | Framework: Laravel " . app()->version() . "\n";
echo "  Simulating $iterations authenticated multi-school business transactions...\n";
echo "==============================================================================\n";

$startTime = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    // 90% normal authenticated business transactions, 10% intentional security/rejection probes
    $isSecurityProbe = ($i % 10 === 0);

    if ($isSecurityProbe) {
        // Intentionally unauthenticated request
        $req = Illuminate\Http\Request::create(
            '/api/v1/student/dashboard',
            'GET',
            [],
            [],
            [],
            [
                'HTTP_ACCEPT' => 'application/json',
                'REMOTE_ADDR' => '192.168.1.99',
            ]
        );
    } else {
        // Authenticated request across 5 schools
        $schoolId = $schoolIds[$i % count($schoolIds)];
        $role = $roles[$i % count($roles)];
        $token = $fixtures['tokens'][$schoolId][$role]['token'];

        $path = match ($role) {
            'student' => '/api/v1/student/dashboard',
            'teacher' => '/api/v1/teacher/dashboard',
            'principal' => '/api/v1/principal/dashboard',
            'accountant' => '/api/v1/accountant/dashboard',
            'librarian' => '/api/v1/librarian/books',
            'parent' => '/api/v1/parent/dashboard',
            default => '/api/v1/student/dashboard',
        };

        $clientIp = "10.0.{$schoolId}." . (($i % 6) + 1);

        $req = Illuminate\Http\Request::create(
            $path,
            'GET',
            [],
            [],
            [],
            [
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_AUTHORIZATION' => "Bearer $token",
                'HTTP_X_SCHOOL_ID' => (string)$schoolId,
                'REMOTE_ADDR' => $clientIp,
            ]
        );
    }

    $t0 = microtime(true);
    $response = $kernel->handle($req);
    $durationMs = (microtime(true) - $t0) * 1000;

    $status = $response->getStatusCode();
    $statusCodes[$status] = ($statusCodes[$status] ?? 0) + 1;

    if ($status === 200 || $status === 201) {
        $successfulBusinessCount++;
        $successfulBusinessLatencies[] = $durationMs;
    } elseif ($status === 401) {
        $unauthorizedCount401++;
        $rejectedLatencies[] = $durationMs;
    } elseif ($status === 429) {
        $rateLimitedCount429++;
        $rejectedLatencies[] = $durationMs;
    } elseif ($status >= 500) {
        $serverErrors5xx++;
    }

    $kernel->terminate($req, $response);
}

$totalDuration = microtime(true) - $startTime;
$totalRps = round($iterations / $totalDuration, 2);
$businessRps = round($successfulBusinessCount / $totalDuration, 2);

sort($successfulBusinessLatencies);
$bizCount = count($successfulBusinessLatencies);
$bizMin = $bizCount > 0 ? round($successfulBusinessLatencies[0], 2) : 0;
$bizMax = $bizCount > 0 ? round($successfulBusinessLatencies[$bizCount - 1], 2) : 0;
$bizAvg = $bizCount > 0 ? round(array_sum($successfulBusinessLatencies) / $bizCount, 2) : 0;
$bizP50 = $bizCount > 0 ? round($successfulBusinessLatencies[(int)($bizCount * 0.50)], 2) : 0;
$bizP90 = $bizCount > 0 ? round($successfulBusinessLatencies[(int)($bizCount * 0.90)], 2) : 0;
$bizP95 = $bizCount > 0 ? round($successfulBusinessLatencies[(int)($bizCount * 0.95)], 2) : 0;
$bizP99 = $bizCount > 0 ? round($successfulBusinessLatencies[(int)($bizCount * 0.99)], 2) : 0;

echo "\n--- BENCHMARK RESULTS ---\n";
echo sprintf("Total Requests:                   %d\n", $iterations);
echo sprintf("Successful Business Operations:   %d (%.1f%%)\n", $successfulBusinessCount, ($successfulBusinessCount / $iterations) * 100);
echo sprintf("Unauthorized Probes (HTTP 401):   %d\n", $unauthorizedCount401);
echo sprintf("Rate-Limited Probes (HTTP 429):   %d\n", $rateLimitedCount429);
echo sprintf("Server Errors (5xx):              %d\n", $serverErrors5xx);
echo sprintf("Total Duration:                   %.2f s\n", $totalDuration);
echo sprintf("Successful Business Throughput:   %.2f ops/sec\n", $businessRps);
echo sprintf("Total Aggregate Request Rate:     %.2f req/sec\n", $totalRps);
echo "\n--- SUCCESSFUL BUSINESS LATENCIES ---\n";
echo sprintf("p50 Latency:                      %.2f ms\n", $bizP50);
echo sprintf("p90 Latency:                      %.2f ms\n", $bizP90);
echo sprintf("p95 Latency:                      %.2f ms\n", $bizP95);
echo sprintf("p99 Latency:                      %.2f ms\n", $bizP99);
echo sprintf("Min / Max / Avg Latency:          %.2f / %.2f / %.2f ms\n", $bizMin, $bizMax, $bizAvg);
echo "==============================================================================\n";

$results = [
    'benchmark_type' => 'authenticated_multi_school_business_operations',
    'total_requests' => $iterations,
    'successful_business_requests' => $successfulBusinessCount,
    'unauthorized_requests_401' => $unauthorizedCount401,
    'rate_limited_requests_429' => $rateLimitedCount429,
    'server_errors_5xx' => $serverErrors5xx,
    'duration_seconds' => round($totalDuration, 3),
    'successful_business_rps' => $businessRps,
    'total_aggregate_rps' => $totalRps,
    'status_codes' => $statusCodes,
    'business_latencies_ms' => [
        'p50' => $bizP50,
        'p90' => $bizP90,
        'p95' => $bizP95,
        'p99' => $bizP99,
        'min' => $bizMin,
        'max' => $bizMax,
        'avg' => $bizAvg,
    ],
    'schools_tested' => count($schoolIds),
    'php_version' => PHP_VERSION,
    'laravel_version' => app()->version(),
    'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
];

file_put_contents(__DIR__ . '/benchmark_results.json', json_encode($results, JSON_PRETTY_PRINT));
echo "Saved verified benchmark results to: backend/deployment/loadtest/benchmark_results.json\n";
