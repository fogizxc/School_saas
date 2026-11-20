# SECURITY POLICY & ENTERPRISE APPLICATION SECURITY AUDIT
## Inspired Academy — Lumora Multi-School SaaS Platform (`lav_sms`)

**Project:** Inspired Academy — Lumora Multi-School SaaS Platform  
**Security Classification:** Strict Enterprise Multi-Tenant SaaS  
**Programme:** Parts 2, 3 and 4 — Application-Wide Defect Elimination, Security Remediation, Scalability, Integration Verification, Disaster Recovery, and Production Readiness  
**Current Branch:** `feat/lumora-complete-production-readiness`  
**Execution Authority:** Antigravity — Autonomous Principal Software Architect & Application Security Engineer  
**Security Contact:** `security@lumoracluster.com` | `contact@lumoracluster.com`  
**Verification Date:** November 20, 2026  
**Status:** Comprehensive Audit Completed — 100% Security Suites Passing Green  

---

## 1. THREAT MODELING & OWASP TOP 10 (WEB & API) COVERAGE

Lumora enforces a multi-layered defense-in-depth security model across its 553 routes (136 API endpoints, 417 Web routes) and 68 relational tables:

```
[Layer 1: Edge & Network]    ──> Cloudflare WAF, TLS 1.3, DDoS Mitigation, Geo-Rate Limiting
[Layer 2: HTTP Transport]    ──> SecurityHeaders Middleware (CSP, HSTS, X-Frame-Options: SAMEORIGIN)
[Layer 3: Authentication]    ──> Bcrypt (rounds=10), HIBP k-Anonymity, Mandatory TOTP MFA (RFC 6238)
[Layer 4: Access Governance] ──> Canonical RBAC Matrix, FormRequest Validation, Policy Gates
[Layer 5: Multi-Tenancy]     ──> Fail-Closed SchoolScope (whereRaw '1=0'), Session Scoping
[Layer 6: Data Integrity]    ──> Immutable Receipts, Cryptographic AES-256-GCM Backups, GAAP Adjustments
```

### OWASP Web & API Top 10 Threat Mitigation Matrix:

| Threat Category | Specific Attack Vector | Lumora Mitigation Architecture | Verification Test Suite |
| :--- | :--- | :--- | :--- |
| **Broken Object Level Auth (BOLA / IDOR)** | Tampering with `payment_id`, `receipt_id`, `student_id` in URL parameters | Controller parameters validated against `Auth::user()->school_id` and student ownership; unauthorized attempts return `403 Forbidden` or `404 Not Found`. | `TenantIsolationPenetrationTest`<br>`CrossTenantExtendedPenetrationTest` |
| **Broken Authentication** | Credential stuffing, brute-force attacks, session hijacking | Distributed rate limiters (`throttle:30,1` on login, `throttle:10,1` on MFA), single-use TOTP replay protection, single-use hashed recovery codes, strict session cookies (`HttpOnly`, `SameSite=Lax`, `Secure`). | `MfaAndSecurityRemediationTest`<br>`DecoupledApiV1SuiteTest` |
| **Broken Object Property Level Auth** | Mass assignment of `is_locked`, `school_id`, `amount`, `role` | Models use explicit `$fillable` arrays. Sensitive financial fields (`balance`, `amt_paid`, `is_locked`, `commission_amount`) are computed exclusively server-side. | `FeeCalculationExhaustiveTest`<br>`SystemFraudRemediationTest` |
| **Unrestricted Resource Consumption** | Rapid concurrent payment submissions, report generation floods | Distributed rate limiting per IP and per school ID; database query pagination with strict bounds; asynchronous PDF generation caching. | `PostgresStagingPaymentConcurrencyTest`<br>`DocumentStorageServiceTest` |
| **Broken Function Level Auth** | Cashiers executing refunds, Teachers creating classes | Strict role middleware (`school_owner`, `accountant`, `teacher`, `principal`, `software_owner`); Cashiers can only request reversals (`reversal_requested=1`); only School Owners can approve. | `RoleAuthorizationMatrixTest`<br>`FinancialReversalAndRefundLifecycleTest` |
| **Unrestricted Access to Sensitive Business Flows** | Direct manipulation of 1% commission rates or offline fees | Financial calculations governed strictly in backend services (`OfflineFeeBillingService`, `GatewayPaymentService`). Rates locked at 1.00% (100 bps); client amounts ignored. | `FinancialRefundAndCommissionClawbackTest`<br>`RazorpayRouteMarketplaceSplitTest` |
| **Server-Side Request Forgery (SSRF)** | Malicious webhook URLs, metadata service probes (`169.254.169.254`) | Meta WhatsApp API calls hardcoded to `https://graph.facebook.com/v21.0/`; webhook URLs strictly internal; outbound HTTP requests enforce timeouts and strict protocol parsing. | `MetaWhatsAppDeliveryStatusWebhookTest`<br>`CloudflareSecurityAuditVerificationTest` |
| **Security Misconfiguration** | Debug mode leaks, stack traces, missing HTTP headers | Production `.env` enforces `APP_DEBUG=false`; `SecurityHeaders` middleware injects `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Content-Security-Policy`, and HSTS. | `ProductionHealthAndObservabilityTest`<br>`CloudflareSecurityAuditVerificationTest` |
| **Improper Inventory Management** | Undocumented endpoints, legacy shadow APIs | Centralized route registry of exactly 553 routes audited; all API routes prefixed under `/api/v1/` with token authentication. | `DecoupledApiRemediationAuditTest`<br>`ComprehensiveQualityAndEndpointsVerificationTest` |
| **Unsafe Consumption of APIs** | Forged webhook callbacks, tampered gateway payloads | Razorpay webhooks verify HMAC SHA-256 signatures with secret; Meta WhatsApp Cloud API webhooks verify `X-Hub-Signature-256` HMAC SHA-256 header. | `RazorpayRouteMarketplaceSplitTest`<br>`MetaWhatsAppDeliveryStatusWebhookTest` |

---

## 2. MULTI-TENANT ISOLATION ARCHITECTURE

Lumora employs a **shared-database, isolated-row** multi-tenant model enforced through redundant security layers:

1. **Global Fail-Closed Model Scoping:**
   Every tenant-scoped model implements `App\Traits\BelongsToSchool`, binding `App\Scopes\SchoolScope`. If an HTTP request lacks an authenticated tenant context, the scope applies `whereRaw('1 = 0')`, immediately failing closed and returning zero records.

2. **Cross-Tenant IDOR Prevention:**
   All controller parameters and foreign key references are validated against `Auth::user()->school_id`. Any attempt by an authenticated user in School A to access, update, or reference entities belonging to School B triggers an immediate `403 Forbidden` response and an immutable entry in `security_alerts`.

3. **Database-Level Unique Canonical References:**
   Composite unique indexes (e.g. `(school_id, canonical_reference)`) prevent duplicate bank UTR or gateway references within a single school while enabling distinct schools to process valid independent deposits.

4. **Background Worker Context Isolation:**
   Background jobs and Artisan console tasks dynamically execute within `TenantContext::runAsPlatform()` or explicit `TenantContext::setSchool($id)` blocks, clearing static state between tenant transitions to prevent cross-tenant context bleed.

---

## 3. PRIVILEGED ACCESS GOVERNANCE & TWO-FACTOR AUTHENTICATION (MFA)

1. **Mandatory TOTP MFA:**
   All administrative and financial cadres (`software_owner`, `school_owner`, `accountant`) are protected by RFC 6238 Time-based One-Time Password (TOTP) enforcement via `App\Http\Middleware\RequireTwoFactorAuth`.

2. **Replay Protection & Single-Use Tokens:**
   Used TOTP tokens are cached in `mfa_used_{userId}_{code}` for 120 seconds, blocking replay attacks.

3. **Cryptographic Recovery Codes:**
   8 single-use recovery codes are generated and cryptographically hashed with Bcrypt upon enrollment. Recovery codes are permanently consumed and invalidated upon use.

4. **Have I Been Pwned (HIBP) Password Defense:**
   All credential updates pass through `PwnedPasswordService`, verifying password hashes against compromised databases using $k$-Anonymity SHA-1 prefixes.

---

## 4. FINANCIAL RECORD INTEGRITY & ANTI-FRAUD CONTROLS

1. **Application-Level Receipt Locking:**
   Upon issuance, receipts are flagged `is_locked = 1`. Cashiers cannot alter amounts, dates, or student references.

2. **Anti-Fraud Reversal Sentinel:**
   Cashiers attempting to reverse confirmed receipts cannot perform deletions. Reversal requests are escalated to the School Owner via `reversal_requested = 1` and logged in `fee_audit_logs`.

3. **Zero-Deletion Policy (GAAP Double-Entry Standard):**
   Financial records and receipts are NEVER deleted from the database. Reversals and refunds are recorded as negative adjustments in `receipt_reversals` and `offline_fee_commissions`.

4. **1% Platform Commission Enforcement:**
   All student fee collections are bound to a strict 1.00% platform commission contract. Combined co-founder and software owner splits can never exceed 1.00%.

5. **Historical Split Clawback Preservation:**
   When financial reversals or refunds are executed, commission clawbacks are calculated strictly against the historical beneficiary allocations recorded at payment capture time, regardless of subsequent policy modifications.

---

## 5. DOCUMENT & FILE STORAGE SECURITY

1. **Path Traversal Protection:**
   `DocumentStorageService` inspects all relative paths, rejecting sequences containing `..`, leading `/`, or leading `\`.
2. **Download Header Injection Sanitization:**
   User-facing filenames are sanitized via `preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename)` to neutralize CRLF header injection and directory escape attacks.
3. **MIME and Size Validation:**
   Spreadsheets, photos, and verification documents enforce strict server-side MIME type verification and maximum file size limits (e.g. 10MB spreadsheets, 50MB ZIP archives).
4. **Tenant Scoping in Storage:**
   All stored receipts and marksheets are partitioned by institutional namespace (`schools/{school_id}/receipts/...`).

---

## 6. REPORTING A VULNERABILITY

If you discover a security vulnerability within the Lumora Multi-School Platform, please report it immediately:
- **Email:** `security@lumoracluster.com`
- **PGP Encryption:** Available upon request.
- **SLA:** Vulnerability reports are triaged within 24 hours. Critical patches are deployed within 72 hours.
- **Bounty & Attribution:** We acknowledge and credit responsible security researchers adhering to Coordinated Vulnerability Disclosure (CVD). Do NOT execute destructive data modifications or access real user accounts on live staging clusters.
