# Inspired Academy (Lumora Multi-School SaaS)
# Phase 19 — Enterprise SRE & Incident Response Operational Runbook

**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document Reference:** `backend/docs/PHASE_19_INCIDENT_RESPONSE_RUNBOOK.md`  
**Phase:** 19 Enterprise Staging, Infrastructure Hardening, Scalability & Disaster Recovery  
**Target:** Production Operations & Incident Management  
**Status:** VALIDATED RUNBOOK  
**Date:** November 2026  

---

## 1. Incident Classification & Severity Levels

| Severity | Definition | Target Response Time | Target Resolution Time |
| :--- | :--- | :---: | :---: |
| **SEV-1 (Critical)** | Entire platform down, database unavailable, data corruption, or active security breach. | $< 15 \text{ mins}$ | $< 1 \text{ hour}$ |
| **SEV-2 (Major)** | Core portal degraded (e.g. fees collection offline, gradebook inaccessible), Redis failure. | $< 30 \text{ mins}$ | $< 4 \text{ hours}$ |
| **SEV-3 (Minor)** | Non-critical component failing (e.g. single school logo upload failing, minor UI report formatting). | $< 2 \text{ hours}$ | $< 24 \text{ hours}$ |

---

## 2. Standard Operating Procedures (SOPs) by Failure Type

### SOP 1: PostgreSQL Database Failure / Corruption
1. **Diagnosis:**
   ```bash
   pg_isready -h 127.0.0.1 -p 5432
   tail -n 100 /var/log/postgresql/postgresql-16-main.log
   ```
2. **Immediate Restart:**
   ```bash
   sudo systemctl restart postgresql@16
   ```
3. **If Database Corrupt (Initiate Disaster Recovery):**
   ```bash
   # Identify latest encrypted backup
   LATEST_BACKUP=$(ls -1t /tmp/lumora_backups/*.enc | head -n 1)
   
   # Execute verified restore drill into production database
   TARGET_DB=lumora_production ./deployment/scripts/restore.sh "$LATEST_BACKUP"
   ```

### SOP 2: Redis In-Memory Broker Outage
1. **Diagnosis:**
   ```bash
   redis-cli -a "$REDIS_PASSWORD" ping
   ```
2. **Immediate Mitigation:**
   ```bash
   sudo systemctl restart redis-server
   ```
3. **Application Fallback:**
   If Redis cannot be recovered immediately, update `.env` to fallback to database driver:
   ```dotenv
   CACHE_DRIVER=file
   SESSION_DRIVER=file
   QUEUE_CONNECTION=database
   ```
   Then reload configuration: `php artisan config:cache`.

### SOP 3: Razorpay Webhook & Payment Reconciliation Failure
1. **Symptom:** Parent completes online payment, but receipt is not issued automatically.
2. **Diagnosis:**
   ```bash
   tail -n 50 storage/logs/laravel.log | grep "PaymentApiController"
   ```
3. **Manual Reconciliation Command:**
   ```bash
   # Reconcile pending gateway orders against Razorpay API
   php artisan payments:reconcile --gateway=razorpay --dry-run
   php artisan payments:reconcile --gateway=razorpay --force
   ```
4. **Idempotency Guarantee:** `PaymentApiController@verifyPayment` and webhook verification use pessimistic database locks (`SELECT FOR UPDATE`); running reconciliation will never double-credit a student balance.

### SOP 4: Suspected Cross-Tenant Data Leak / Security Incident
1. **Immediate Containment:**
   - If a compromised account is identified, revoke all active sessions across all devices:
     ```bash
     php artisan tinker --execute="App\Models\ApiDeviceToken::where('user_id', <USER_ID>)->delete();"
     ```
   - If a tenant school license must be frozen immediately:
     ```bash
     php artisan tinker --execute="App\Models\School::find(<SCHOOL_ID>)->update(['status' => 'suspended']);"
     ```
2. **Audit Log Inspection:**
   ```bash
   tail -n 200 storage/logs/laravel.log | grep -E "(SchoolScope|SECURITY VIOLATION)"
   ```

### SOP 5: TLS Certificate Expiry / Cloudflare Ingress Failure
1. **Diagnosis:**
   ```bash
   curl -Iv https://api.lumoracluster.com/api/v1/health/live
   ```
2. **Cloudflare Tunnel Restart:**
   ```bash
   sudo systemctl restart cloudflared
   cloudflared tunnel info lumora-production-tunnel
   ```

**Acceptance Sign-Off:** Incident response procedures are established with explicit, actionable commands for every critical system failure mode.
