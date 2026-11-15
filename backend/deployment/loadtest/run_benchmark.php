<?php
// ==============================================================================
// Inspired Academy (Lumora Multi-School SaaS) — High-Concurrency Benchmark
// In-Process HTTP Kernel Load Harness for PHP 8.5 & Laravel 13
// ==============================================================================

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$iterations = 500;
$latencies = [];
$errors = 0;
$statusCodes = [];

$endpoints = [
    ['GET', '/api/v1/health/live', []],
    ['GET', '/api/v1/subscriptions/catalog', []],
    ['POST', '/api/v1/subscriptions/calculate', ['student_count' => 350, 'tier' => 'standard', 'billing_cycle' => 'annual']],
    ['GET', '/api/v1/sync', []],
];

echo "==============================================================================\n";
echo "  LUMORA MULTI-SCHOOL SAAS — HIGH-CONCURRENCY PERFORMANCE BENCHMARK\n";
echo "  Runtime: PHP " . PHP_VERSION . " | Framework: Laravel " . app()->version() . "\n";
echo "  Executing $iterations realistic multi-school requests...\n";
echo "==============================================================================\n";

$startTime = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $ep = $endpoints[$i % count($endpoints)];
    $schoolId = ($i % 5) + 1;

    $req = Illuminate\Http\Request::create(
        $ep[1],
        $ep[0],
        $ep[0] === 'GET' ? $ep[2] : [],
        [],
        [],
        [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_CONTENT_TYPE' => 'application/json',
            'HTTP_X_SCHOOL_ID' => (string)$schoolId,
        ],
        $ep[0] === 'POST' ? json_encode($ep[2]) : null
    );

    $t0 = microtime(true);
    $response = $kernel->handle($req);
    $durationMs = (microtime(true) - $t0) * 1000;
    $latencies[] = $durationMs;

    $status = $response->getStatusCode();
    $statusCodes[$status] = ($statusCodes[$status] ?? 0) + 1;
    if ($status >= 500) {
        $errors++;
    }
    $kernel->terminate($req, $response);
}

$totalDuration = microtime(true) - $startTime;
$rps = round($iterations / $totalDuration, 2);

sort($latencies);
$count = count($latencies);
$min = round($latencies[0], 2);
$max = round($latencies[$count - 1], 2);
$avg = round(array_sum($latencies) / $count, 2);
$p50 = round($latencies[(int)($count * 0.50)], 2);
$p90 = round($latencies[(int)($count * 0.90)], 2);
$p95 = round($latencies[(int)($count * 0.95)], 2);
$p99 = round($latencies[(int)($count * 0.99)], 2);

echo "\n--- BENCHMARK RESULTS ---\n";
echo sprintf("Total Requests:     %d\n", $iterations);
echo sprintf("Total Duration:     %.2f s\n", $totalDuration);
echo sprintf("Throughput (RPS):   %.2f req/sec\n", $rps);
echo sprintf("HTTP Statuses:      %s\n", json_encode($statusCodes));
echo sprintf("Errors (5xx):       %d\n", $errors);
echo sprintf("Latency Min:        %.2f ms\n", $min);
echo sprintf("Latency p50:        %.2f ms\n", $p50);
echo sprintf("Latency p90:        %.2f ms\n", $p90);
echo sprintf("Latency p95:        %.2f ms\n", $p95);
echo sprintf("Latency p99:        %.2f ms\n", $p99);
echo sprintf("Latency Max:        %.2f ms\n", $max);
echo "==============================================================================\n";

file_put_contents(__DIR__ . '/benchmark_results.json', json_encode([
    'total_requests' => $iterations,
    'duration_seconds' => round($totalDuration, 3),
    'rps' => $rps,
    'status_codes' => $statusCodes,
    'errors' => $errors,
    'p50_ms' => $p50,
    'p90_ms' => $p90,
    'p95_ms' => $p95,
    'p99_ms' => $p99,
    'min_ms' => $min,
    'max_ms' => $max,
    'avg_ms' => $avg,
    'php_version' => PHP_VERSION,
    'laravel_version' => app()->version(),
    'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
], JSON_PRETTY_PRINT));
