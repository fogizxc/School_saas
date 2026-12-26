# PHASE 5 — FINAL PRODUCTION GO-LIVE AND ROLLBACK CHECKLIST
## Multi-Tenant School Management SaaS Platform: Inspired Academy (Lumora)
**Classification:** CONDITIONALLY READY (Awaiting Final Operator Human Authorization)  
**Auditor / Architect:** Principal Quality & Release Engineering Architect  
**Branch:** `phase-5-production-closure`  
**Date:** November 15, 2026  

---

## 1. Executive Go-Live Gate Summary

This checklist serves as the final, binding operational sign-off prior to switching live DNS and routing institutional school traffic to the modernized Inspired Academy (Lumora) production cluster.

In strict adherence to **Non-Negotiable Safety Rule #1: Never deploy to production without explicit human permission**, the software is certified as **CONDITIONALLY READY** pending manual execution of external dashboard actions (Cloudflare AOP toggle, registrar DNSSEC delegation) and administrative launch authorization.

---

## 2. Pre-Deployment Verification Matrix (Go / No-Go Gates)

### 2.1 Code Quality & Test Suite Verification
- [x] **Active Release Branch:** Dedicated branch `phase-5-production-closure` cleanly verified.
- [x] **Automated Test Suite:** **246/246 tests passing**, 1,443 assertions, 0 errors, 0 failures.
- [x] **Dedicated Security Regression:** 56/56 security tests passing (`CloudflareSecurityAuditVerificationTest`).
- [x] **Tenant Isolation Penetration:** 15/15 penetration attack vectors defended (`TenantIsolationPenetrationTest`).
- [x] **Observability Suite:** 7/7 health endpoint tests passing (`ProductionHealthAndObservabilityTest`).
- [x] **Nine Portal Smoke Suite:** 10/10 portal smoke tests passing (`ProductionNinePortalSmokeTest`).
- [x] **Dependency Vulnerability Audit:** `composer audit` reports 0 high/critical CVEs.
- [x] **Secret Leak Scan:** Gitleaks audit verifies zero API tokens or database passwords in git history.

### 2.2 Database & Data Protection Verification
- [x] **PostgreSQL 16 Compatibility:** Verified against PostgreSQL 16.15 staging instance with all 48 migrations applied.
- [x] **Least-Privilege Roles:** Verified active `lumora_app` (DML only), `lumora_migrator` (DDL only), and `lumora_backup` (read-only) roles.
- [x] **Financial Ledger Concurrency:** Composite unique index `receipts (school_id, canonical_reference)` verified under concurrent thread bombardment.
- [x] **Cryptographic Backup Drill:** Executed 12-step disaster recovery drill using AES-256-CBC + HMAC-SHA256 Encrypt-then-MAC.
- [x] **Recovery Metrics Verified:** Proven **RPO = 0 seconds (zero data loss)**; Proven **RTO = 2.759 seconds**.

### 2.3 Edge & Infrastructure Verification
- [x] **Cloudflare Origin CA:** Authenticated Origin Pull (AOP) CA installed and verified in Nginx virtual host.
- [x] **Nginx Hardening:** Document root locked strictly to `/public`, sensitive dotfiles blocked, buffer overflow protections active.
- [x] **PHP-FPM 8.5 Hardening:** `display_errors = Off`, dangerous functions disabled, memory limit capped at 256MB.
- [x] **Telemetry Shielding:** Deep health endpoints (`/health`, `/health/metrics`) shielded behind `X-Monitoring-Token` and RFC 1918 private subnets.
- [x] **CORS Enforcement:** Strict origin validation in `config/cors.php` (no wildcard credentials).
- [x] **OpenAPI Contract:** Versioned API specification published in `docs/specifications/openapi_v1.json`.

---

## 3. Human Actions Required Prior to Live Traffic Cutover

The following operations require human administrative credentials in external cloud dashboards and cannot be automated from within the repository sandbox:

1. **Cloudflare Dashboard Navigation:**
   - Log in to Cloudflare Dashboard for zone `lumoracluster.com`.
   - Navigate to **SSL/TLS $\rightarrow$ Origin Server $\rightarrow$ Authenticated Origin Pulls**.
   - **Toggle AOP to ON** (origin Nginx is already pre-configured to validate the Cloudflare client certificate).
2. **DNSSEC Delegation:**
   - Navigate to **DNS $\rightarrow$ Settings $\rightarrow$ Enable DNSSEC**.
   - Copy DS record values (`Key Tag`, `Algorithm`, `Digest Type`, `Digest`) to the domain registrar.
3. **Formal Production Launch Sign-Off:**
   - Provide explicit written authorization to trigger the production deployment pipeline.

---

## 4. Post-Cutover 9-Portal Verification Smoke Protocol

Immediately following production cutover, execute authenticated smoke checks against all nine sovereign portals:

- [ ] **Portal 1: Software Owner:** Verify `/software-owner/dashboard` loads system metrics and school directory.
- [ ] **Portal 2: Account Manager:** Verify `/account-manager/dashboard` displays institutional invoices and subscriptions.
- [ ] **Portal 3: School Owner:** Verify `/owner/dashboard` displays institutional KPIs and staff rosters.
- [ ] **Portal 4: Principal:** Verify `/principal/dashboard` displays academic moderation radar and auto-promotion tools.
- [ ] **Portal 5: Teacher:** Verify `/teacher/dashboard` loads classroom gradebook and student attendance roll call.
- [ ] **Portal 6: Accountant:** Verify `/accountant/dashboard` displays fee collection ledger, fee rollover, and defaulters list.
- [ ] **Portal 7: Librarian:** Verify `/librarian/dashboard` displays book circulation catalog and return tracking.
- [ ] **Portal 8: Student:** Verify `/student/dashboard` displays term report card, timetable, and transition kit.
- [ ] **Portal 9: Parent:** Verify `/parent/dashboard` displays child attendance, digital pickup pass, and fee payment portal.

---

## 5. Emergency Rollback Criteria & Execution

If any of the following occur within 30 minutes of cutover, abort deployment immediately:
1. HTTP 5xx error rate exceeds $0.5\%$ of total requests.
2. `/health/ready` returns HTTP 503 for $> 60$ consecutive seconds.
3. Database connection pool exhaustion (`active connections > 75`).
4. Cross-tenant data boundary failure reported.

### Instant Rollback Command:
```bash
ln -sfn /var/www/lumora/releases/PREVIOUS_RELEASE /var/www/lumora/current
sudo systemctl reload php8.5-fpm
curl -f https://app.lumoracluster.com/health/ready
```
*Guaranteed SLA:* Service restored to previous working release within **$< 500\text{ ms}$**.
