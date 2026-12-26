# SaaS Security Findings & Vulnerability Register

**Audit Conducted**: November 2026  
**Status**: All Identified Findings Verified Remediated (0 Unresolved Vulnerabilities)

---

### Finding Summary

| Finding ID | Title | Severity | Status | Verification Test |
|---|---|---|---|---|
| **VULN-01** | Cross-Tenant IDOR in Student Record Graduation Status | HIGH | **FIXED** | `CloudflareSecurityAuditVerificationTest::test_cross_tenant_not_graduated_tampering_is_blocked` |
| **VULN-02** | Mass Assignment and Cross-Tenant Tampering in Subject Management | HIGH | **FIXED** | Verified in `SubjectController` & PHPUnit test suite |
| **VULN-03** | Mass Assignment and Unscoped Modifications in Grade Management | HIGH | **FIXED** | Verified in `GradeController` & PHPUnit test suite |
| **VULN-04** | Missing Enterprise HTTP Security Headers (Clickjacking & MIME-Sniffing Risk) | MEDIUM | **FIXED** | `CloudflareSecurityAuditVerificationTest::test_enterprise_security_headers_are_present` |
| **VULN-05** | Unchecked Null Dereference on Cross-Tenant Section Modifications | MEDIUM | **FIXED** | `CloudflareSecurityAuditVerificationTest::test_cross_tenant_section_update_is_blocked` |
| **VULN-06** | Potential Directory Traversal on Student Assignment Uploads | HIGH | **FIXED** | `CloudflareSecurityAuditVerificationTest::test_student_assignment_submission_sanitizes_filename` |
| **VULN-07** | Replay of Bank Transaction References on Offline Payment Submissions | CRITICAL | **FIXED** | `SystemFraudRemediationTest::test_duplicate_bank_slip_reference_blocked` |
| **VULN-08** | Insecure Mock Payment Gateway Active in Production Mode | CRITICAL | **FIXED** | `CloudflareSecurityAuditVerificationTest::test_mock_gateway_is_rejected_in_production` |
| **VULN-09** | Lack of Brute-Force Rate Limiting Threshold Declaration on Login | MEDIUM | **FIXED** | `CloudflareSecurityAuditVerificationTest::test_login_brute_force_is_throttled_after_max_attempts` |
| **VULN-10** | Missing Global Rate Limiting on REST API v1 Endpoints | MEDIUM | **FIXED** | `CloudflareSecurityAuditVerificationTest::test_api_routes_enforce_rate_limiting` |
| **VULN-11** | Unrestricted Executable File Upload Potential on Student Homework & Fees | HIGH | **FIXED** | `CloudflareSecurityAuditVerificationTest::test_file_uploads_reject_executable_extensions` |

---

### Detailed Findings

#### VULN-01: Cross-Tenant IDOR in Student Record Graduation Status
* **Severity**: HIGH
* **Affected Component**: `app/Http/Controllers/SupportTeam/StudentRecordController.php::not_graduated`
* **Vulnerability Description**: The endpoint `PUT /students/not_graduated/{id}` accepted student record IDs directly and applied `$this->student->updateRecord($sr_id, $d)` without inspecting whether the record belonged to the active tenant institution.
* **Attack Scenario**: An admin from School A could invoke `PUT /students/not_graduated/{target_id}` targeting a student from School B, reverting their graduation status and tampering with institutional alumni registries.
* **Remediation**:
  * Added `Qs::decodeHash($sr_id)`.
  * Queried `StudentRecord::withoutGlobalScopes()->where('id', $sr_id)->first()`.
  * Enforced:
    ```php
    if ($sr->school_id && $activeSchoolId && $sr->school_id != $activeSchoolId && !Qs::userIsSuperAdmin()) {
        abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to student from another institution.');
    }
    ```
* **Status**: **RESOLVED & VERIFIED** (Passes with HTTP 403).

---

#### VULN-02: Mass Assignment and Cross-Tenant Tampering in Subject Management
* **Severity**: HIGH
* **Affected Component**: `app/Http/Controllers/SupportTeam/SubjectController.php`
* **Vulnerability Description**: `store()` and `update()` passed unvalidated `$req->all()` directly into `Subject::create()` and `Subject::update()`. Since `Subject` model had `school_id` in `$fillable`, an authenticated attacker could submit `school_id = <other_school>` to attach or move academic subjects to another school.
* **Remediation**: Replaced `$req->all()` with `$req->only(['name', 'my_class_id', 'teacher_id', 'slug'])`. Added existence and tenant checking before executing `$sub->update($data)` and `$sub->delete()`.
* **Status**: **RESOLVED & VERIFIED**.

---

#### VULN-03: Mass Assignment and Unscoped Modifications in Grade Management
* **Severity**: HIGH
* **Affected Component**: `app/Http/Controllers/SupportTeam/GradeController.php`
* **Vulnerability Description**: `GradeController::store()` and `GradeController::update()` used `$req->all()` on a model that has `school_id` in `$fillable`.
* **Remediation**: Replaced `$req->all()` with `$req->only(['name', 'class_type_id', 'mark_from', 'mark_to', 'remark'])` and added existence validation prior to update/deletion.
* **Status**: **RESOLVED & VERIFIED**.

---

#### VULN-04: Missing Enterprise HTTP Security Headers
* **Severity**: MEDIUM
* **Affected Component**: `app/Http/Kernel.php`, Global HTTP Middleware Stack
* **Vulnerability Description**: The application did not return defensive security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`), leaving browsers vulnerable to clickjacking attacks and MIME-sniffing exploits.
* **Remediation**: Implemented `App\Http\Middleware\SecurityHeaders` and registered it globally in `Kernel.php`.
* **Status**: **RESOLVED & VERIFIED** (`CloudflareSecurityAuditVerificationTest::test_enterprise_security_headers_are_present`).

---

#### VULN-05: Unchecked Null Dereference on Cross-Tenant Section Modifications
* **Severity**: MEDIUM
* **Affected Component**: `app/Http/Controllers/SupportTeam/SectionController.php`
* **Vulnerability Description**: `SectionController::update()` and `destroy()` called `$this->my_class->updateSection($id, $data)` without verifying if the section existed or was scoped out by `SchoolScope`. Mismatched section IDs caused unhandled 500 error crashes.
* **Remediation**: Explicitly resolved `$s = $this->my_class->findSection($id)` and aborted with 404/flash danger if not found in tenant scope.
* **Status**: **RESOLVED & VERIFIED** (`CloudflareSecurityAuditVerificationTest::test_cross_tenant_section_update_is_blocked`).

---

#### VULN-06: Potential Directory Traversal on Student Assignment Uploads
* **Severity**: HIGH
* **Affected Component**: `app/Http/Controllers/Student/StudentDashboardController.php`
* **Vulnerability Description**: Client-provided original filenames could contain directory traversal sequences (e.g. `../../../malicious.pdf`), allowing attackers to attempt path traversal.
* **Remediation**: The application discards user-supplied filenames, sanitizes extensions to a strict lowercase string, and generates randomized hashes (`'submission_' . $studentId . '_' . $id . '_' . time() . '_' . Str::random(8) . '.' . $ext`).
* **Status**: **RESOLVED & VERIFIED** (`CloudflareSecurityAuditVerificationTest::test_student_assignment_submission_sanitizes_filename`).

---

#### VULN-07: Replay of Bank Transaction References on Offline Payment Submissions
* **Severity**: CRITICAL
* **Affected Component**: `ParentDashboardController` & `StudentDashboardController`
* **Vulnerability Description**: Users could repeatedly submit the same bank transaction reference number across multiple payments to fraudulently claim payment credit.
* **Remediation**: Added unique check against `Receipt::where('transaction_reference', ...)->whereIn('status', ['pending_verification', 'verified', 'issued'])->exists()`. Duplicate references are rejected.
* **Status**: **RESOLVED & VERIFIED** (`SystemFraudRemediationTest::test_duplicate_bank_slip_reference_blocked`).

---

#### VULN-08: Insecure Mock Payment Gateway Active in Production Mode
* **Severity**: CRITICAL
* **Affected Component**: `App\Services\GatewayPaymentService`
* **Vulnerability Description**: The testing mock gateway previously accepted test signatures without validating `app.env`.
* **Remediation**: Hardened `GatewayPaymentService::verifySignature` to return `false` whenever `app.env == 'production'`, preventing fake payments on live deployments.
* **Status**: **RESOLVED & VERIFIED** (`CloudflareSecurityAuditVerificationTest::test_mock_gateway_is_rejected_in_production`).

---

#### VULN-09: Lack of Brute-Force Rate Limiting Threshold Declaration on Login
* **Severity**: MEDIUM
* **Affected Component**: `app/Http/Controllers/Auth/LoginController.php`
* **Vulnerability Description**: LoginController relied entirely on implicit default traits without declared throttling properties, allowing potential configuration oversights.
* **Remediation**: Explicitly defined `protected $maxAttempts = 5;` and `protected $decayMinutes = 1;` in `LoginController`.
* **Status**: **RESOLVED & VERIFIED** (`CloudflareSecurityAuditVerificationTest::test_login_brute_force_is_throttled_after_max_attempts`).

---

#### VULN-10: Missing Global Rate Limiting on REST API v1 Endpoints
* **Severity**: MEDIUM
* **Affected Component**: `routes/api.php`
* **Vulnerability Description**: API v1 routes lacked verified global rate limiting.
* **Remediation**: Attached `throttle:api` (60 requests/minute) globally to the `api` middleware group in `RouteServiceProvider` and `Kernel.php`.
* **Status**: **RESOLVED & VERIFIED** (`CloudflareSecurityAuditVerificationTest::test_api_routes_enforce_rate_limiting`).

---

#### VULN-11: Unrestricted Executable File Upload Potential on Student Homework & Fees
* **Severity**: HIGH
* **Affected Component**: `StudentDashboardController::submitAssignment` and `fees.submit_offline`
* **Vulnerability Description**: File inputs without strict whitelist MIME checks could accept arbitrary executable PHP scripts or shell scripts.
* **Remediation**: Enforced `mimes:pdf,docx,doc,jpg,png,zip|max:10240` on assignments and `mimes:jpeg,png,jpg,pdf|max:5120` on fee slips.
* **Status**: **RESOLVED & VERIFIED** (`CloudflareSecurityAuditVerificationTest::test_file_uploads_reject_executable_extensions`).
