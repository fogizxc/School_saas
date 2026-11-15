# Security Test Plan & Regression Suite

**Project**: Inspired Academy (Lumora Multi-School SaaS Architecture)  
**Target Suite**: `tests/Feature/CloudflareSecurityAuditVerificationTest.php`  
**Framework**: PHPUnit 9.6 / Laravel Testing Suite

---

## 1. Test Strategy & Scope

The security regression test suite automates threat verification across both positive (authorized operations succeed) and negative (unauthorized operations fail safely with 403, 404, 429, or validation errors) paths.

### Test Isolation
All tests execute using Laravel's `DatabaseTransactions` trait. Every test run operates on an isolated transaction that rolls back immediately upon completion, leaving the persistent database untouched.

---

## 2. Test Cases Specification

| Test ID | Test Method | Target Endpoint / Vector | Attack / Scenario | Expected Outcome |
|---|---|---|---|---|
| **TC-SEC-01** | `test_cross_tenant_idor_in_user_controller_is_blocked` | `GET/PUT /users/{id}` | Admin A attempts to view or update User from School B | HTTP 403 Forbidden |
| **TC-SEC-02** | `test_cross_tenant_student_reset_pass_is_blocked` | `GET /students/reset_pass/{id}` | Admin A attempts to reset password of Student from School B | HTTP 403 Forbidden |
| **TC-SEC-03** | `test_receipt_voucher_idor_is_blocked_for_unauthorized_users` | `GET /receipts/voucher/{id}` | Student B attempts to view Student A's receipt voucher | HTTP 403 Forbidden; Owner & Guardian receive HTTP 200 |
| **TC-SEC-04** | `test_search_students_does_not_leak_other_schools_students` | `GET /accountant/search-students` | Accountant queries general name "Student" | Only students belonging to accountant's school returned |
| **TC-SEC-05** | `test_offline_payment_submission_validates_ownership` | `POST /payments/submit_offline` | Parent A attempts to submit payment proof for Student B | HTTP 403 Forbidden |
| **TC-SEC-06** | `test_student_assignment_submission_sanitizes_filename` | `POST /student/assignments/{id}/submit` | Student uploads filename with path traversal `../../../malicious.pdf` | Sanitized to safe random hash; no directory traversal |
| **TC-SEC-07** | `test_principal_approvals_desk_is_restricted_from_regular_teachers` | `GET /principal/approvals` | Teacher attempts to access Principal Approvals desk | Redirected to `/login`; Principal receives HTTP 200 |
| **TC-SEC-08** | `test_school_subscription_is_restricted_from_students_and_teachers` | `GET /school/subscription` | Student attempts to access school subscription dashboard | Redirected to `/login`; School Owner receives HTTP 200 |
| **TC-SEC-09** | `test_mock_gateway_is_rejected_in_production` | `GatewayPaymentService::verifySignature` | Mock signature submitted with `app.env = production` | Returns `false` (Strict rejection) |
| **TC-SEC-10** | `test_pin_verification_endpoint_is_rate_limited` | `POST /pins/verify/{id}` | Inspect middleware attached to PIN verification route | Verified `throttle:10,1` attached |
| **TC-SEC-11** | `test_login_brute_force_is_throttled_after_max_attempts` | `POST /login` | 5 failed logins followed by 6th attempt | Locks out user; returns lockout throttle message in session |
| **TC-SEC-12** | `test_api_routes_enforce_rate_limiting` | `Route::getRoutes('api/*')` | Inspect middleware on all REST API v1 endpoints | All API routes enforce `api` group or `throttle` |
| **TC-SEC-13** | `test_file_uploads_reject_executable_extensions` | `POST /student/assignments/{id}/submit` & `fees.submit_offline` | Upload of `exploit.php` or `backdoor.sh` | Validation error: `assertSessionHasErrors('file')` and `'slip'` |
| **TC-SEC-14** | `test_enterprise_security_headers_are_present` | `GET /login` | Inspect HTTP response headers | Headers present: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, etc. |
| **TC-SEC-15** | `test_cross_tenant_not_graduated_tampering_is_blocked` | `PUT /students/not_graduated/{id}` | Admin A submits student ID from School B | HTTP 403 Forbidden |
| **TC-SEC-16** | `test_cross_tenant_section_update_is_blocked` | `PUT /sections/{id}` | Admin A submits section ID from School B | HTTP 404 Not Found (Scoped out by `SchoolScope`) |

---

## 3. Execution Commands & Verification

### Running the Security Test Suite
```bash
./vendor/bin/phpunit tests/Feature/CloudflareSecurityAuditVerificationTest.php
```
**Expected Result**:
```text
OK (16 tests, 75 assertions)
```

### Running the Full Application Test Suite
```bash
php artisan test
```
**Expected Result**:
```text
Tests:  196 passed
Time:   ~5.0s
```
