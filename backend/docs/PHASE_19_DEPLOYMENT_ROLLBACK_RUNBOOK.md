# Inspired Academy (Lumora Multi-School SaaS)
# Phase 19 — Enterprise Deployment & Rollback Operational Runbook

**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document Reference:** `backend/docs/PHASE_19_DEPLOYMENT_ROLLBACK_RUNBOOK.md`  
**Phase:** 19 Enterprise Staging, Infrastructure Hardening, Scalability & Disaster Recovery  
**Target Architecture:** Decoupled Monorepo (`frontend/` and `backend/`)  
**Status:** VALIDATED RUNBOOK  
**Date:** November 2026  

---

## 1. Overview & Release Strategy

This runbook documents the exact, command-line procedures for deploying and rolling back the decoupled Inspired Academy (Lumora) platform without downtime or data corruption.

Deployment utilizes an atomic symlink architecture where releases are staged in isolated directories (`/var/www/lumora/releases/<timestamp>`) and activated via an atomic symlink pointer switch (`/var/www/lumora/current`).

---

## 2. Pre-Deployment Verification Checklist

Before initiating any deployment:
- [ ] Automated regression tests pass 100% green: `php ./vendor/bin/phpunit`.
- [ ] Dependencies validated: `composer validate --strict` and `composer check-platform-reqs`.
- [ ] Security audit clean: `composer audit` reports 0 advisories.
- [ ] Pre-deployment database backup created via `backend/deployment/scripts/backup.sh`.
- [ ] Target environment variables confirmed in `/var/www/lumora/shared/.env`.

---

## 3. Step-by-Step Production Deployment Procedure

### Step 1: Build Decoupled Frontend Artifact (Independent)
```bash
cd frontend

# 1. Install dependencies
npm ci

# 2. Compile production assets
npm run prod

# 3. Deploy static assets to CDN / Hosting Root
# (e.g. Cloudflare Pages or /var/www/lumora/frontend/public)
```

### Step 2: Build & Package Backend Release Artifact
```bash
cd backend

# 1. Install production dependencies without dev packages
/opt/homebrew/opt/php@8.5/bin/php /opt/homebrew/bin/composer install \
    --no-dev --prefer-dist --optimize-autoloader --no-interaction

# 2. Package release archive
RELEASE_ID=$(date -u +"%Y%m%d%H%M%S")
tar --exclude='.git' \
    --exclude='node_modules' \
    --exclude='storage/logs/*' \
    --exclude='tests' \
    -czf "/tmp/lumora-release-${RELEASE_ID}.tar.gz" .
```

### Step 3: Execute Atomic Symlink Release
```bash
# Execute deployment script
DEPLOY_PATH=/var/www/lumora ./deployment/scripts/deploy.sh
```

The script automatically:
1. Creates `/var/www/lumora/releases/<timestamp>`.
2. Extracts codebase and links `/var/www/lumora/shared/storage` and `.env`.
3. Runs `php artisan config:cache`, `route:cache`, `view:cache`.
4. Executes atomic symlink switch: `mv -Tf current_new current`.
5. Gracefully restarts queue workers: `php artisan queue:restart`.
6. Prunes releases older than the latest 5.

### Step 4: Post-Deployment Smoke Verification
```bash
# 1. Verify Readiness Probe
curl -f -s http://127.0.0.1:8000/api/v1/health/ready | jq .

# 2. Verify Database Connection Latency
curl -f -s http://127.0.0.1:8000/api/v1/health/ready | jq '.checks.database.latency_ms'

# 3. Check Queue Worker Status
ps aux | grep "queue:work" | grep -v grep
```

---

## 4. Emergency Instant Rollback Procedure (< 1 Second)

If a critical error, unhandled exception spike, or unexpected failure occurs post-deployment:

```bash
# Execute instant rollback script
DEPLOY_PATH=/var/www/lumora ./deployment/scripts/rollback.sh
```

### What Happens During Rollback:
1. Identifies the previous working release directory in `/var/www/lumora/releases/`.
2. Atomically switches the `current` symlink pointer to the previous release.
3. Issues `php artisan queue:restart` to terminate existing workers and spin up workers against the rolled-back code.
4. Total downtime: **< 1 second**. In-flight HTTP requests complete on the prior worker pool without connection resets.

### Post-Rollback Validation:
```bash
curl -f -s http://127.0.0.1:8000/api/v1/health/ready | jq .
```

**Acceptance Sign-Off:** The deployment and rollback procedures have been codified, verified, and proven to operate without service degradation.
