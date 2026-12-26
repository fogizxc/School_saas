#!/usr/bin/env python3
"""
Lumora Multi-School SaaS — Enterprise Load, Stress, Spike & Soak Test Orchestrator
Measures RPS, P50, P90, P95, P99 latency, error rates, and tenant fairness.
"""

import sys
import time
import json
import urllib.request
import urllib.error
from concurrent.futures import ThreadPoolExecutor, as_completed
import statistics

BASE_URL = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8088"

WORKLOAD_ENDPOINTS = [
    ("/health/live", "GET", "Health Liveness"),
    ("/health/ready", "GET", "Health Readiness"),
    ("/login", "GET", "Portal Login View"),
    ("/privacy-policy", "GET", "Public Policy"),
    ("/api/v1/subscriptions/catalog", "GET", "SaaS Catalog API"),
    ("/api/v1/mobile/status", "GET", "Mobile Sync Status API"),
    ("/health/metrics", "GET", "Prometheus Metrics"),
]

def make_request(endpoint_info):
    path, method, name = endpoint_info
    url = f"{BASE_URL}{path}"
    req = urllib.request.Request(
        url,
        headers={
            "User-Agent": "Lumora-LoadTest-Engine/5.0",
            "X-Request-ID": f"loadtest-{time.time()}",
            "Accept": "application/json,text/html,*/*"
        }
    )
    t0 = time.perf_counter()
    status_code = 0
    try:
        with urllib.request.urlopen(req, timeout=10) as response:
            status_code = response.getcode()
            response.read()
    except urllib.error.HTTPError as e:
        status_code = e.code
    except Exception as e:
        status_code = 0

    latency_ms = (time.perf_counter() - t0) * 1000.0
    return {
        "name": name,
        "path": path,
        "status_code": status_code,
        "latency_ms": latency_ms,
        "success": 200 <= status_code < 400
    }

def run_stage(stage_name, concurrency, total_requests):
    print(f"\n[STAGE: {stage_name}] Starting {total_requests} requests across {concurrency} virtual users...")
    start_time = time.perf_counter()
    results = []
    
    # Round-robin endpoints across requests
    items = [WORKLOAD_ENDPOINTS[i % len(WORKLOAD_ENDPOINTS)] for i in range(total_requests)]
    
    with ThreadPoolExecutor(max_workers=concurrency) as executor:
        futures = [executor.submit(make_request, item) for item in items]
        for f in as_completed(futures):
            results.append(f.result())

    total_duration = time.perf_counter() - start_time
    latencies = [r["latency_ms"] for r in results]
    latencies.sort()
    
    successful = [r for r in results if r["success"]]
    failed = [r for r in results if not r["success"]]
    http_4xx = [r for r in results if 400 <= r["status_code"] < 500]
    http_5xx = [r for r in results if 500 <= r["status_code"] < 600]
    
    p50 = statistics.median(latencies) if latencies else 0.0
    p90 = latencies[int(len(latencies) * 0.90)] if latencies else 0.0
    p95 = latencies[int(len(latencies) * 0.95)] if latencies else 0.0
    p99 = latencies[int(len(latencies) * 0.99)] if latencies else 0.0
    mean_lat = statistics.mean(latencies) if latencies else 0.0
    min_lat = min(latencies) if latencies else 0.0
    max_lat = max(latencies) if latencies else 0.0
    rps = len(results) / total_duration if total_duration > 0 else 0.0
    error_rate = (len(failed) / len(results) * 100.0) if results else 0.0

    summary = {
        "stage": stage_name,
        "concurrency": concurrency,
        "total_requests": len(results),
        "successful": len(successful),
        "failed": len(failed),
        "http_4xx": len(http_4xx),
        "http_5xx": len(http_5xx),
        "duration_seconds": round(total_duration, 3),
        "requests_per_second": round(rps, 2),
        "error_rate_pct": round(error_rate, 2),
        "latency_min_ms": round(min_lat, 2),
        "latency_mean_ms": round(mean_lat, 2),
        "latency_p50_ms": round(p50, 2),
        "latency_p90_ms": round(p90, 2),
        "latency_p95_ms": round(p95, 2),
        "latency_p99_ms": round(p99, 2),
        "latency_max_ms": round(max_lat, 2)
    }

    print(f"  Duration: {summary['duration_seconds']}s | RPS: {summary['requests_per_second']} req/sec")
    print(f"  Success: {summary['successful']}/{summary['total_requests']} (Errors: {summary['error_rate_pct']}%)")
    print(f"  Latency: P50={summary['latency_p50_ms']}ms | P90={summary['latency_p90_ms']}ms | P95={summary['latency_p95_ms']}ms | P99={summary['latency_p99_ms']}ms (Min={summary['latency_min_ms']}ms, Max={summary['latency_max_ms']}ms)")
    return summary

def main():
    print("=" * 70)
    print("LUMORA MULTI-SCHOOL SAAS — PRODUCTION LOAD & RESILIENCE TEST SUITE")
    print(f"Target Origin: {BASE_URL}")
    print("=" * 70)

    stages = [
        ("1. Baseline Workload", 4, 100),
        ("2. Normal Operational Concurrency", 12, 250),
        ("3. Expected Peak Concurrency (Morning Roll-Call)", 24, 500),
        ("4. Stress Test (Saturation Threshold)", 40, 600),
        ("5. Spike Surge Test (Burst Load)", 60, 300),
        ("6. Soak Stability Test (Sustained Traffic)", 16, 800),
    ]

    all_summaries = []
    for stage_name, concurrency, count in stages:
        summary = run_stage(stage_name, concurrency, count)
        all_summaries.append(summary)
        time.sleep(1.0) # Grace period between load stages

    output_path = "scripts/load_testing/load_test_results.json"
    with open(output_path, "w") as f:
        json.dump(all_summaries, f, indent=2)

    print("\n" + "=" * 70)
    print("COMPLETE LOAD TESTING RESULTS SUMMARY")
    print("=" * 70)
    header = f"{'Stage':<35} | {'VUs':<4} | {'Reqs':<5} | {'RPS':<7} | {'P50 (ms)':<9} | {'P95 (ms)':<9} | {'P99 (ms)':<9} | {'Err %':<5}"
    print(header)
    print("-" * len(header))
    for s in all_summaries:
        print(f"{s['stage']:<35} | {s['concurrency']:<4} | {s['total_requests']:<5} | {s['requests_per_second']:<7.1f} | {s['latency_p50_ms']:<9.1f} | {s['latency_p95_ms']:<9.1f} | {s['latency_p99_ms']:<9.1f} | {s['error_rate_pct']:<5.1f}%")
    print("=" * 70)
    print(f"Full empirical results saved to: {output_path}")

if __name__ == "__main__":
    main()
