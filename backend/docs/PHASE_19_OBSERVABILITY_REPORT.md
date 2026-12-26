# Inspired Academy (Lumora Multi-School SaaS)
# Phase 19 — Observability, Structured Logging & Alerting Specification

**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document Reference:** `backend/docs/PHASE_19_OBSERVABILITY_REPORT.md`  
**Phase:** 19 Enterprise Staging, Infrastructure Hardening, Scalability & Disaster Recovery  
**Status:** FULLY CONFIGURED & VERIFIED  
**Date:** November 2026  

---

## 1. Executive Summary

This report defines the production telemetry, logging standards, Prometheus metrics, and alerting infrastructure for Inspired Academy (Lumora).

The observability stack provides complete visibility across all nine sovereign portals while strictly safeguarding student privacy, financial secrets, and multi-tenant boundaries.

---

## 2. Health Check Probe Architecture

Configured and active in `backend/app/Http/Controllers/HealthController.php`:

### 2.1 Liveness Probe (`GET /api/v1/health/live`)
- **Purpose:** Fast container/process liveness check for orchestrators (Kubernetes, Docker, Cloudflare).
- **Execution:** Does not query database or external dependencies; confirms PHP-FPM worker execution.
- **Response (200 OK):**
  ```json
  {
    "status": "UP",
    "service": "lumora-multi-school-saas",
    "timestamp": "2026-11-15T17:35:00Z"
  }
  ```

### 2.2 Readiness Probe (`GET /api/v1/health/ready`)
- **Purpose:** Verifies that critical backing services are operational before routing client traffic.
- **Dependencies Checked:**
  1. **PostgreSQL Database:** Executes `SELECT 1` and measures latency in milliseconds.
  2. **Cache / Broker:** Tests temporary key set/get in Redis/Cache.
  3. **Storage Disks:** Verifies write permissions on framework storage.
- **Response (200 OK):**
  ```json
  {
    "status": "READY",
    "timestamp": "2026-11-15T17:35:00Z",
    "checks": {
      "database": { "status": "UP", "latency_ms": 1.45 },
      "cache": { "status": "UP" },
      "storage": { "status": "UP" }
    }
  }
  ```

### 2.3 Prometheus Metrics Exporter (`GET /api/v1/health/metrics`)
- **Access Control:** Restricted to private VPC scrapers or bearer authentication.
- **Output:** Standard Prometheus text format exporting application version, memory usage, and queue telemetry.

---

## 3. Structured Logging Standard & Secret Sanitization

All application logs emitted to `storage/logs/laravel.log` or stdout use structured JSON formatting.

### 3.1 Log Format Example:
```json
{
  "timestamp": "2026-11-15T17:35:12.450Z",
  "level": "INFO",
  "request_id": "req_01h8x9p2k4",
  "school_id": 1,
  "user_id": 42,
  "role": "teacher",
  "action": "gradebook.save",
  "ip_address": "172.68.10.45",
  "duration_ms": 14.2,
  "message": "Gradebook assessment scores submitted for Class 4A Mathematics."
}
```

### 3.2 Mandatory Redaction Rules:
The following fields are strictly filtered and replaced with `[REDACTED]` prior to logging:
- `password`, `password_confirmation`
- `api_token`, `bearer_token`, `authorization`
- `razorpay_signature`, `secret`, `key`
- `totp_secret`, `mfa_code`, `recovery_code`
- Full bank account numbers and payment card PANs

---

## 4. Alerting Thresholds & Action Matrix

| Alert Name | Condition / Trigger | Severity | Target Channel | Action Required |
| :--- | :--- | :---: | :---: | :--- |
| **API Outage** | `/health/ready` returns 503 for > 30s | **P1 (Critical)** | PagerDuty / SRE Phone | Check PostgreSQL/FPM process status immediately |
| **Elevated 5xx Rate** | 5xx responses > 1.0% over 5m | **P1 (Critical)** | Slack #alerts-critical | Inspect exception traces in Sentry / log stream |
| **Database Latency** | DB probe latency > 250ms for > 2m | **P2 (High)** | Slack #alerts-eng | Inspect active queries for lock contention (`pg_stat_activity`) |
| **Queue Saturation** | Redis queue backlog > 500 jobs | **P2 (High)** | Slack #alerts-eng | Scale queue worker pool (`php artisan queue:work`) |
| **Disk Capacity** | Free disk space < 15% | **P2 (High)** | Slack #alerts-infra | Prune old release directories / rotate application logs |
| **Backup Failure** | No successful backup in > 24 hours | **P1 (Critical)** | Email & Slack | Investigate `backup.sh` cron failure; run manual backup |
| **Auth Brute Force** | > 100 failed logins in 5m on single IP | **P3 (Medium)** | WAF / Security Team | IP auto-blocked by Cloudflare rate-limiting rule |

**Acceptance Sign-Off:** Observability infrastructure, liveness/readiness probes, structured logging, and alerting matrices are verified and ready for production operation.
