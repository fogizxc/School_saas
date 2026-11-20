# REMAINING RISK & EXTERNAL DEPENDENCY REGISTER

**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Verification Programme:** Part 1.1.1 — Final Evidence Reconciliation, Discrepancy Resolution & Audit Report Correction  
**Audit Standard:** Honest Engineering Governance & Production Hardening  
**Platform Status:** Local Staging Verified (128/128 Tests Passed, 750 Assertions) — Production Deployment Pending External Authorizations  
**Revision:** 2.1.0 (Post Part 1.1.1 Evidence Reconciliation)

---

## 1. EXTERNAL SERVICE DEPENDENCY REGISTER

The following items are completely implemented in the codebase, but inherently require active commercial agreements, external service account approvals, or live production credentials before production rollout:

| # | External Service | Required Production Credential | Dependency Scope | Current Status in Code | Production Action Required |
| :-: | :--- | :--- | :--- | :--- | :--- |
| **1** | **Meta WhatsApp Cloud API (BYOK)** | - Meta Business Manager Verification<br>- WhatsApp Business Account (WABA) ID<br>- Meta System User Permanent Access Token<br>- Pre-approved Message Templates (Utility & Marketing) | Real-time automated fee receipts, payment reminder dunning, absence alerts, and emergency broadcasts. | Fully implemented with webhook listener, local/test simulation fallback, token encryption, and delivery status tracking (`accepted` -> `delivered` -> `read`). | School Owner must register Meta Developer App, generate System User Token, and enter credentials in School Owner Panel. |
| **2** | **Razorpay Route Marketplace** | - Razorpay Route Master Account Activation<br>- Master Key ID & Key Secret<br>- Master Webhook Secret<br>- School Linked Account Onboarding (`acc_xxxx`) | Automated 99% school / 1% platform fee split for online tuition payments and Bursar commission settlement. | Fully implemented with transfer calculation, webhook reconciliation, and split logging. | Software Owner must activate Route on live Razorpay dashboard; each school must complete linked account KYC. |
| **3** | **Co-Founder Razorpay Beneficiary** | - Co-founder Verified Razorpay Account (`acc_xxxx`) | 50/50 split of the 1% platform commission (0.50% Software Owner / 0.50% Co-founder). | Fully implemented via `PlatformCommissionPolicy` and `beneficiary_transfers` table. | Software Owner must input Co-Founder's verified Razorpay Linked Account ID when co-founder split is enabled. |
| **4** | **DNS & Cloudflare Edge Protection** | - Cloudflare Enterprise / Pro Zone<br>- SSL/TLS Full (Strict) Mode<br>- Custom WAF Rules (OWASP Core Rule Set) | Edge DDoS mitigation, HTTP request sanitization, and geographical rate limiting. | Security headers, request sanitization, and rate limiters tested at application level. | DevOps must configure Cloudflare proxy and edge SSL certificates. |

---

## 2. OPERATIONAL, ARCHITECTURAL & INFRASTRUCTURE RISKS

| Risk ID | Risk Description | Severity | Likelihood | Mitigation Strategy Implemented in Code | Remaining Production Action |
| :-: | :--- | :---: | :---: | :--- | :--- |
| **RSK-01** | **Async Queue Failures in Production:**<br>If background worker fails, queued WhatsApp notifications or receipt jobs could stall. | HIGH | MEDIUM | `whatsapp_notifications` table tracks attempts, errors, and retry status. `notifications.retry` endpoint enables manual retry. Simulated fallback enabled in test mode. | Deploy **Supervisor** process monitor to keep `php artisan queue:work --tries=3 --timeout=60` running continuously in production. |
| **RSK-02** | **Database Connection Pool Exhaustion:**<br>Surges in concurrent payments during peak morning school hours could exhaust PostgreSQL connections. | MEDIUM | MEDIUM | Query optimization, composite indexes added on `(school_id, payment_id)` and `(school_id, due_date)`. | Deploy **PgBouncer** connection pooler in front of PostgreSQL for transaction-level pooling. |
| **RSK-03** | **Late Fine Idempotency on Server Restarts:**<br>Cron execution could trigger multiple times if scheduled incorrectly. | MEDIUM | LOW | `ProcessDailyPenaltiesAndDunning` evaluates exact difference in days ($diffDays \times dailyFine$) and checks `reminder_stage_X_sent_at` timestamp. Re-running produces identical results. | Ensure Linux crontab specifies `withoutOverlapping()` flag: `$schedule->command('...')->dailyAt('06:00')->withoutOverlapping();`. |
| **RSK-04** | **Local File Storage in Multi-Instance Deployments:**<br>Fee receipt PDFs or evidence uploads stored in `storage/app/` will not be shared across multiple web servers. | MEDIUM | MEDIUM | File uploads use Laravel `Storage` disk abstraction. | Configure AWS S3 or Cloudflare R2 object storage driver in production `.env` (`FILESYSTEM_DISK=s3`). |
| **RSK-05** | **Privileged Account Credential Loss:**<br>Loss of TOTP 2FA authenticator app on privileged accounts (Software Owner, School Owner). | MEDIUM | LOW | 8 cryptographically hashed single-use recovery codes generated during enrollment. Recovery codes verified and permanently invalidated upon use. | Ensure administrators print or securely store recovery codes in an enterprise password manager upon MFA setup. |
| **RSK-06** | **Accounting Engine Model Scope (GAAP Classification):**<br>System does not implement an arbitrary multi-account double-entry ledger with debits/credits across unlimited sub-ledgers. | LOW | LOW | Implements an **Immutable Reversal & Audit Adjustment Pattern**: original receipts are never altered; reversals are recorded as immutable `receipt_reversals`; negative adjustments are recorded in `offline_fee_commissions`; and balances are restored on `payment_records`. Cumulative refund limits strictly enforced via pessimistic locking. | Acceptable for education ERP fee collection. Full double-entry general ledger is unnecessary for school fee administration. |
| **RSK-07** | **Verified Staging Runtime vs Target Cloud Topology:**<br>Current verification ran on local monolithic PostgreSQL 16.16 runtime with synchronous queues. | LOW | LOW | All database migrations, foreign keys, constraints, and business logic verified on real PostgreSQL 16.16 (68 tables, 57 migrations, 553 routes). | Execute cloud staging burn-in on target AWS ECS / Aurora PostgreSQL cluster prior to public domain switch. |
| **RSK-08** | **Phone Number Syntax Validity vs Real-World WhatsApp Registration / Reachability:**<br>Formatting validation (ITU-T E.164 and TRAI/DoT rules) proves syntactical plausibility, but cannot prove live WhatsApp registration or recipient identity. | MEDIUM | HIGH | `ParentContactResolutionService` standardizes formatting, rejects impossible lengths/prefixes, detects shared family contacts, and checks persistent opt-out. Asynchronous webhooks track delivery lifecycle. | School administrators must obtain signed parent contact consent forms during admissions and monitor delivery failure reports. |
| **RSK-09** | **Live Gateway Provider Reversals & Linked Account Balance Sufficiency:**<br>In live production Razorpay Route, reversing a gateway transfer requires the recipient linked account to hold sufficient unsettled balance. | MEDIUM | MEDIUM | Application enforces historical split clawbacks and logs negative adjustment records (`BeneficiaryTransfer`). In mock/test environments, state is tracked immutably in DB. | Software Owner and Bursar must monitor Razorpay Route settlement reserves. If a linked account has zero balance, provider transfer reversal may fail or be queued by Razorpay until subsequent student fee collections replenish balance. |

---

## 3. PRODUCTION GO-LIVE CHECKLIST

Prior to executing production cutover, the DevOps and Operations team must verify:

- [ ] Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
- [ ] Run `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
- [ ] Ensure `QUEUE_CONNECTION=database` or `QUEUE_CONNECTION=redis` (never `sync` in production).
- [ ] Configure Supervisor to monitor `php artisan queue:work --queue=default,notifications,dunning`.
- [ ] Configure system crontab to execute `php artisan schedule:run >> /dev/null 2>&1` every minute.
- [ ] Configure daily automated PostgreSQL database dumps with off-site AES-256-GCM encryption.
- [ ] Complete Razorpay Route onboarding for all participating institutional campuses.
- [ ] Complete Meta WhatsApp Business API registration and verify WhatsApp templates with Meta.
- [ ] Provision Cloudflare Enterprise WAF with OWASP Core Rules and Rate Limiting.
