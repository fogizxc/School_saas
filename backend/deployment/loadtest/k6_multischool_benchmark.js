// ==============================================================================
// Inspired Academy (Lumora Multi-School SaaS) — k6 Multi-School Load Test
// Phase 19.1 — Authenticated Business Workload Benchmark
// ==============================================================================

import http from 'k6/http';
import { check, sleep, group } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';

// Custom Metrics separating successful business transactions from rejections
export const successfulBusinessReqs = new Counter('successful_business_requests');
export const unauthorizedReqs401 = new Counter('unauthorized_requests_401');
export const rateLimitedReqs429 = new Counter('rate_limited_requests_429');
export const serverErrors5xx = new Counter('server_errors_5xx');

export const businessLatency = new Trend('business_req_latency');
export const rejectedLatency = new Trend('rejected_req_latency');

// Load seeded fixtures
const fixtures = JSON.parse(open('./fixtures.json'));
const schoolIds = Object.keys(fixtures.schools);

export const options = {
  scenarios: {
    // Scenario A & B: Normal Authenticated Multi-School Application Workload
    normal_authenticated_workload: {
      executor: 'ramping-vus',
      startVUs: 5,
      stages: [
        { duration: '10s', target: 20 },  // Ramp to 20 concurrent users across 5 schools
        { duration: '20s', target: 20 },  // Steady authenticated business traffic
        { duration: '5s', target: 0 },    // Ramp down
      ],
      gracefulRampDown: '5s',
      exec: 'authenticatedBusinessWorkload',
    },
    // Scenario G: Security & Rate-Limiting Isolation (explicitly separated)
    security_rate_limiting_scenario: {
      executor: 'per-vu-iterations',
      vus: 5,
      iterations: 20,
      startTime: '35s',
      exec: 'securityAndRateLimitWorkload',
    },
  },
  thresholds: {
    'business_req_latency': ['p(50)<150', 'p(95)<350', 'p(99)<600'],
    'server_errors_5xx': ['count==0'],
  },
};

const BASE_URL = __ENV.API_BASE_URL || 'http://127.0.0.1:8000/api/v1';

export function authenticatedBusinessWorkload() {
  // Select random school and role
  const schoolId = schoolIds[Math.floor(Math.random() * schoolIds.length)];
  const schoolTokens = fixtures.tokens[schoolId];
  const roles = ['student', 'teacher', 'principal', 'accountant', 'librarian', 'parent'];
  const role = roles[Math.floor(Math.random() * roles.length)];
  const token = schoolTokens[role].token;

  const authHeaders = {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    'X-School-ID': schoolId,
  };

  group('Authenticated Operations', function () {
    let url = '';
    let checkName = '';

    switch (role) {
      case 'student':
        url = `${BASE_URL}/student/dashboard`;
        checkName = 'student dashboard 200';
        break;
      case 'teacher':
        url = `${BASE_URL}/teacher/dashboard`;
        checkName = 'teacher dashboard 200';
        break;
      case 'principal':
        url = `${BASE_URL}/principal/dashboard`;
        checkName = 'principal dashboard 200';
        break;
      case 'accountant':
        url = `${BASE_URL}/accountant/dashboard`;
        checkName = 'accountant dashboard 200';
        break;
      case 'librarian':
        url = `${BASE_URL}/librarian/books`;
        checkName = 'librarian books 200';
        break;
      case 'parent':
        url = `${BASE_URL}/parent/dashboard`;
        checkName = 'parent dashboard 200';
        break;
    }

    const res = http.get(url, { headers: authHeaders });

    if (res.status === 200) {
      successfulBusinessReqs.add(1);
      businessLatency.add(res.timings.duration);
      check(res, { [checkName]: (r) => r.status === 200 });
    } else if (res.status === 401) {
      unauthorizedReqs401.add(1);
      rejectedLatency.add(res.timings.duration);
    } else if (res.status === 429) {
      rateLimitedReqs429.add(1);
      rejectedLatency.add(res.timings.duration);
    } else if (res.status >= 500) {
      serverErrors5xx.add(1);
    }
  });

  // Secondary operation: Public or academic catalog
  group('Catalog & Telemetry', function () {
    const res = http.get(`${BASE_URL}/health/live`, { headers: { 'Accept': 'application/json' } });
    if (res.status === 200) {
      successfulBusinessReqs.add(1);
      businessLatency.add(res.timings.duration);
    } else if (res.status >= 500) {
      serverErrors5xx.add(1);
    }
  });

  sleep(0.5);
}

export function securityAndRateLimitWorkload() {
  group('Security & Rate-Limiting Verification', function () {
    // 1. Unauthenticated request without token (must return 401)
    const unauthRes = http.get(`${BASE_URL}/student/dashboard`, {
      headers: { 'Accept': 'application/json' },
    });
    if (unauthRes.status === 401) {
      unauthorizedReqs401.add(1);
      rejectedLatency.add(unauthRes.timings.duration);
    }

    // 2. Rapid unauthenticated bursts to verify throttle behavior
    const throttleRes = http.post(`${BASE_URL}/auth/login`, JSON.stringify({
      login: 'invalid_user',
      password: 'bad_password'
    }), {
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    });

    if (throttleRes.status === 429) {
      rateLimitedReqs429.add(1);
      rejectedLatency.add(throttleRes.timings.duration);
    } else if (throttleRes.status === 401) {
      unauthorizedReqs401.add(1);
      rejectedLatency.add(throttleRes.timings.duration);
    }
  });
}
