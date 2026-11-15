// ==============================================================================
// Inspired Academy (Lumora Multi-School SaaS) — k6 Multi-School Load Test
// Section 14 — Realistic Multi-Tenant Performance Benchmark
// ==============================================================================

import http from 'k6/http';
import { check, sleep, group } from 'k6';
import { Rate, Trend } from 'k6/metrics';

// Custom Metrics
export const errorRate = new Rate('errors');
export const apiDuration = new Trend('api_latency');

export const options = {
  stages: [
    { duration: '30s', target: 20 },  // Ramp-up to 20 VUs
    { duration: '1m', target: 50 },   // Steady traffic at 50 VUs across multiple schools
    { duration: '30s', target: 100 },  // Peak traffic spike at 100 VUs
    { duration: '30s', target: 0 },    // Ramp-down to 0
  ],
  thresholds: {
    'http_req_duration': ['p(95)<500', 'p(99)<1000'], // 95% of requests under 500ms
    'errors': ['rate<0.01'],                          // Less than 1% error rate
  },
};

const BASE_URL = __ENV.API_BASE_URL || 'http://127.0.0.1:8000/api/v1';

// Multi-School Fixtures
const SCHOOL_IDS = [1, 2, 3, 4, 5];
const ROLES = ['student', 'teacher', 'principal', 'accountant', 'parent'];

export default function () {
  const schoolId = SCHOOL_IDS[Math.floor(Math.random() * SCHOOL_IDS.length)];
  const role = ROLES[Math.floor(Math.random() * ROLES.length)];

  const params = {
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-School-ID': schoolId.toString(),
      'X-Active-Role': role,
    },
  };

  group('Public & Health Probes', function () {
    const res = http.get(`${BASE_URL}/health/live`, params);
    check(res, { 'live probe 200': (r) => r.status === 200 }) || errorRate.add(1);
    apiDuration.add(res.timings.duration);
  });

  group('Subscription Catalog', function () {
    const res = http.get(`${BASE_URL}/subscriptions/catalog`, params);
    check(res, { 'catalog 200': (r) => r.status === 200 }) || errorRate.add(1);
    apiDuration.add(res.timings.duration);
  });

  group('Dynamic Fee Estimator', function () {
    const payload = JSON.stringify({
      student_count: 450,
      tier: 'enterprise',
      billing_cycle: 'annual'
    });
    const res = http.post(`${BASE_URL}/subscriptions/calculate`, payload, params);
    check(res, { 'calculate 200': (r) => r.status === 200 }) || errorRate.add(1);
    apiDuration.add(res.timings.duration);
  });

  group('Sync & Telemetry', function () {
    const res = http.get(`${BASE_URL}/sync`, params);
    check(res, { 'sync 200': (r) => r.status === 200 }) || errorRate.add(1);
    apiDuration.add(res.timings.duration);
  });

  sleep(1);
}
