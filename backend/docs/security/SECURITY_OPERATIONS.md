# SaaS Security Operations & Incident Response Manual

**Project**: Inspired Academy (Lumora Multi-School SaaS Architecture)  
**Date**: November 2026  
**Audience**: DevOps, System Administrators, Security Engineers

---

## 1. Production Environment Configuration

When deploying the application to production, verify that `.env` enforces these critical security variables:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

# Session and Cookie Security
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

# Logging
LOG_CHANNEL=daily
LOG_LEVEL=warning

# Cloudflare Trusted Proxies
TRUSTED_PROXIES=*
```

> [!CAUTION]
> Never set `APP_DEBUG=true` in a public production environment. Detailed stack traces expose environment keys, database schemas, and internal file paths.

---

## 2. Secrets Management & Key Rotation

1. **Application Encryption Key (`APP_KEY`)**:
   * Stored in `.env` only.
   * If rotating `APP_KEY`, run `php artisan key:generate` during a scheduled maintenance window and ensure active encrypted sessions are refreshed.
2. **Payment Gateway Credentials**:
   * Keep secret API keys for Stripe/Paystack/Flutterwave in environment variables (`STRIPE_SECRET`, `PAYSTACK_SECRET_KEY`).
   * Never commit production payment credentials to version control.
   * Verify webhook signing secrets on live callback endpoints.

---

## 3. Incident Response Playbook

### Scenario A: Compromised Tenant or Malicious Institution
* **Symptom**: Unauthorized activity detected within a specific school or compromised school admin account.
* **Immediate Action**:
  1. Login as `software_owner`.
  2. Navigate to **Institutions** (`/software-owner/organizations`).
  3. Click **Suspend School** on the target institution.
  4. The `EnsureSchoolSubscriptionActive` middleware will immediately intercept all requests from that school's users with an HTTP 403 suspension gate.
  5. Reset the school owner's password and audit recent student/payment modifications.

### Scenario B: Suspected Counterfeit Bank Payment Slip
* **Symptom**: Offline payment receipt flagged as suspicious or disputed by the bank.
* **Immediate Action**:
  1. School Accountant or Principal opens the **Receipts** desk.
  2. Locate the flagged receipt record.
  3. If unverified, click **Reject Slip**.
  4. If previously verified, accountant issues an audit correction note. Locked receipts cannot be hard-deleted, ensuring full forensic auditability.

### Scenario C: Distributed Brute-Force / DoS on Login
* **Symptom**: Spike in 429 Too Many Requests responses on `/login` or abnormal traffic on `POST /login`.
* **Immediate Action**:
  1. Access Cloudflare Dashboard -> **Security** -> **WAF**.
  2. Create a Rate Limiting Rule targeting URI path `/login` for `POST` method:
     * *Threshold*: 10 requests per 10 seconds per IP.
     * *Action*: Managed Challenge or Block.
  3. Ensure application logs in `storage/logs/laravel.log` are monitored for targeted username patterns.

---

## 4. Cloudflare Configuration Best Practices

1. **SSL/TLS Encryption**: Set to **Full (Strict)** with an origin certificate installed on the web server.
2. **Security Headers**: Cloudflare should pass the real client IP in the `CF-Connecting-IP` header. `TrustProxies.php` in `app/Http/Middleware/` is configured to trust upstream proxies.
3. **Web Application Firewall (WAF)**:
   * Enable Cloudflare Managed Ruleset (OWASP Core Ruleset).
   * Enable Bot Fight Mode to deflect automated credential-stuffing scrapers.

---

## 5. Backup & Disaster Recovery Procedure

1. **Database Backups**:
   * Schedule daily automated database snapshots via AWS RDS / DigitalOcean Managed Databases / Cron MySQL dumps.
   * Backups must be encrypted at rest (AES-256).
   * Retain daily backups for 30 days and monthly backups for 1 year.
2. **Uploaded Document Backups**:
   * Replicate the `storage/app/public` storage disk (student submissions, school branding, receipts) to a private S3/R2 object storage bucket with versioning enabled.
