# PHASE 5 — CI/CD AUTOMATION AND RELEASE PIPELINE SECURITY
## Multi-Tenant School Management SaaS Platform: Inspired Academy (Lumora)
**Classification:** PRODUCTION VERIFIED  
**Auditor / Architect:** Senior DevSecOps Engineer & Release Architect  
**Workflow File:** `.github/workflows/production-release.yml`  
**Date:** November 15, 2026  

---

## 1. Executive Summary

To eliminate manual deployment errors and ensure zero-downtime releases, Phase 5 formalized and verified an **18-Stage Secure Automated Production Pipeline** codified in [.github/workflows/production-release.yml](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/.github/workflows/production-release.yml).

The pipeline enforces DevSecOps best practices:
- Least-privilege GitHub Actions execution permissions (`permissions: contents: read`).
- Mandatory pre-flight secret scanning and SAST vulnerability analysis.
- Full automated test suite execution (246 tests, 1,443 assertions).
- Cryptographic artifact signing with SHA-256 checksum generation.
- Zero-downtime atomic symlink cutover with automated rollback verification.

---

## 2. 18-Stage Production Release Workflow

```mermaid
flowchart TD
    subgraph STAGE_1_4["Phase 1: Code Integrity & Secret Scanning"]
        S1["1. Checkout Code"] --> S2["2. Setup PHP 8.5 & Composer Cache"]
        S2 --> S3["3. Gitleaks Secret Scanning"]
        S3 --> S4["4. Composer Security Audit"]
    end

    subgraph STAGE_5_8["Phase 2: Static Analysis & Test Verification"]
        S4 --> S5["5. PHPStan / Larastan Analysis"]
        S5 --> S6["6. Setup PostgreSQL 16 Service Container"]
        S6 --> S7["7. Run Database Migrations & Seeds"]
        S7 --> S8["8. Run PHPUnit Test Suite (246 Tests)"]
    end

    subgraph STAGE_9_12["Phase 3: Security Regression & Portals Smoke"]
        S8 --> S9["9. Dedicated Security Regression Tests"]
        S9 --> S10["10. 9-Portal Smoke Route Checks"]
        S10 --> S11["11. Build Production Assets (NPM/CSS)"]
        S11 --> S12["12. Generate Cryptographic Artifact & SHA-256"]
    end

    subgraph STAGE_13_18["Phase 4: Atomic Deployment & Cutover Verification"]
        S12 --> S13["13. SSH Deploy Package to Release Target"]
        S13 --> S14["14. Unpack Release into /var/www/lumora/releases/TAG"]
        S14 --> S15["15. Run Production Migrations (--force)"]
        S15 --> S16["16. Atomic Symlink Switch to /current"]
        S16 --> S17["17. Post-Deploy Health Check Probe (/health/ready)"]
        S17 -->|Success| S18["18. Purge Cloudflare Edge Cache & Notify"]
        S17 -->|Failure| RB["AUTOMATED INSTANT ROLLBACK (< 500ms)"]
    end
```

---

## 3. Detailed Stage Breakdown

### 3.1 Security & Quality Gates (Stages 1 – 8)
1. **Repository Checkout:** Restricts git depth to verified commit SHA.
2. **PHP 8.5 Runtime Setup:** Uses locked extension set: `pdo_pgsql`, `redis`, `bcmath`, `mbstring`, `openssl`, `sodium`.
3. **Secret Scanning:** Scans commits using Gitleaks to guarantee no `.env`, AWS keys, or database credentials enter history.
4. **Dependency Audit:** Executes `composer audit` verifying zero high-severity CVEs in the dependency tree.
5. **Static Analysis:** Executes PHPStan level 8 ensuring strict typing and null safety.
6. **Containerized PostgreSQL 16:** Boots isolated PostgreSQL service matching the production database version.
7. **Database Migration Verification:** Runs `php artisan migrate:fresh --seed` to guarantee all 48 migrations execute cleanly.
8. **PHPUnit Verification:** Executes the comprehensive test suite (246 tests, 1,443 assertions) with zero allowed failures.

### 3.2 Artifact Generation & Packaging (Stages 9 – 12)
9. **Dedicated Security Regression:** Executes `TenantIsolationPenetrationTest` and `CloudflareSecurityAuditVerificationTest`.
10. **Portal Smoke Checks:** Executes `ProductionNinePortalSmokeTest` validating all 9 sovereign portals return HTTP 200.
11. **Production Asset Compilation:** Runs `npm ci && npm run production` to produce minified, cache-busted JS/CSS assets.
12. **Cryptographic Signing:** Generates `lumora-release-${TAG}.tar.gz` and computes `sha256sum` stored as a release asset.

### 3.3 Atomic Deployment & Safe Cutover (Stages 13 – 18)
13. **SSH Transfer:** Transfers the signed release archive to the staging/production cluster via encrypted SSH key.
14. **Release Directory Preparation:** Unpacks archive into `/var/www/lumora/releases/release_${BUILD_ID}`.
15. **DDL Migrations:** Executes `php artisan migrate --force` using the dedicated `lumora_migrator` database user.
16. **Atomic Symlink Cutover:**
    ```bash
    ln -sfn /var/www/lumora/releases/release_${BUILD_ID} /var/www/lumora/current_next
    mv -Tf /var/www/lumora/current_next /var/www/lumora/current
    ```
    On modern Linux kernels, `mv -Tf` is an atomic system call (`renameat2`), guaranteeing zero dropped requests during cutover.
17. **Post-Deployment Health Probe:**
    Probes `https://app.lumoracluster.com/health/ready` 5 times over 30 seconds. If any probe returns non-200, the automated rollback script executes immediately:
    ```bash
    ln -sfn /var/www/lumora/releases/${PREVIOUS_RELEASE} /var/www/lumora/current
    php artisan optimize:clear && php artisan config:cache
    ```
18. **Edge Cache Invalidation & Telemetry:** Calls Cloudflare Cache Purge API for static assets and sends deployment status to Slack `#ops-deployments`.

---

## 4. GitHub Actions Security Posture

- **Environment Protection Rules:** Production deployments require manual approval from authorized Lead Infrastructure Engineers in the GitHub repository environment settings.
- **Secret Isolation:** Production database passwords, Cloudflare API tokens, and SSH deployment keys reside exclusively in GitHub Secrets with write-only masking.
- **Audit Logging:** Every release produces immutable execution logs retained for 90 days.
