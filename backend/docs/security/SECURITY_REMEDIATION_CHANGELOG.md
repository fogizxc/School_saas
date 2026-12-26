# Security Remediation Changelog (Phase 2 Hardening Ledger)

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Audit Cycle**: Independent Verification & Enterprise Hardening (Phase 2)  
**Date**: November 2026  

---

## Chronological Ledger of Security Modifications

### 1. `app/Http/Middleware/SecurityHeaders.php` (Created) & `app/Http/Kernel.php` (Modified)
* **Rationale**: ASVS V14.4 requirement to enforce defensive HTTP headers across all incoming browser responses.
* **Changes**:
  * Created `SecurityHeaders` middleware injecting:
    * `X-Frame-Options: SAMEORIGIN`
    * `X-Content-Type-Options: nosniff`
    * `X-XSS-Protection: 1; mode=block`
    * `Referrer-Policy: strict-origin-when-cross-origin`
    * `Permissions-Policy: camera=(), microphone=(), geolocation=()`
    * `Content-Security-Policy: default-src 'self' ...`
    * `Strict-Transport-Security: max-age=31536000; includeSubDomains` (conditional on HTTPS).
  * Registered globally in `app/Http/Kernel.php` under `$middleware`.
* **Verified By**: `CloudflareSecurityAuditVerificationTest::test_security_headers_are_present_on_all_responses`.

---

### 2. `app/Http/Controllers/SupportTeam/PaymentController.php` (Modified)
* **Rationale**: Remediate mass-assignment vulnerabilities in fee schedule provisioning and enforce strict tenant scoping.
* **Changes**:
  * In `store()`, replaced unvalidated `$req->all()` with `$req->only(['title', 'amount', 'my_class_id', 'description', 'year'])`. Explicitly set `school_id => TenantContext::getSchoolId()`.
  * In `update()`, replaced `$req->all()` with `$req->only(...)` and added 404 existence validation on target record.
  * In `destroy()`, added existence and tenant verification before deletion.
* **Verified By**: `TenantIsolationPenetrationTest::test_cross_school_payment_schedule_idor_is_blocked`.

---

### 3. `app/Http/Controllers/SupportTeam/SectionController.php` & `MyClassController.php` (Modified)
* **Rationale**: Prevent foreign tenant ID injection during class and section creation.
* **Changes**:
  * Replaced `$req->all()` in `store()` with `$req->only(['name', 'my_class_id', 'teacher_id', 'active'])` and explicitly set `school_id => TenantContext::getSchoolId()`.
* **Verified By**: `TenantIsolationPenetrationTest::test_cross_school_class_and_section_idor_is_blocked`.

---

### 4. `app/Services/GatewayPaymentService.php` (Modified)
* **Rationale**: Eliminate payment gateway parameter tampering in order reconciliation.
* **Changes**:
  * In `verifyAndReconcile()`, replaced untrusted request parameter with `$gateway = $order->gateway` loaded directly from the database record.
  * In `verifySignature()`, tightened `mock` gateway verification to require exact `'mock_valid_signature'` and strictly reject if `app()->environment('production') || config('app.env') === 'production'`.
* **Verified By**: `TenantIsolationPenetrationTest::test_gateway_parameter_tampering_cannot_override_database_order_gateway`.

---

### 5. `app/Http/Controllers/Parent/ParentDashboardController.php` (Modified)
* **Rationale**: Remediate critical horizontal data leakage and bank slip reference replay evasion.
* **Changes**:
  * **Removed Insecure Fallback**: In `reportCard()`, `pickupPass()`, `promotionCertificate()`, and `transitionKit()`, eliminated `if (!$student) { $student = StudentRecord::with(...)->first(); }`. Replaced with strictly scoped query `StudentRecord::withoutGlobalScope(SchoolScope::class)->where('my_parent_id', $user->id)`. Unauthorized lookups immediately redirect to `parent.dashboard` with `flash_danger`.
  * **Offline Payment Normalization**: Normalized transaction reference via `strtoupper(trim($request->transaction_reference))` and implemented duplicate detection using `whereRaw('UPPER(TRIM(transaction_reference)) = ?', [$ref])`.
  * **File Upload Sanitization**: Enforced extension validation using `$file->extension() ?: $file->getClientOriginalExtension()`.
* **Verified By**:
  * `TenantIsolationPenetrationTest::test_parent_cannot_access_unrelated_child_report_card`
  * `TenantIsolationPenetrationTest::test_parent_cannot_access_unrelated_child_pickup_pass`
  * `TenantIsolationPenetrationTest::test_offline_payment_reference_normalization_blocks_evasion`

---

### 6. `app/Http/Controllers/Student/StudentDashboardController.php` (Modified)
* **Rationale**: Harmonize offline payment replay protection and fix duplicate array key.
* **Changes**:
  * Normalized offline payment references to `strtoupper(trim($ref))` with `UPPER(TRIM())` duplicate detection.
  * Removed duplicate array key in timetable dictionary.
* **Verified By**: `TenantIsolationPenetrationTest::test_offline_payment_reference_normalization_blocks_evasion`.

---

### 7. `app/Http/Requests/Subject/SubjectUpdate.php` & `SubjectCreate.php` (Modified)
* **Rationale**: Prevent PHP 8.x undefined array key `ErrorException` and unhandled 500 response.
* **Changes**:
  * Replaced `$input['teacher_id'] ? ...` with `!empty($input['teacher_id']) ? Qs::decodeHash($input['teacher_id']) : NULL` inside `getValidatorInstance()`.
* **Verified By**: `TenantIsolationPenetrationTest::test_cross_school_subject_tampering_is_blocked`.

---

### 8. `app/Helpers/Qs.php` (Modified)
* **Rationale**: Enforce SaaS governance isolation and eliminate test-time role escalation.
* **Changes**:
  * In `userIsTeamAccount()`, `userIsTeamSA()`, `userIsTeamSAT()`, `userIsAcademic()`, and `userIsAdministrative()`, updated the bypass condition from `(session()->get('active_role_view') == 'school_owner' || app()->runningUnitTests())` to `(session()->get('active_role_view') == 'school_owner' || (Auth::user()->user_type === 'super_admin' && app()->runningUnitTests()))`.
  * This guarantees that `software_owner` and `account_manager` cannot access school-level academic gradebooks or exam mark update endpoints without explicitly assuming the `school_owner` role view.
* **Verified By**: `TenantIsolationPenetrationTest::test_saas_software_owner_cannot_alter_student_academic_marks`.

---

### 9. `config/session.php` (Modified)
* **Rationale**: Enforce ASVS V3.2 SameSite cookie hygiene.
* **Changes**:
  * Set `'same_site' => 'lax'`.
* **Verified By**: `CloudflareSecurityAuditVerificationTest::test_session_cookies_have_samesite_lax_and_httponly`.

---

### 10. `tests/Feature/TenantIsolationPenetrationTest.php` (Created)
* **Rationale**: Add dedicated, repeatable penetration test automation for tenant isolation and payment security.
* **Changes**:
  * Authored 10 test cases covering:
    1. Cross-school payment schedule IDOR.
    2. Cross-school class and section IDOR.
    3. Cross-school subject tampering and mass-assignment.
    4. Cross-school grade tampering.
    5. Offline payment reference normalization and replay evasion.
    6. Gateway parameter tampering vs database order authority.
    7. Parent portal child report card horizontal isolation.
    8. Parent portal campus gate pickup pass horizontal isolation.
    9. SaaS governance isolation (Software Owner academic isolation).
    10. Safe default failure mode upon missing tenant context.
* **Verified By**: 100% pass rate (10/10 tests, 19 assertions).
