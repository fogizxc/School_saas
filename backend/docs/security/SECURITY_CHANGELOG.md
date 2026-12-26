# Security Changelog

**Hardening Cycle**: November 2026  
**Auditor**: Principal Application Security Architect & DevSecOps Engineer

---

## 1. Files Created

* **`app/Http/Middleware/SecurityHeaders.php`**:
  * *Purpose*: Global middleware that applies enterprise-grade HTTP security headers to every web and API response (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `X-XSS-Protection: 1; mode=block`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`).
* **`docs/security/SECURITY_AUDIT.md`**:
  * *Purpose*: Full architectural audit report, threat scope, and production deployment recommendations.
* **`docs/security/SECURITY_APPLICABILITY_MATRIX.md`**:
  * *Purpose*: Applicability and implementation status of all 30 security domains.
* **`docs/security/THREAT_MODEL.md`**:
  * *Purpose*: STRIDE threat model, trust boundaries, and attack path analysis.
* **`docs/security/SECURITY_FINDINGS.md`**:
  * *Purpose*: Vulnerability register with severity, affected components, attack scenarios, and remediation status.
* **`docs/security/SECURITY_TEST_PLAN.md`**:
  * *Purpose*: Security test cases specification, execution commands, and pass criteria.
* **`docs/security/SECURITY_CHANGELOG.md`**:
  * *Purpose*: Complete ledger of security modifications.
* **`docs/security/SECURITY_OPERATIONS.md`**:
  * *Purpose*: Operational security, key rotation, incident response, and Cloudflare configuration guide.

---

## 2. Files Modified

### `app/Http/Kernel.php`
* *Modification*: Registered `\App\Http\Middleware\SecurityHeaders::class` in the global `$middleware` stack.
* *Security Rationale*: Ensures every response rendered by the framework automatically carries clickjacking and MIME-sniffing defenses.

### `app/Http/Controllers/Auth/LoginController.php`
* *Modification*: Explicitly added `protected $maxAttempts = 5;` and `protected $decayMinutes = 1;`.
* *Security Rationale*: Declares crystal-clear brute-force thresholds on authentication to prevent credential stuffing and account lockouts.

### `config/session.php`
* *Modification*: Updated `'same_site'` default from `null` to `env('SESSION_SAME_SITE', 'lax')`.
* *Security Rationale*: Enforces `SameSite=Lax` cookie policy across all browsers to safeguard against Cross-Site Request Forgery and credential leakage.

### `app/Http/Controllers/SupportTeam/StudentRecordController.php`
* *Modification*: Hardened `not_graduated($sr_id)` to decode hashes and verify that the target record belongs to the active tenant institution:
  ```php
  $sr = \App\Models\StudentRecord::withoutGlobalScopes()->where('id', $sr_id)->first();
  if ($sr->school_id && $activeSchoolId && $sr->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
      abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
  }
  ```
* *Security Rationale*: Eliminates cross-tenant IDOR vulnerability in alumni and graduation state management.

### `app/Http/Controllers/SupportTeam/SubjectController.php`
* *Modification*: Replaced `$req->all()` with `$req->only(['name', 'my_class_id', 'teacher_id', 'slug'])` in `store()` and `update()`. Added existence check before updating or deleting.
* *Security Rationale*: Eliminates mass assignment risks and prevents hijacking of `school_id` across tenants.

### `app/Http/Controllers/SupportTeam/GradeController.php`
* *Modification*: Replaced `$req->all()` with `$req->only(['name', 'class_type_id', 'mark_from', 'mark_to', 'remark'])`. Added existence checking.
* *Security Rationale*: Eliminates mass assignment and prevents cross-tenant entity corruption.

### `app/Http/Controllers/SupportTeam/SectionController.php`
* *Modification*: Added validation of `$s = $this->my_class->findSection($id)` before updating or deleting.
* *Security Rationale*: Prevents null-pointer crashes and unauthorized operations on cross-tenant section IDs.

### `app/Http/Controllers/SupportTeam/MyClassController.php`
* *Modification*: Added existence verification of `$c = $this->my_class->find($id)` before calling update or delete.
* *Security Rationale*: Prevents null dereferences and unauthorized class mutations.

### `tests/Feature/CloudflareSecurityAuditVerificationTest.php`
* *Modification*: Expanded test suite from 10 tests to 16 tests (75 assertions):
  * Added `test_login_brute_force_is_throttled_after_max_attempts` (SEC-11).
  * Added `test_api_routes_enforce_rate_limiting` (SEC-12).
  * Added `test_file_uploads_reject_executable_extensions` (SEC-13).
  * Added `test_enterprise_security_headers_are_present` (SEC-14).
  * Added `test_cross_tenant_not_graduated_tampering_is_blocked` (SEC-15).
  * Added `test_cross_tenant_section_update_is_blocked` (SEC-16).
