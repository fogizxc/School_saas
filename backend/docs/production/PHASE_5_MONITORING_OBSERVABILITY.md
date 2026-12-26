# PHASE 5 — MONITORING, OBSERVABILITY & SRE RUNBOOK
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `PHASE_5_MONITORING_OBSERVABILITY`  
**Date:** November 15, 2026  
**Auditor:** Site Reliability Engineer & Infrastructure Architect  
**Status:** Health Endpoints Implemented & Alerting Matrix Codified  

---

## 1. Observability Architecture Overview

The Lumora observability framework establishes full-stack operational visibility across the application lifecycle:

```mermaid
flowchart LR
    Origin["Lumora SaaS Origin Node"]
    Logger["Structured Monolog Logger (JSON + PII Redaction)"]
    Trace["Request Correlation Middleware (X-Request-ID)"]
    Exporter["Prometheus Metrics Exporter (/health/metrics)"]
    Probes["Health & Readiness Probes (/health/ready, /live)"]
    Cloudflare["Cloudflare Edge Synthetic Probes"]
    Prometheus["Prometheus / Datadog Agent"]
    PagerDuty["SRE On-Call (PagerDuty / Opsgenie)"]

    Origin --> Logger
    Origin --> Trace
    Origin --> Exporter
    Origin --> Probes
    Exporter --> Prometheus
    Probes --> Cloudflare
    Prometheus -->|Alarm Breach| PagerDuty
    Cloudflare -->|Origin Down| PagerDuty
```

---

## 2. Structured Logging & Request Correlation

### 2.1. Request Correlation ID (`X-Request-ID`)
Implemented in [`app/Http/Middleware/RequestCorrelationMiddleware.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/app/Http/Middleware/RequestCorrelationMiddleware.php):
* Assigns or preserves a unique correlation UUID for every HTTP request.
* Inherits Cloudflare `CF-Ray` header when available.
* Injects `request_id`, client IP, HTTP method, and URI into the logger context.
* Returns `X-Request-ID` in HTTP response headers, allowing administrators and customers to reference exact server log entries when reporting anomalies.

### 2.2. Strict Sensitive Data Redaction
In accordance with OWASP ASVS Chapter 8 and DPDP Act 2023, log outputs automatically redact:
* User passwords and password confirmation fields (`password`, `password_confirmation`).
* Two-factor authentication TOTP tokens and recovery codes (`otp`, `mfa_token`, `recovery_code`).
* Payment gateway secrets and raw credit card/UPI payloads (`key_secret`, `card_number`, `cvv`).
* Student identification PINs (`pin`, `student_national_id`).

---

## 3. Synthetic Health & Telemetry Probes

All health routes are codified in [`app/Http/Controllers/HealthController.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/app/Http/Controllers/HealthController.php) and verified via automated test suite:

### 3.1. Liveness Probe (`GET /health/live`)
* **Purpose:** Validates that PHP-FPM and Nginx are actively processing HTTP requests.
* **Response:** HTTP 200 `{"status": "UP", "service": "lumora-multi-school-saas"}`.
* **Latency:** $< 5\text{ ms}$.

### 3.2. Readiness Probe (`GET /health/ready`)
* **Purpose:** Used by load balancers and deployment scripts to verify backend health before routing production traffic.
* **Evaluated Subsystems:**
  1. **Database:** Executes `SELECT 1` against PostgreSQL; captures latency in ms.
  2. **Cache:** Executes atomic write, read, and delete against Redis/Cache store.
  3. **Filesystem:** Verifies write permissions on framework view cache directories.
* **Response:** HTTP 200 `READY` if all systems pass; HTTP 503 `DEGRADED` if any critical dependency is offline.

### 3.3. Prometheus Metrics Exporter (`GET /health/metrics`)
Standard OpenMetrics format consumed by Prometheus, Grafana, or Datadog scrapers:
```text
# HELP lumora_up Application availability status (1 = UP, 0 = DOWN)
# TYPE lumora_up gauge
lumora_up 1

# HELP lumora_db_up Database connection status (1 = UP, 0 = DOWN)
# TYPE lumora_db_up gauge
lumora_db_up 1

# HELP lumora_db_latency_ms Database ping latency in milliseconds
# TYPE lumora_db_latency_ms gauge
lumora_db_latency_ms 3.42

# HELP lumora_memory_usage_bytes Current PHP process memory usage in bytes
# TYPE lumora_memory_usage_bytes gauge
lumora_memory_usage_bytes 35651584
```

---

## 4. Production Alerting & Escalation Matrix

| Alarm Name | Trigger Condition | Severity | Notification Channel | SRE Immediate Action |
|---|---|---|---|---|
| **AppUnreachable** | `/health/live` returns non-200 for 2 consecutive checks (60s) | **P1 (Critical)** | PagerDuty Call + SMS | Check origin web server, restart Nginx/PHP-FPM, check Cloudflare AOP status. |
| **DatabaseDown** | `lumora_db_up == 0` for $\ge 30\text{s}$ | **P1 (Critical)** | PagerDuty Call + SMS | Inspect PostgreSQL service on private VPC, verify connection pool limits. |
| **High5xxErrorRate** | HTTP 5xx responses $\ge 1\%$ of total traffic over 3 minutes | **P1 (Critical)** | PagerDuty + Slack `#alerts-p1` | Tail `/var/log/nginx/lumora_error.log`, check recent deployments or migration locks. |
| **DiskExhaustion** | Free disk space $< 15\%$ on database or application node | **P1 (Critical)** | PagerDuty + Slack `#alerts-p1` | Expand disk volume online, purge expired view/PDF caches, clean logs. |
| **BackupVerificationFailed** | Automated DR restore drill fails or checksum mismatch | **P1 (Critical)** | PagerDuty + Email | Immediate investigation of backup encryption key, storage bucket permissions. |
| **HighLatencyP95** | P95 latency $> 500\text{ ms}$ over 5 minutes | **P2 (Major)** | Slack `#alerts-p2` | Inspect slow query log, review database autovacuum, check CPU saturation. |
| **QueueBacklogSurge** | Pending queue jobs $> 500$ for $> 10\text{ min}$ | **P2 (Major)** | Slack `#alerts-p2` | Scale up queue worker processes (`artisan queue:work`), check failed jobs table. |
| **SSLExpirationWarning** | Origin SSL certificate expires in $< 14\text{ days}$ | **P3 (Warning)** | Email + Slack `#alerts-p3` | Trigger automated certificate renewal via Cloudflare Origin CA API. |
| **BruteForceSpike** | Rate limit triggers on `/login` $> 50\text{ / min}$ | **P3 (Warning)** | Security SIEM + Slack | Inspect IP origins, add Cloudflare IP Access Rule block if targeted attack. |
