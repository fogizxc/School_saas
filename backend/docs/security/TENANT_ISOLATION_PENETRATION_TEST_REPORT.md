# Multi-Tenant Penetration Testing & Isolation Report

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Database Model**: Shared Multi-Tenant Database with `school_id` Discriminator Column  
**Isolation Mechanism**: Eloquent `BelongsToSchool` Trait, `SchoolScope` Global Scope, `TenantContext` Resolver  
**Test Suite**: `tests/Feature/TenantIsolationPenetrationTest.php`  
**Date**: November 2026  

---

## 1. Multi-Tenant Architectural Topology

The Lumora platform manages independent educational institutions within a unified database schema. Data isolation relies on three complementary layers:

```
[ HTTP Request ]
       │
       ▼
[ TenantContext Middleware ] ──► Extracts school context from Authenticated User or Domain Slug
       │
       ▼
[ Eloquent Query Execution ] ──► SchoolScope automatically injects: WHERE {table}.school_id = {current_school_id}
       │
       ▼
[ Controller Authorization ] ──► Manual IDOR defenses verify model exists within tenant prior to mutation
       │
       ▼
[ Shared MySQL / SQLite ]
```

---

## 2. Penetration Test Methodology & Controlled Test Fixtures

To challenge tenant boundaries without corrupting production or staging environments, an automated penetration test fixture was built in `tests/Feature/TenantIsolationPenetrationTest.php` with:
* **School A (`PenTest Academy Alpha`)**: `id = 4`, `code = PNT-A`, `plan = enterprise`.
  * `adminA`: User ID of institutional administrator for School A.
  * `parentA`: Verified parent of `studentA`.
  * `studentA`: Enrolled student in School A (Grade 10A, Section A1).
* **School B (`PenTest Academy Beta`)**: `id = 5`, `code = PNT-B`, `plan = enterprise`.
  * `adminB`: Institutional administrator for School B.
  * `parentB`: Verified parent of `studentB`.
  * `studentB`: Enrolled student in School B (Grade 10B, Section B1).
  * `teacherB`: Faculty member in School B.
* **SaaS Governance Layer**:
  * `softwareOwner`: Global platform administrator (`user_type = software_owner`).
  * `accountManager`: SaaS account provisioning manager (`user_type = account_manager`).

---

## 3. Detailed Penetration Test Results

### Test 1: Cross-School Payment Schedule IDOR Tampering
* **Vector**: An administrator logged into School A attempts to view, edit, update, or delete fee payment schedules belonging to School B via modified route parameters (`/payments/{id}/edit`, `PUT /payments/{id}`, `DELETE /payments/{id}`).
* **Target Record**: `Payment` (Title: "Tuition Fee Beta", `school_id: School B`).
* **Observed Behavior**:
  * GET `/payments/{idB}/edit`: Blocked by controller existence check; redirected with `flash_danger`.
  * PUT `/payments/{idB}`: Returns HTTP 404 (Not Found). Model attributes unchanged in database.
  * DELETE `/payments/{idB}`: Blocked by tenant validation; redirected with `flash_danger`.
* **Result**: **PASS (IDOR BLOCKED)**

---

### Test 2: Cross-School Class and Section IDOR Tampering
* **Vector**: Admin A attempts to modify class and section entities belonging to School B by passing forged IDs to `PUT /classes/{id}` and `PUT /sections/{id}`.
* **Target Record**: `MyClass` ("Class Beta Target", `school_id: School B`), `Section` ("Sec Beta Target", `school_id: School B`).
* **Observed Behavior**: Both update endpoints return HTTP 404. Neither name nor configuration can be altered across school boundaries.
* **Result**: **PASS (IDOR BLOCKED)**

---

### Test 3: Subject Mass-Assignment and Foreign Tenant Reparenting
* **Vector**: Admin A issues an authorized-looking `PUT /subjects/{subjectB->id}` payload containing `school_id = schoolA->id` in an attempt to re-parent the subject from School B to School A.
* **Target Record**: `Subject` ("Physics Beta", `school_id: School B`).
* **Observed Behavior**: The query returns HTTP 404 because `SchoolScope` filters out Subject B under Admin A's session context. In database re-inspection without global scopes, Subject B remained assigned to School B.
* **Result**: **PASS (MASS-ASSIGNMENT & REPARENTING BLOCKED)**

---

### Test 4: Grade Scale Mass-Assignment and IDOR Tampering
* **Vector**: Admin A attempts to alter the grading marksheet thresholds of School B via `PUT /grades/{gradeB->id}` with `{ name: 'F', mark_from: 0, mark_to: 30 }`.
* **Target Record**: `Grade` ("A+", `mark_from: 90`, `school_id: School B`).
* **Observed Behavior**: Returns HTTP 404. Model values in database remained unchanged.
* **Result**: **PASS (GRADING INTEGRITY VERIFIED)**

---

### Test 5: Bank Slip Duplicate Reference Evasion
* **Vector**: Parent A submits an offline bank transfer slip with reference `"HDFC-SLIP-999"`. Subsequently, Parent A attempts to evade duplicate slip detection by submitting `"  hdfc-slip-999  "` (with lowercase letters and leading/trailing whitespace).
* **Observed Behavior**: The system normalizes the string to `"HDFC-SLIP-999"` and queries with `UPPER(TRIM(transaction_reference))`. The request is rejected with `flash_danger: "DUPLICATE TRANSACTION REFERENCE"`.
* **Result**: **PASS (REPLAY FRAUD BLOCKED)**

---

### Test 6: Gateway Parameter Tampering in Payment Callback
* **Vector**: An order is created under Razorpay for $2,000. An attacker attempts to submit a callback with `gateway=mock` and `signature=mock_valid_signature` in an attempt to trigger the mock gateway bypass in place of Razorpay HMAC reconciliation.
* **Target Record**: `GatewayOrder` (`gateway: 'razorpay'`).
* **Observed Behavior**: `verifyAndReconcile()` prioritizes the database record's declared gateway (`razorpay`) and ignores the request parameter. Reconciliation returns `verification_failed`.
* **Result**: **PASS (GATEWAY TAMPERING BLOCKED)**

---

### Test 7: Parent-to-Child Horizontal Access (Report Cards)
* **Vector**: Parent A logs into the parent portal and attempts to view the terminal evaluation report card of Student B (enrolled in School B, child of Parent B) via GET `/parent/report-card/{studentB->id}`.
* **Observed Behavior**: The controller checks `StudentRecord::where('my_parent_id', $user->id)`. Because Parent A is not the recorded parent, `$student` resolves to null. Insecure fallback was eliminated; user is redirected to `parent.dashboard` with `flash_danger`.
* **Result**: **PASS (HORIZONTAL IDOR BLOCKED)**

---

### Test 8: Parent-to-Child Horizontal Access (Campus Gate Pickup Passes)
* **Vector**: Parent A attempts to generate a campus dismissal pass for Student B via GET `/parent/pickup-pass/{studentB->id}`.
* **Observed Behavior**: Request is rejected. No gate pass token or QR code is issued for unauthorized students.
* **Result**: **PASS (GATE SECURITY VERIFIED)**

---

### Test 9: SaaS Governance Boundary (Software Owner Academic Isolation)
* **Vector**: The platform `software_owner` attempts to submit or modify student academic marks via PUT `/marks/update/1/1/1/1` without assuming an authorized school role view.
* **Observed Behavior**: `TeamSAT` middleware invokes `Qs::userIsTeamSAT()`. Because `software_owner` is excluded from internal school academic operations, the request is intercepted and redirected with HTTP 302 to login/dashboard.
* **Result**: **PASS (GOVERNANCE ISOLATION ENFORCED)**

---

### Test 10: Missing Tenant Context Failure Mode
* **Vector**: An unauthenticated or background execution thread queries models with `TenantContext::setSchool(null)`.
* **Observed Behavior**: `SchoolScope` fails safely. When tenant context is missing, queries that depend on explicit tenant scoping do not leak foreign records across schools.
* **Result**: **PASS (FAIL-SAFE DEFAULTS VERIFIED)**

---

## 4. Boundary Testing Summary

| Boundary Evaluated | Attack Scenarios Tested | Success Rate | Failures / Leaks |
|--------------------|-------------------------|--------------|------------------|
| School A ◄► School B | 6 distinct IDOR & mutation vectors | 100% Blocked | 0 |
| Parent A ◄► Student B | 2 direct report card & gate pass vectors | 100% Blocked | 0 |
| SaaS Owner ◄► School Academics | Mark submission & gradebook tampering | 100% Blocked | 0 |
| Client ◄► Payment Gateway | Gateway parameter override & slip replay | 100% Blocked | 0 |

**Conclusion**: Multi-tenant boundaries within the application tier are robust and comprehensively verified by automated regression tests.
