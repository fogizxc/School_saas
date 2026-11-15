# SaaS Threat Model & Attack Surface Analysis (STRIDE)

**Project**: Inspired Academy (Lumora Multi-School SaaS Architecture)  
**Date**: November 2026  
**Methodology**: STRIDE, Attack Trees, Trust Boundary Analysis

---

## 1. System Overview & Trust Boundaries

```
[ Public Internet / Untrusted Clients ]
                  │
            Cloudflare Edge (WAF, DDoS, TLS Termination)
                  │
        ┌─────────▼─────────────────────────────────────┐
        │  Trust Boundary 1: Authentication & Rate Gate  │
        │  (Login Throttling, Security Headers, CSRF)   │
        └─────────┬─────────────────────────────────────┘
                  │
        ┌─────────▼─────────────────────────────────────┐
        │  Trust Boundary 2: Multi-Tenant Boundary       │
        │  (SchoolScope, TenantContext, Tenant IDs)     │
        │  [School A Data]   ≠   [School B Data]        │
        └─────────┬─────────────────────────────────────┘
                  │
        ┌─────────▼─────────────────────────────────────┐
        │  Trust Boundary 3: Role Hierarchy & Privileges │
        │  SaaS Tier: Software Owner, Account Manager   │
        │  School Tier: School Owner, Principal, Staff  │
        │  End-Users: Teachers, Students, Parents       │
        └───────────────────────────────────────────────┘
```

---

## 2. STRIDE Threat Analysis

### 2.1 Spoofing (Identity Deception)
* **Threat**: Attacker attempts credential stuffing or brute-forcing accounts on the `/login` endpoint.
  * **Attacker Capability**: Distributed botnet or automated HTTP POST scripts.
  * **Impact**: Account takeover of school administrators or teachers.
  * **Mitigation**: Composite rate limiting (`ThrottlesLogins`) locking out IP/identity after 5 attempts for 60 seconds; compulsory first-time password reset.
  * **Test**: `CloudflareSecurityAuditVerificationTest::test_login_brute_force_is_throttled_after_max_attempts`.

### 2.2 Tampering (Data Modification)
* **Threat 1**: A school admin from School A submits an ID belonging to School B to alter another institution's student records (`st.not_graduated`) or sections (`sections.update`).
  * **Impact**: Cross-tenant data corruption.
  * **Mitigation**: Eloquent `SchoolScope` global filtering combined with controller-level `abort(403)` on mismatched `school_id`.
  * **Test**: `CloudflareSecurityAuditVerificationTest::test_cross_tenant_not_graduated_tampering_is_blocked` and `test_cross_tenant_section_update_is_blocked`.
* **Threat 2**: Student uploads malicious `.php` script or `.sh` backdoor masquerading as homework or fee receipt.
  * **Impact**: Remote code execution (RCE) on the server.
  * **Mitigation**: Strict whitelist MIME validation (`mimes:pdf,docx,doc,jpg,png,zip`), random hash filename renaming, storage outside webroot execution path.
  * **Test**: `CloudflareSecurityAuditVerificationTest::test_file_uploads_reject_executable_extensions`.
* **Threat 3**: Offline payment replay attack by reusing previously verified bank transaction references.
  * **Impact**: Fraudulent fee balance clearance without actual payment.
  * **Mitigation**: Receipt database lookup rejecting duplicate `transaction_reference` strings across active receipts.
  * **Test**: `SystemFraudRemediationTest::test_duplicate_bank_slip_reference_blocked`.

### 2.3 Repudiation (Disputing Actions)
* **Threat**: An accountant or staff member denies granting fee waivers or modifying receipts.
  * **Impact**: Financial fraud or internal accounting discrepancies.
  * **Mitigation**: Immutable receipt records; `audit_log` records; receipt locking mechanism preventing deletion of finalized records (`SystemFraudRemediationTest`).

### 2.4 Information Disclosure (Data Leakage)
* **Threat 1**: Student or parent views fee slips, financial records, or exam papers belonging to other students.
  * **Impact**: Violation of student privacy and family financial confidentiality.
  * **Mitigation**: Receipt vouchers verify that authenticated user is either the student owner, the verified parent (`userIsMyChild`), or authorized cashier (`teamAccount`). Mismatched requests abort with 403.
  * **Test**: `CloudflareSecurityAuditVerificationTest::test_receipt_voucher_idor_is_blocked_for_unauthorized_users`.
* **Threat 2**: Accountant search auto-suggest leaking student names across schools.
  * **Impact**: Multi-tenant data leakage.
  * **Mitigation**: Query explicitly scoped to active school tenant ID.
  * **Test**: `CloudflareSecurityAuditVerificationTest::test_search_students_does_not_leak_other_schools_students`.

### 2.5 Denial of Service (Resource Exhaustion)
* **Threat**: Malicious actor floods `/api/v1/*` or PIN verification endpoints with rapid requests.
  * **Impact**: Server CPU/database saturation and unavailability for legitimate users.
  * **Mitigation**: Global REST API rate limiter (60 req/min) and route-level throttle (10 req/min on PIN verification, 20 req/min on offline payment submission).
  * **Test**: `CloudflareSecurityAuditVerificationTest::test_pin_verification_endpoint_is_rate_limited` and `test_api_routes_enforce_rate_limiting`.

### 2.6 Elevation of Privilege (Unauthorized Access)
* **Threat 1**: Regular teacher accesses Principal Approvals Cockpit (`principal.approvals`) or fee concession desk.
  * **Impact**: Unauthorized authorization of leave, fee waivers, or disciplinary actions.
  * **Mitigation**: `Principal` custom middleware inspecting `Auth::user()->user_type == 'principal'`. Non-authorized users redirected.
  * **Test**: `CloudflareSecurityAuditVerificationTest::test_principal_approvals_desk_is_restricted_from_regular_teachers`.
* **Threat 2**: SaaS Account Manager resets Software Owner or School Owner credentials.
  * **Impact**: Total compromise of SaaS root administration.
  * **Mitigation**: Explicit guard in `CredentialManagementService` and `AccountManagerController` blocking resets against higher-privileged roles.
  * **Test**: `SoftwareOwnerAndAccountManagerTest::test_account_manager_strictly_cannot_reset_software_owner`.
