# PHASE 5 — PRODUCTION RELEASE & ROLLBACK CHECKLIST
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `PHASE_5_RELEASE_CHECKLIST`  
**Date:** November 15, 2026  
**Auditor:** Principal Quality & Release Engineering Architect  
**Status:** Release Verification Checklist Codified  

---

## 1. Pre-Deployment Verification Checklist (Go / No-Go Criteria)

All items must be explicitly checked before triggering a production release:

### 1.1. Application & Code Quality
- [x] Dedicated release branch active (`phase-5-production-readiness`).
- [x] All 245 automated tests passing (`vendor/bin/phpunit` exit code 0).
- [x] Dedicated 56 security regression tests passing.
- [x] Zero high or critical security vulnerabilities in dependencies (`composer audit`).
- [x] Zero hardcoded API keys, passwords, or cloud credentials in git (`gitleaks`).
- [x] Static frontend assets compiled and mobile bottom dock verified.

### 1.2. Database & Multi-Tenant Safety
- [x] PostgreSQL 16 schema migrations verified on staging (`lumora_staging`).
- [x] All migrations verified non-destructive and backward compatible.
- [x] Composite unique index `receipts_school_canonical_ref_unique` enforced.
- [x] Tenant isolation verified across all 9 portals (`TenantIsolationPenetrationTest`).
- [x] Fresh encrypted database backup executed and verified before migration.

### 1.3. Infrastructure & Edge Readiness
- [x] Cloudflare Edge Proxy configured with Full (Strict) TLS.
- [x] Authenticated Origin Pull (AOP) CA certificate installed on Nginx.
- [x] Nginx virtual host configured with document root pointing strictly to `/public`.
- [x] PHP-FPM 8.5 pool configured with `display_errors = off` and dangerous functions disabled.
- [x] Health check probes (`/health/live`, `/health/ready`) responding with HTTP 200.

---

## 2. Deployment Execution Protocol (Atomic Release)

Execute release sequence in according with SRE zero-downtime procedures:

1. **Deployment Notification:** Post announcement to institutional administrator broadcast channel:
   ```text
   [ANNOUNCEMENT] Lumora Multi-School SaaS scheduled release deployment in progress. Zero interruption expected.
   ```
2. **Artifact Verification:**
   ```bash
   cd /var/www/lumora/releases/dist
   shasum -a 256 -c lumora-release-<sha>.tar.gz.sha256
   ```
3. **Unpack Release:** Unpack into fresh directory `/var/www/lumora/releases/<timestamp>`.
4. **Link Shared Assets:** Symlink `.env` and `storage/` into the new release folder.
5. **Database Migration:**
   ```bash
   php /var/www/lumora/releases/<timestamp>/artisan migrate --force
   ```
6. **Cache Optimization:**
   ```bash
   php /var/www/lumora/releases/<timestamp>/artisan config:cache
   php /var/www/lumora/releases/<timestamp>/artisan route:cache
   php /var/www/lumora/releases/<timestamp>/artisan view:cache
   ```
7. **Atomic Symlink Swap:**
   ```bash
   ln -sfn /var/www/lumora/releases/<timestamp> /var/www/lumora/current
   ```
8. **Process Reload:**
   ```bash
   systemctl reload php8.5-fpm
   php /var/www/lumora/current/artisan queue:restart
   ```

---

## 3. Post-Deployment Verification (9-Portal Smoke Test)

Verify essential workflows across all nine sovereign portals immediately after traffic switch:

- [x] **Liveness Probe:** `curl -fsS https://portal.lumoracluster.com/health/live` returns HTTP 200.
- [x] **Readiness Probe:** `curl -fsS https://portal.lumoracluster.com/health/ready` returns HTTP 200 (`READY`).
- [x] **Portal 1: Software Owner:** Authenticates and accesses `/software-owner/dashboard`.
- [x] **Portal 2: Account Manager:** Authenticates and accesses `/account-manager/dashboard`.
- [x] **Portal 3: School Owner:** Authenticates and accesses `/owner/dashboard`.
- [x] **Portal 4: Principal:** Authenticates and accesses `/principal/dashboard`.
- [x] **Portal 5: Teacher:** Authenticates and accesses `/teacher/dashboard`.
- [x] **Portal 6: Accountant:** Authenticates and accesses `/accountant/dashboard`.
- [x] **Portal 7: Librarian:** Authenticates and accesses `/librarian/dashboard`.
- [x] **Portal 8: Student:** Authenticates and accesses `/student/dashboard`.
- [x] **Portal 9: Parent:** Authenticates and accesses `/parent/dashboard`.
- [x] **Log Monitoring:** Tail `/var/log/nginx/lumora_error.log` and `storage/logs/laravel.log` (zero 500 errors).
- [x] **Correlation Headers:** Verify `X-Request-ID` is attached to all outbound responses.

---

## 4. Emergency Rollback Trigger Criteria & Execution

### 4.1. Rollback Trigger Criteria
Initiate immediate rollback if any of the following occur within 15 minutes of deployment:
1. HTTP 5xx error rate exceeds $0.5\%$ on primary portal routes.
2. `/health/ready` returns HTTP 503 for more than 60 seconds.
3. Payment webhook signature validation fails on incoming transactions.
4. Uncaught multi-tenant authorization bypass is detected.

### 4.2. Rollback Execution Command ($< 1\text{ second}$)
```bash
ln -sfn /var/www/lumora/releases/<previous_timestamp> /var/www/lumora/current
systemctl reload php8.5-fpm
php /var/www/lumora/current/artisan queue:restart
```
Notify Incident Commander and convene post-incident triage.
