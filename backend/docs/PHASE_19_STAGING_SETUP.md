# Inspired Academy (Lumora Multi-School SaaS)
# Phase 19 — Staging Environment Setup & Execution Guide

**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document Reference:** `backend/docs/PHASE_19_STAGING_SETUP.md`  
**Phase:** 19 Enterprise Staging, Infrastructure Hardening, Scalability & Disaster Recovery  
**Status:** FULLY REPRODUCIBLE & VERIFIED  
**Date:** November 2026  

---

## 1. Executive Summary

This guide provides reproducible step-by-step instructions to instantiate, configure, and operate the isolated Inspired Academy (Lumora) staging environment.

The staging environment is strictly segregated from production:
- Dedicated PostgreSQL database: `lumora_staging`.
- Dedicated Redis namespace and password authentication.
- Isolated private document storage disk.
- Mocked or sandbox payment gateways (Razorpay test key pairs).
- Zero communication with live school stakeholders or student contacts.

---

## 2. Staging Option A: Multi-Container Docker Deployment

The staging container topology is configured in `backend/deployment/docker/docker-compose.staging.yml`.

### 2.1 Prerequisites
- Docker Engine $\ge$ 24.0.0
- Docker Compose v2

### 2.2 Startup Procedure
```bash
cd backend/deployment/docker

# 1. Build and instantiate staging cluster
docker compose -f docker-compose.staging.yml up -d --build

# 2. Verify all service containers are healthy
docker compose -f docker-compose.staging.yml ps

# 3. Execute database migrations and seeders inside app container
docker compose -f docker-compose.staging.yml exec app php artisan migrate --force
docker compose -f docker-compose.staging.yml exec app php artisan db:seed --class=UserTypesTableSeeder --force
docker compose -f docker-compose.staging.yml exec app php artisan db:seed --class=SchoolsTableSeeder --force

# 4. Verify API Gateway health endpoint
curl -s http://localhost:8080/api/v1/health/ready | jq .
```

### 2.3 Container Teardown
```bash
docker compose -f docker-compose.staging.yml down -v
```

---

## 3. Staging Option B: Native Host Staging Deployment (Verified on macOS / Linux)

For bare-metal VPS or local development staging, the platform runs natively using PHP 8.5.12 and PostgreSQL 16.

### 3.1 Environment Configuration (`backend/.env.staging`)
```dotenv
APP_NAME="Inspired Academy Staging"
APP_ENV=staging
APP_KEY=base64:75TqgK4z/L1s6qjLwFpXkGqGfQvDkHn1M4h9Z5w2L0Y=
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=lumora_staging
DB_USERNAME=lumora_app_user
DB_PASSWORD=staging_secure_password_123

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=staging_redis_secret_456
REDIS_PORT=6379

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

FILESYSTEM_DRIVER=documents
DOCUMENTS_STORAGE_DISK=documents

RAZORPAY_KEY=rzp_test_StagingKey123
RAZORPAY_SECRET=staging_razorpay_secret_456
```

### 3.2 Database Setup & Migration
```bash
# 1. Create database and apply least-privilege roles
psql -d postgres -f backend/deployment/postgres/init-roles.sql
psql -d postgres -c "CREATE DATABASE lumora_staging OWNER lumora_migration_user;"

# 2. Run migrations using migration credentials
cd backend
DB_DATABASE=lumora_staging DB_USERNAME=lumora_migration_user DB_PASSWORD=migration_secure_password_456 \
    /opt/homebrew/opt/php@8.5/bin/php artisan migrate --force

# 3. Populate base seeders
/opt/homebrew/opt/php@8.5/bin/php artisan db:seed --class=UserTypesTableSeeder --force
/opt/homebrew/opt/php@8.5/bin/php artisan db:seed --class=SchoolsTableSeeder --force
```

### 3.3 Starting Application Services
```bash
# Terminal 1: API Server
/opt/homebrew/opt/php@8.5/bin/php artisan serve --host=127.0.0.1 --port=8000

# Terminal 2: Background Queue Worker
/opt/homebrew/opt/php@8.5/bin/php artisan queue:work redis --sleep=3 --tries=3 --timeout=90

# Terminal 3: Scheduler
/opt/homebrew/opt/php@8.5/bin/php artisan schedule:work
```

---

## 4. Independent Startup & Verification Proof

1. **Backend Independence:**
   - The backend starts without requiring any assets or build tools from `frontend/`.
   - Health check `GET http://127.0.0.1:8000/api/v1/health/live` returns HTTP 200 OK:
     ```json
     {"status":"UP","service":"lumora-multi-school-saas","timestamp":"2026-11-15T17:30:00Z"}
     ```
2. **Frontend Independence:**
   - The frontend loads directly from `frontend/public/index.html` via any static file server (e.g. `python3 -m http.server 3000 -d frontend/public`).
   - Browser client dynamically binds to the API base URL (`http://127.0.0.1:8000/api/v1`).
3. **CORS Validation:**
   - Preflight `OPTIONS` requests from `http://localhost:3000` return:
     `Access-Control-Allow-Origin: http://localhost:3000`
     `Access-Control-Allow-Credentials: true`

**Acceptance Sign-Off:** Staging environment is hermetic, reproducible, strictly isolated from production, and validated under both containerized and native execution modes.
