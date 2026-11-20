# SECURITY POLICY & ARCHITECTURAL SENTINEL SPECIFICATION

**Project:** Inspired Academy — Lumora Multi-School SaaS Platform  
**Security Classification:** Strict Enterprise Multi-Tenant SaaS  
**Lead Architect:** Raghav Sharma (Platform Proprietor & Chief Architect)  
**Security Contact:** `security@lumoracluster.com` | `contact@lumoracluster.com`  

---

## 1. MULTI-TENANT ISOLATION ARCHITECTURE

Lumora employs a **shared-database, isolated-row** multi-tenant model enforced through redundant security layers:

1. **Global Fail-Closed Model Scoping:**
   Every tenant-scoped model implements `App\Traits\BelongsToSchool`, binding `App\Scopes\SchoolScope`. If an HTTP request lacks an authenticated tenant context, the scope applies `whereRaw('1 = 0')`, immediately failing closed and returning zero records.

2. **Cross-Tenant IDOR Prevention:**
   All controller parameters and foreign key references are validated against `Auth::user()->school_id`. Any attempt by an authenticated user in School A to access, update, or reference entities belonging to School B triggers an immediate `403 Forbidden` response and an immutable entry in `security_alerts`.

3. **Database-Level Unique Canonical References:**
   Composite unique indexes (e.g. `(school_id, canonical_reference)`) prevent duplicate bank UTR or gateway references within a single school while enabling distinct schools to process valid independent deposits.

---

## 2. PRIVILEGED ACCESS GOVERNANCE & TWO-FACTOR AUTHENTICATION (MFA)

1. **Mandatory TOTP MFA:**
   All administrative and financial cadres (`software_owner`, `school_owner`, `accountant`) are protected by RFC 6238 Time-based One-Time Password (TOTP) enforcement via `App\Http\Middleware\RequireTwoFactorAuth`.

2. **Replay Protection & Single-Use Tokens:**
   Used TOTP tokens are cached for the validity window, blocking replay attacks.

3. **Cryptographic Recovery Codes:**
   8 single-use recovery codes are cryptographically hashed using SHA-256 upon enrollment. Recovery codes are permanently deleted upon successful emergency authentication.

4. **Have I Been Pwned (HIBP) Password Defense:**
   All credential updates pass through `PwnedPasswordService`, verifying password hashes against compromised databases using $k$-Anonymity SHA-1 prefixes.

---

## 3. FINANCIAL RECORD INTEGRITY & ANTI-FRAUD CONTROLS

1. **Application-Level Receipt Locking:**
   Upon issuance, receipts are flagged `is_locked = 1`. Cashiers cannot alter amounts, dates, or student references.

2. **Anti-Fraud Reversal Sentinel:**
   Cashiers attempting to reverse confirmed receipts cannot perform deletions. Reversal requests are escalated to the School Owner via `reversal_requested = 1` and logged in `fee_audit_logs`.

3. **Zero-Deletion Policy (GAAP Double-Entry Standard):**
   Financial records and receipts are NEVER deleted from the database. Reversals and refunds are recorded as negative adjustments in `receipt_reversals` and `offline_fee_commissions`.

4. **1% Platform Commission Enforcement:**
   All student fee collections are bound to a strict 1.00% platform commission contract. Combined co-founder and software owner splits can never exceed 1.00%.

---

## 4. REPORTING A VULNERABILITY

If you discover a security vulnerability within the Lumora Multi-School Platform, please report it immediately:
- **Email:** `security@lumoracluster.com`
- **PGP Encryption:** Available upon request.
- **SLA:** Vulnerability reports are triaged within 24 hours. Critical patches are deployed within 72 hours.
- **Bounty & Attribution:** We acknowledge and credit responsible security researchers adhering to Coordinated Vulnerability Disclosure (CVD). Do NOT execute destructive data modifications or access real user accounts on live staging clusters.
