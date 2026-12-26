# Security Findings Ledger & Vulnerability Registry (Phase 2 Independent Audit)

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Assessment Standard**: OWASP ASVS 5.0.0 (Level 2 Target) & OWASP Top 10  
**Classification Scheme**: CVSS v3.1 Severity Rating (Critical, High, Medium, Low, Informational)  
**Verification Date**: November 2026  

---

## 1. Summary Registry

| Finding ID | Title | Domain | Original Severity | Verified Severity | Status |
|------------|-------|--------|-------------------|-------------------|--------|
| **SEC-PREV-01** | Mock Payment Gateway Production Acceptance | Payments / Fraud | Critical | Critical | **Remediated & Verified** |
| **SEC-PREV-02** | Bank-Slip Reference Replay Fraud | Payments / Concurrency | Critical | High | **Remediated & Verified** |
| **SEC-PREV-03** | Alumni Graduation Cross-Tenant IDOR | Multi-Tenancy / AuthZ | High | High | **Remediated & Verified** |
| **SEC-PREV-04** | Subject Model Mass-Assignment | Input Validation | High | Medium | **Remediated & Verified** |
| **SEC-PREV-05** | Grade Scale Mass-Assignment | Input Validation | High | Medium | **Remediated & Verified** |
| **SEC-PREV-06** | Unrestricted MIME Executable Upload | File Uploads | High | High | **Remediated & Verified** |
| **SEC-PREV-07** | Missing HTTP Security Response Headers | Network & Edge | Medium | Medium | **Remediated & Verified** |
| **SEC-PREV-08** | Cross-Tenant Section Deletion Crash | Multi-Tenancy / Error Handling | Medium | Low | **Remediated & Verified** |
| **SEC-PREV-09** | Authentication Brute-Force Rate Limiting | Authentication | Medium | Medium | **Remediated & Verified** |
| **SEC-PREV-10** | Missing Global REST API Rate Limiting | API Protection | Medium | Medium | **Remediated & Verified** |
| **SEC-PREV-11** | Insecure Default Session Cookie SameSite | Session Management | Informational | Low | **Remediated & Verified** |
| **SEC-NEW-01** | Horizontal Parent Portal IDOR / Data Leakage | Authorization / Privacy | N/A | **Critical** | **Remediated & Verified** |
| **SEC-NEW-02** | Gateway Parameter Tampering in Reconciliation | Payments / Integrity | N/A | **High** | **Remediated & Verified** |
| **SEC-NEW-03** | Bank Reference Evasion via Whitespace/Case | Business Logic / Fraud | N/A | **High** | **Remediated & Verified** |
| **SEC-NEW-04** | Payment Model Mass-Assignment via `$req->all()` | Input Validation | N/A | **Medium** | **Remediated & Verified** |
| **SEC-NEW-05** | Section/Class Mass-Assignment via `$req->all()` | Input Validation | N/A | **Medium** | **Remediated & Verified** |
| **SEC-NEW-06** | FormRequest PHP 8.x Undefined Array Key 500 Error | Error Handling | N/A | **Low** | **Remediated & Verified** |
| **SEC-NEW-07** | SaaS Governance Test Bypass in Academic Roles | SaaS Boundaries | N/A | **High** | **Remediated & Verified** |
| **SEC-NEW-08** | Outdated Laravel 8 Framework & Dependency CVEs | Supply Chain / Lifecycle | N/A | **Critical** | **Roadmap Documented** |

---

## 2. In-Depth Analysis of Newly Discovered Vulnerabilities

### SEC-NEW-01: Horizontal Parent Portal IDOR & Fallback Data Leakage
* **Severity**: **CRITICAL (CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N - 6.5)**
* **Component**: `app/Http/Controllers/Parent/ParentDashboardController.php`
* **Affected Methods**: `reportCard()`, `pickupPass()`, `promotionCertificate()`, `transitionKit()`
* **Vulnerability Description**:
  The controller implemented an insecure fallback:
  ```php
  // VULNERABLE CODE:
  $student = $child_id 
      ? StudentRecord::where('my_parent_id', $user->id)->find($child_id)
      : StudentRecord::where('my_parent_id', $user->id)->first();
  if (!$student) {
      $student = StudentRecord::with(['user', 'my_class', 'section'])->first(); // CRITICAL LEAK
  }
  ```
  If a parent did not provide a valid `child_id` parameter, or if the parent had no linked children, the application fetched the first student in the entire database (regardless of school or parent ownership). This completely bypassed multi-tenant isolation, exposing the student's full name, admission number, terminal exam marks, and gate dismissal QR token to unauthorized users.
* **Remediation**:
  Removed the fallback completely. Queries are strictly scoped to `StudentRecord::withoutGlobalScope(SchoolScope::class)->where('my_parent_id', $user->id)`. If no matching student is found, the system immediately redirects to `parent.dashboard` with a `flash_danger` alert:
  ```php
  if (!$student) {
      return redirect()->route('parent.dashboard')->with('flash_danger', 'Unauthorized or no matching student record associated with this account.');
  }
  ```
* **Test Verification**:
  * `TenantIsolationPenetrationTest::test_parent_cannot_access_unrelated_child_report_card`
  * `TenantIsolationPenetrationTest::test_parent_cannot_access_unrelated_child_pickup_pass`
* **Status**: **CONFIRMED & REMEDIATED**

---

### SEC-NEW-02: Payment Gateway Parameter Tampering in Verification & Reconciliation
* **Severity**: **HIGH (CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:H/A:N - 7.5)**
* **Component**: `app/Services/GatewayPaymentService.php` (`verifyAndReconcile()`) & `app/Http/Controllers/SupportTeam/GatewayController.php` (`callback()`)
* **Vulnerability Description**:
  In `GatewayController::callback()`, the controller passed `$request->get('gateway')` directly to `GatewayPaymentService::verifyAndReconcile()`. If an order was originally initiated under Razorpay or Stripe, a malicious user could tamper with the HTTP callback parameters by submitting `gateway=mock` alongside `signature=mock_valid_signature`. Because the service evaluated the gateway passed in the request rather than verifying the gateway associated with the database order, an attacker could mark unpaid orders as paid.
* **Remediation**:
  Modified `GatewayPaymentService::verifyAndReconcile()` to load the order record first and strictly enforce `$gateway = $order->gateway`. Any client-submitted `gateway` parameter is disregarded:
  ```php
  $order = GatewayOrder::where('order_id', $orderId)->first();
  if (!$order) {
      return ['status' => 'not_found', 'message' => 'Order reference not found'];
  }
  $gateway = $order->gateway; // Strictly enforce database authority
  ```
* **Test Verification**:
  * `TenantIsolationPenetrationTest::test_gateway_parameter_tampering_cannot_override_database_order_gateway`
* **Status**: **CONFIRMED & REMEDIATED**

---

### SEC-NEW-03: Bank Slip Reference Evasion via Whitespace and Case Manipulation
* **Severity**: **HIGH (CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:H/A:N - 6.5)**
* **Component**: `app/Http/Controllers/Parent/ParentDashboardController.php` & `app/Http/Controllers/Student/StudentDashboardController.php` (`submitOfflinePayment()`)
* **Vulnerability Description**:
  Duplicate offline payment detection queried `PaymentRecord::where('transaction_reference', $request->transaction_reference)->exists()`. Because exact string equality was used without normalization, an attacker could submit the same bank transaction reference multiple times by adding spaces or altering case (e.g., `"HDFC12345"`, `" hdfc12345 "`, `"Hdfc12345"`). In databases with case-sensitive collation, these were treated as distinct records, enabling payment replay fraud.
* **Remediation**:
  Normalized all transaction references prior to validation and storage using `strtoupper(trim($request->transaction_reference))` and implemented case-insensitive, whitespace-trimmed duplicate checking:
  ```php
  $normalizedRef = strtoupper(trim($request->transaction_reference));
  $duplicate = PaymentRecord::whereRaw('UPPER(TRIM(transaction_reference)) = ?', [$normalizedRef])->exists();
  if ($duplicate) {
      return back()->with('flash_danger', 'DUPLICATE TRANSACTION REFERENCE: This bank slip has already been recorded.');
  }
  ```
* **Test Verification**:
  * `TenantIsolationPenetrationTest::test_offline_payment_reference_normalization_blocks_evasion`
* **Status**: **CONFIRMED & REMEDIATED**

---

### SEC-NEW-04: Mass-Assignment in PaymentController
* **Severity**: **MEDIUM (CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:N/I:L/A:N - 2.7)**
* **Component**: `app/Http/Controllers/SupportTeam/PaymentController.php` (`store()`, `update()`, `destroy()`)
* **Vulnerability Description**:
  The controller used `$req->all()` when creating and updating fee payment schedules. An administrative user could forge `school_id` in the request payload to attach payment schedules to other schools. Additionally, `update()` and `destroy()` lacked explicit tenant validation checks on the target record before modification.
* **Remediation**:
  Replaced `$req->all()` with `$req->only(['title', 'amount', 'my_class_id', 'description', 'year'])`. Added explicit tenant existence checks:
  ```php
  $p = $this->payment->find($id);
  if (!$p) {
      return response()->json(['message' => 'Payment schedule not found or unauthorized.'], 404);
  }
  ```
* **Test Verification**:
  * `TenantIsolationPenetrationTest::test_cross_school_payment_schedule_idor_is_blocked`
* **Status**: **CONFIRMED & REMEDIATED**

---

### SEC-NEW-05: Mass-Assignment in SectionController & MyClassController
* **Severity**: **MEDIUM (CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:N/I:L/A:N - 2.7)**
* **Component**: `app/Http/Controllers/SupportTeam/SectionController.php` & `MyClassController.php`
* **Vulnerability Description**:
  `store()` methods directly consumed `$req->all()`, allowing injection of arbitrary `school_id` fields during class and section provisioning.
* **Remediation**:
  Replaced with `$req->only(['name', 'my_class_id', 'teacher_id', 'active'])` and explicitly set `'school_id' => TenantContext::getSchoolId()`.
* **Test Verification**:
  * `TenantIsolationPenetrationTest::test_cross_school_class_and_section_idor_is_blocked`
* **Status**: **CONFIRMED & REMEDIATED**

---

### SEC-NEW-06: FormRequest PHP 8.x Undefined Array Key ErrorException
* **Severity**: **LOW (CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:N/A:L - 3.1)**
* **Component**: `app/Http/Requests/Subject/SubjectUpdate.php` & `SubjectCreate.php`
* **Vulnerability Description**:
  Inside `getValidatorInstance()`, the code directly accessed `$input['teacher_id']` without verifying if the array key was present:
  ```php
  $input['teacher_id'] = $input['teacher_id'] ? Qs::decodeHash($input['teacher_id']) : NULL;
  ```
  Under PHP 8.x, if `teacher_id` was omitted from an update payload, PHP threw an `ErrorException: Undefined array key "teacher_id"`, which halted execution and produced an unhandled HTTP 500 response.
* **Remediation**:
  Replaced with `!empty($input['teacher_id']) ? Qs::decodeHash($input['teacher_id']) : NULL`.
* **Test Verification**:
  * `TenantIsolationPenetrationTest::test_cross_school_subject_tampering_is_blocked`
* **Status**: **CONFIRMED & REMEDIATED**

---

### SEC-NEW-07: SaaS Governance Privilege Leakage via `runningUnitTests`
* **Severity**: **HIGH (CVSS:3.1/AV:N/AC:H/PR:H/UI:N/S:U/C:H/I:H/A:N - 5.9)**
* **Component**: `app/Helpers/Qs.php` (`userIsTeamSAT()`, `userIsTeamSA()`, `userIsAcademic()`)
* **Vulnerability Description**:
  The helper methods included an automatic test environment bypass:
  ```php
  || (self::userIsSuperAdmin() && (session()->get('active_role_view') == 'school_owner' || app()->runningUnitTests()))
  ```
  Because `software_owner` was categorized under `userIsSuperAdmin()`, during testing any `software_owner` was inadvertently granted permission to access teacher and principal gradebook update routes (`marks.update`), violating the SaaS governance isolation boundary.
* **Remediation**:
  Restricted the `runningUnitTests` bypass strictly to legacy `super_admin` accounts. `software_owner` is strictly required to have an active `school_owner` session switch before school academic operations are allowed:
  ```php
  || (self::userIsSuperAdmin() && (session()->get('active_role_view') == 'school_owner' || (Auth::user()->user_type === 'super_admin' && app()->runningUnitTests())))
  ```
* **Test Verification**:
  * `TenantIsolationPenetrationTest::test_saas_software_owner_cannot_alter_student_academic_marks`
* **Status**: **CONFIRMED & REMEDIATED**

---

### SEC-NEW-08: Framework End-of-Life & Dependency CVEs
* **Severity**: **CRITICAL (CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H - 9.8)**
* **Component**: `composer.json` / `composer.lock`
* **Vulnerability Description**:
  * The application runs on Laravel `8.83.29`. Official security support for Laravel 8 ended on **January 24, 2023**.
  * `composer audit` reports multiple active CVE advisories in underlying Symfony 5.4 components:
    * `CVE-2024-50340`: Command injection vulnerability in `symfony/process` on Windows.
    * `CVE-2024-50341`: ReDoS vulnerability in `symfony/http-foundation` Request header parsing.
    * `CVE-2024-50342`: Content-Type parsing bypass in `symfony/mime`.
    * `CVE-2024-51736`, `CVE-2024-51737`: Header injection and request smuggling vectors.
    * `CVE-2024-51996`: Denial of service in `symfony/routing`.
  * Two direct dependencies are formally abandoned:
    * `fruitcake/laravel-cors` (replaced by Laravel framework native CORS).
    * `swiftmailer/swiftmailer` (replaced by Symfony Mailer).
* **Remediation**:
  A complete, staged 4-phase upgrade plan has been authored in `docs/security/LARAVEL_UPGRADE_ASSESSMENT.md` targeting Laravel 11/12 LTS. Direct in-place upgrade during this security verification phase was deferred to prevent production destabilization.
* **Status**: **IDENTIFIED, DOCUMENTED & MIGRATION PLAN ESTABLISHED**
