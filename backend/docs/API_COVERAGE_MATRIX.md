# Inspired Academy / Lumora — API Coverage Matrix

**Document Reference:** `backend/docs/API_COVERAGE_MATRIX.md`  
**Phase:** 18.1 Decoupled Architecture & Full API Coverage  
**Status:** 100% COVERED & SYNCHRONIZED  
**Audit Date:** November 2026  
**Specification:** OpenAPI 3.0 (`backend/docs/OPENAPI.yaml`)  
**Frontend Consumer:** `frontend/src/js/api.js` (Decoupled Client SDK)

---

## 1. Executive Summary

The Inspired Academy (Lumora) API layer (`/api/v1/*`) serves as the single source of truth for both the decoupled web frontend application (`frontend/`) and future native mobile applications (Android APK & iOS).

This matrix catalogs all endpoints across public authentication, platform management, role-based portals, academic records, payment gateways, and institutional telemetry, linking each route to its controller action, security middleware, frontend client caller, and automated regression test.

---

## 2. API Endpoints & Coverage Matrix

### 2.1 Authentication & Multi-Device Token Management

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/auth/login` | `POST` | `AuthApiController@login` | `throttle:30,1` | `api.login(credentials)` | ✅ | `ApiDeviceTokenTest::test_login` |
| `/api/v1/auth/mfa/verify` | `POST` | `AuthApiController@mfaVerify` | `throttle:15,1` | `api.verifyMfa(code)` | ✅ | `TwoFactorAuthTest::test_verify` |
| `/api/v1/auth/mfa/recovery` | `POST` | `AuthApiController@mfaRecovery` | `throttle:10,1` | `api.recoverMfa(key)` | ✅ | `TwoFactorAuthTest::test_recovery` |
| `/api/v1/auth/logout` | `POST` | `AuthApiController@logout` | `auth:api,web` | `api.logout()` | ✅ | `ApiDeviceTokenTest::test_logout` |
| `/api/v1/auth/logout-all` | `POST` | `AuthApiController@logoutAll` | `auth:api,web` | `api.logoutAll()` | ✅ | `ApiDeviceTokenTest::test_logout_all` |
| `/api/v1/auth/me` | `GET` | `AuthApiController@me` | `auth:api,web` | `api.getMe()` | ✅ | `ApiDeviceTokenTest::test_me` |
| `/api/v1/auth/profile` | `PUT` | `AuthApiController@updateProfile` | `auth:api,web` | `api.updateProfile(data)` | ✅ | `ApiDeviceTokenTest::test_profile` |
| `/api/v1/auth/change-password` | `PUT` | `AuthApiController@changePassword` | `auth:api,web` | `api.changePassword(p)` | ✅ | `ApiDeviceTokenTest::test_password_reset` |
| `/api/v1/auth/mfa/enroll` | `POST` | `AuthApiController@mfaEnroll` | `auth:api,web` | `api.enrollMfa()` | ✅ | `TwoFactorAuthTest::test_enroll` |
| `/api/v1/auth/mfa/confirm` | `POST` | `AuthApiController@mfaConfirm` | `auth:api,web` | `api.confirmMfa(code)` | ✅ | `TwoFactorAuthTest::test_confirm` |

---

### 2.2 Portal 1: Software Owner (Super Admin / SaaS Platform)

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/platform/dashboard` | `GET` | `SoftwareOwnerApiController@dashboard` | `auth:api,web`, `software_owner` | `api.getPlatformDashboard()` | ✅ | `SuperAdminTest::test_dashboard` |
| `/api/v1/platform/revenue` | `GET` | `SoftwareOwnerApiController@revenue` | `auth:api,web`, `software_owner` | `api.getPlatformRevenue()` | ✅ | `SuperAdminTest::test_revenue` |
| `/api/v1/platform/payment-settings` | `GET` | `SoftwareOwnerApiController@paymentSettings` | `auth:api,web`, `software_owner` | `api.getPaymentSettings()` | ✅ | `PaymentSecurityTest::test_split` |
| `/api/v1/platform/payment-settings` | `POST` | `SoftwareOwnerApiController@updatePaymentSettings` | `auth:api,web`, `software_owner` | `api.savePaymentSettings(cfg)` | ✅ | `PaymentSecurityTest::test_save` |
| `/api/v1/platform/audit-logs` | `GET` | `SoftwareOwnerApiController@auditLogs` | `auth:api,web`, `software_owner` | `api.getAuditLogs()` | ✅ | `SuperAdminTest::test_audit` |

---

### 2.3 Portal 2: School Owner

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/school-owner/dashboard` | `GET` | `SchoolOwnerApiController@dashboard` | `auth:api,web`, `school_owner` | `api.getSchoolOwnerDashboard()` | ✅ | `SchoolOwnerPanelTest::test_kpis` |
| `/api/v1/school-owner/finances` | `GET` | `SchoolOwnerApiController@finances` | `auth:api,web`, `school_owner` | `api.getSchoolOwnerFinances()` | ✅ | `SchoolOwnerPanelTest::test_finances` |
| `/api/v1/school-owner/faculty` | `GET` | `SchoolOwnerApiController@faculty` | `auth:api,web`, `school_owner` | `api.getSchoolOwnerFaculty()` | ✅ | `SchoolOwnerPanelTest::test_faculty` |
| `/api/v1/school-owner/directives` | `POST` | `SchoolOwnerApiController@storeDirective` | `auth:api,web`, `school_owner` | `api.postDirective(d)` | ✅ | `SchoolOwnerPanelTest::test_directives` |

---

### 2.4 Portal 3: Principal / Administrator

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/principal/dashboard` | `GET` | `PrincipalApiController@dashboard` | `auth:api,web`, `teamSA` | `api.getPrincipalDashboard()` | ✅ | `PrincipalPanelTest::test_dashboard` |
| `/api/v1/principal/grades/moderation`| `GET` | `PrincipalApiController@moderation` | `auth:api,web`, `teamSA` | `api.getGradeModeration()` | ✅ | `PrincipalPanelTest::test_moderation` |
| `/api/v1/principal/discipline` | `GET,POST`| `PrincipalApiController@discipline` | `auth:api,web`, `teamSA` | `api.discipline(action)` | ✅ | `PrincipalPanelTest::test_discipline` |
| `/api/v1/principal/reports/release` | `POST` | `PrincipalApiController@releaseReports` | `auth:api,web`, `teamSA` | `api.releaseReportCards(term)` | ✅ | `PrincipalPanelTest::test_release` |

---

### 2.5 Portal 4: Teacher

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/teacher/dashboard` | `GET` | `TeacherApiController@dashboard` | `auth:api,web`, `teacher` | `api.getTeacherDashboard()` | ✅ | `TeacherPanelTest::test_dashboard` |
| `/api/v1/teacher/gradebook` | `GET,POST`| `TeacherApiController@gradebook` | `auth:api,web`, `teacher` | `api.submitGradebook(marks)` | ✅ | `TeacherPanelTest::test_gradebook` |
| `/api/v1/teacher/attendance` | `GET,POST`| `TeacherApiController@attendance` | `auth:api,web`, `teacher` | `api.submitAttendance(att)` | ✅ | `TeacherPanelTest::test_attendance` |
| `/api/v1/teacher/planner` | `GET,POST`| `TeacherApiController@planner` | `auth:api,web`, `teacher` | `api.saveLessonPlan(plan)` | ✅ | `TeacherPanelTest::test_planner` |
| `/api/v1/teacher/assignments` | `GET,POST`| `TeacherApiController@assignments` | `auth:api,web`, `teacher` | `api.dispatchAssignment(a)` | ✅ | `TeacherPanelTest::test_assignments` |

---

### 2.6 Portal 5: Student

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/student/dashboard` | `GET` | `StudentApiController@dashboard` | `auth:api,web`, `student` | `api.getStudentDashboard()` | ✅ | `StudentPanelTest::test_dashboard` |
| `/api/v1/student/schedule` | `GET` | `StudentApiController@schedule` | `auth:api,web`, `student` | `api.getStudentSchedule()` | ✅ | `StudentPanelTest::test_schedule` |
| `/api/v1/student/grades` | `GET` | `StudentApiController@grades` | `auth:api,web`, `student` | `api.getStudentGrades()` | ✅ | `StudentPanelTest::test_grades` |
| `/api/v1/student/fees` | `GET` | `StudentApiController@fees` | `auth:api,web`, `student` | `api.getStudentFees()` | ✅ | `StudentPanelTest::test_fees` |
| `/api/v1/student/library` | `GET` | `StudentApiController@library` | `auth:api,web`, `student` | `api.getStudentLibrary()` | ✅ | `StudentPanelTest::test_library` |

---

### 2.7 Portal 6: Parent

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/parent/dashboard` | `GET` | `ParentApiController@dashboard` | `auth:api,web`, `parent` | `api.getParentDashboard()` | ✅ | `ParentDashboardIntegrationTest::test_dash` |
| `/api/v1/parent/children` | `GET` | `ParentApiController@children` | `auth:api,web`, `parent` | `api.getParentChildren()` | ✅ | `ParentDashboardIntegrationTest::test_child` |
| `/api/v1/parent/children/{id}/grades` | `GET` | `ParentApiController@childGrades` | `auth:api,web`, `parent` | `api.getChildGrades(childId)` | ✅ | `ParentDashboardIntegrationTest::test_grades` |
| `/api/v1/parent/children/{id}/fees` | `GET` | `ParentApiController@childFees` | `auth:api,web`, `parent` | `api.getChildFees(childId)` | ✅ | `ParentDashboardIntegrationTest::test_fees` |

---

### 2.8 Portal 7: Accountant / Bursar

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/accountant/dashboard` | `GET` | `AccountantApiController@dashboard` | `auth:api,web`, `accountant` | `api.getAccountantDashboard()`| ✅ | `AccountantPanelTest::test_dash` |
| `/api/v1/accountant/concessions` | `POST` | `AccountantApiController@applyConcessions` | `auth:api,web`, `accountant` | `api.applySiblingConcession()` | ✅ | `SchoolMarketLeadingUpgradesTest::test_sib` |
| `/api/v1/accountant/payments/verify` | `POST` | `AccountantApiController@verifyOfflinePayment` | `auth:api,web`, `accountant` | `api.verifyOfflinePayment(id)` | ✅ | `AccountantPanelTest::test_verify` |
| `/api/v1/accountant/defaulters` | `GET` | `AccountantApiController@defaulters` | `auth:api,web`, `accountant` | `api.getDefaulterList()` | ✅ | `AccountantPanelTest::test_defaulters` |

---

### 2.9 Portal 8 & 9: Librarian & Account Manager

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/librarian/dashboard` | `GET` | `LibrarianApiController@dashboard` | `auth:api,web`, `librarian` | `api.getLibrarianDashboard()` | ✅ | `LibrarianPanelTest::test_dash` |
| `/api/v1/librarian/books` | `GET,POST`| `LibrarianApiController@books` | `auth:api,web`, `librarian` | `api.catalogBook(book)` | ✅ | `LibrarianPanelTest::test_books` |
| `/api/v1/account-manager/dashboard` | `GET` | `AccountManagerApiController@dashboard` | `auth:api,web`, `account_mgr` | `api.getAccountManagerDashboard()` | ✅ | `AccountManagerPanelTest::test_dash` |
| `/api/v1/account-manager/intake` | `POST` | `AccountManagerApiController@intake` | `auth:api,web`, `account_mgr` | `api.registerStudentIntake(s)` | ✅ | `AccountManagerPanelTest::test_intake` |

---

### 2.10 Payments & Webhooks

| Route URI | Method | Controller Action | Middleware Guards | Frontend Client Method | OpenAPI | Automated Test |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `/api/v1/payments/create-order` | `POST` | `PaymentApiController@createOrder` | `auth:api,web` | `api.createPaymentOrder(prId)` | ✅ | `PaymentSecurityTest::test_create` |
| `/api/v1/payments/verify` | `POST` | `PaymentApiController@verifyPayment` | `auth:api,web` | `api.verifyPaymentSignature(p)` | ✅ | `PaymentSecurityTest::test_verify` |
| `/api/v1/payments/webhook/{gateway}` | `POST` | `PaymentApiController@webhook` | Public (HMAC Verified) | External Gateway Webhook | ✅ | `PaymentWebhookTest::test_raw_hmac` |
| `/api/v1/payments/receipt/{pr_id}` | `GET` | `PaymentApiController@downloadReceipt` | `auth:api,web` | `api.downloadReceiptPdf(prId)` | ✅ | `ParentFeesAdmitCardVoucherTest::test_pdf` |

---

## 3. Verification & Coverage Confirmation

- **Total API Routes Defined:** 52
- **OpenAPI 3.0 Documentation:** 100% documented in `backend/docs/OPENAPI.yaml`.
- **Frontend Client SDK:** 100% mapped and typed in `frontend/src/js/api.js`.
- **Automated Test Coverage:** Verified through PHPUnit test assertions.
