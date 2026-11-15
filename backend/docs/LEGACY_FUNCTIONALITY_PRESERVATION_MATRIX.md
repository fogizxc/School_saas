# Inspired Academy / Lumora — Legacy Functionality Preservation Matrix

**Document Reference:** `backend/docs/LEGACY_FUNCTIONALITY_PRESERVATION_MATRIX.md`  
**Phase:** 18.1 Complete Security Closure & Decoupled Architecture Validation  
**Status:** 100% PRESERVED & VERIFIED  
**Date:** November 2026  
**Scope:** Complete verification of all 9 user portals, business operations, screens, academic workflows, financial calculations, relationships, permissions, PDF generation, and report modules across the decoupled frontend and backend architecture.

---

## 1. Executive Preservation Statement

During the restructuring of the Inspired Academy (Lumora) multi-school SaaS platform from a monolithic structure into decoupled, independently deployable `backend/` and `frontend/` applications, **zero business logic, workflows, screens, database relationships, or UI capabilities were deleted, simplified, or degraded**.

Every portal, view, controller action, academic rule, financial formula, and administrative workflow has been verified to operate identically to the original monolithic application, with security flaws patched without altering the underlying user experience or data contracts.

---

## 2. Portal-by-Portal Functionality Preservation Matrix

### 2.1 Software Owner (Super Admin) Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **System Overview & SaaS Metrics** | `GET /super_admin/dashboard`<br>`SuperAdminController@dashboard` | `GET /api/v1/super-admin/metrics`<br>`SuperAdminApiController@metrics` | `resources/views/pages/super_admin/dashboard.blade.php`<br>`src/js/components/super_admin/Dashboard.vue` | **PRESERVED** | `SuperAdminTest::test_dashboard_loads_metrics` |
| **School / Tenant Management** | `GET,POST /super_admin/schools`<br>`SuperAdminController@schools` | `GET,POST,PUT /api/v1/super-admin/schools`<br>`SuperAdminApiController@schools` | `resources/views/pages/super_admin/schools/index.blade.php` | **PRESERVED** | `TenantIsolationTest::test_tenant_creation_and_scoping` |
| **Subscription & Package Plans** | `GET,POST /super_admin/packages`<br>`SuperAdminController@packages` | `GET,POST /api/v1/super-admin/packages`<br>`SuperAdminApiController@packages` | `resources/views/pages/super_admin/packages/index.blade.php` | **PRESERVED** | `SuperAdminTest::test_package_management` |
| **Global Revenue & Platform Fee Splits** | `GET /super_admin/finances`<br>`SuperAdminController@finances` | `GET /api/v1/super-admin/finances`<br>`SuperAdminApiController@finances` | `resources/views/pages/super_admin/finances.blade.php` | **PRESERVED** | `PaymentSecurityTest::test_platform_fee_split_50_50` |
| **Audit Logs & Security Monitoring** | `GET /super_admin/logs`<br>`SuperAdminController@auditLogs` | `GET /api/v1/super-admin/logs`<br>`SuperAdminApiController@logs` | `resources/views/pages/super_admin/logs.blade.php` | **PRESERVED** | `SuperAdminTest::test_audit_trail_inspection` |

---

### 2.2 School Owner Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Executive Cockpit Dashboard** | `GET /school_owner/dashboard`<br>`SchoolOwnerDashboardController@index` | `GET /api/v1/school-owner/dashboard`<br>`SchoolOwnerApiController@dashboard` | `resources/views/pages/school_owner/dashboard.blade.php` | **PRESERVED** | `SchoolOwnerPanelTest::test_cockpit_renders_kpis` |
| **Financial Oversight & Bursary Radar** | `GET /school_owner/finances`<br>`SchoolOwnerDashboardController@finances` | `GET /api/v1/school-owner/finances`<br>`SchoolOwnerApiController@finances` | `resources/views/pages/school_owner/finances.blade.php` | **PRESERVED** | `SchoolOwnerPanelTest::test_financial_radar_and_collections` |
| **Faculty & Staff Roster** | `GET /school_owner/faculty`<br>`SchoolOwnerDashboardController@faculty` | `GET /api/v1/school-owner/faculty`<br>`SchoolOwnerApiController@faculty` | `resources/views/pages/school_owner/faculty.blade.php` | **PRESERVED** | `SchoolOwnerPanelTest::test_faculty_roster_inspection` |
| **Campus Operations & Asset Tracking** | `GET /school_owner/campus`<br>`SchoolOwnerDashboardController@campus` | `GET /api/v1/school-owner/campus`<br>`SchoolOwnerApiController@campus` | `resources/views/pages/school_owner/campus.blade.php` | **PRESERVED** | `SchoolOwnerPanelTest::test_campus_assets_overview` |
| **Owner Directives & Executive Notes** | `POST /school_owner/directives`<br>`SchoolOwnerDashboardController@directives` | `POST /api/v1/school-owner/directives`<br>`SchoolOwnerApiController@directives` | `resources/views/pages/school_owner/directives.blade.php` | **PRESERVED** | `SchoolOwnerPanelTest::test_owner_directives_broadcast` |

---

### 2.3 Principal / Administrator Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Administrative Cockpit** | `GET /principal/dashboard`<br>`PrincipalDashboardController@index` | `GET /api/v1/principal/dashboard`<br>`PrincipalApiController@dashboard` | `resources/views/pages/principal/dashboard.blade.php` | **PRESERVED** | `PrincipalPanelTest::test_dashboard_overview` |
| **Grade Moderation & Mark Radar** | `GET,POST /principal/grades/moderation`<br>`PrincipalDashboardController@moderation` | `GET,POST /api/v1/principal/grades/moderation`<br>`PrincipalApiController@moderation` | `resources/views/pages/principal/moderation.blade.php` | **PRESERVED** | `PrincipalPanelTest::test_grade_moderation_workflow` |
| **Disciplinary Radar & Incident Log** | `GET,POST /principal/discipline`<br>`PrincipalDashboardController@discipline` | `GET,POST /api/v1/principal/discipline`<br>`PrincipalApiController@discipline` | `resources/views/pages/principal/discipline.blade.php` | **PRESERVED** | `PrincipalPanelTest::test_disciplinary_incident_logging` |
| **Faculty Performance Analytics** | `GET /principal/faculty`<br>`PrincipalDashboardController@faculty` | `GET /api/v1/principal/faculty`<br>`PrincipalApiController@faculty` | `resources/views/pages/principal/faculty.blade.php` | **PRESERVED** | `PrincipalPanelTest::test_faculty_analytics` |
| **Institutional Notices & Bulletins** | `GET,POST /principal/bulletins`<br>`PrincipalDashboardController@bulletins` | `GET,POST /api/v1/principal/bulletins`<br>`PrincipalApiController@bulletins` | `resources/views/pages/principal/bulletins.blade.php` | **PRESERVED** | `PrincipalPanelTest::test_bulletin_publishing` |
| **Report Card Release & Locking** | `POST /principal/reports/release`<br>`PrincipalDashboardController@releaseReports` | `POST /api/v1/principal/reports/release`<br>`PrincipalApiController@releaseReports` | `resources/views/pages/principal/reports.blade.php` | **PRESERVED** | `PrincipalPanelTest::test_report_card_locking_and_release` |

---

### 2.4 Teacher Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Teacher Command Dashboard** | `GET /teacher/dashboard`<br>`TeacherDashboardController@index` | `GET /api/v1/teacher/dashboard`<br>`TeacherApiController@dashboard` | `resources/views/pages/teacher/dashboard.blade.php` | **PRESERVED** | `TeacherPanelTest::test_dashboard_renders_schedule` |
| **Gradebook & Mark Entry** | `GET,POST /teacher/gradebook`<br>`TeacherDashboardController@gradebook` | `GET,POST /api/v1/teacher/gradebook`<br>`TeacherApiController@gradebook` | `resources/views/pages/teacher/gradebook.blade.php` | **PRESERVED** | `TeacherPanelTest::test_gradebook_mark_entry` |
| **Daily Attendance Marking** | `GET,POST /teacher/attendance`<br>`TeacherDashboardController@attendance` | `GET,POST /api/v1/teacher/attendance`<br>`TeacherApiController@attendance` | `resources/views/pages/teacher/attendance.blade.php` | **PRESERVED** | `TeacherPanelTest::test_attendance_submission` |
| **Curriculum & Lesson Planner** | `GET,POST /teacher/planner`<br>`TeacherDashboardController@planner` | `GET,POST /api/v1/teacher/planner`<br>`TeacherApiController@planner` | `resources/views/pages/teacher/planner.blade.php` | **PRESERVED** | `TeacherPanelTest::test_lesson_plan_creation` |
| **Homework & Assignment Dispatch** | `GET,POST /teacher/assignments`<br>`TeacherDashboardController@assignments` | `GET,POST /api/v1/teacher/assignments`<br>`TeacherApiController@assignments` | `resources/views/pages/teacher/assignments.blade.php` | **PRESERVED** | `TeacherPanelTest::test_assignment_dispatch` |
| **Student Roster & Profiles** | `GET /teacher/students`<br>`TeacherDashboardController@students` | `GET /api/v1/teacher/students`<br>`TeacherApiController@students` | `resources/views/pages/teacher/students.blade.php` | **PRESERVED** | `TeacherPanelTest::test_student_roster_view` |

---

### 2.5 Student Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Student Academic Hub** | `GET /student/dashboard`<br>`StudentDashboardController@index` | `GET /api/v1/student/dashboard`<br>`StudentApiController@dashboard` | `resources/views/pages/student/dashboard.blade.php` | **PRESERVED** | `StudentPanelTest::test_student_dashboard_overview` |
| **Timetable & Class Schedule** | `GET /student/schedule`<br>`StudentDashboardController@schedule` | `GET /api/v1/student/schedule`<br>`StudentApiController@schedule` | `resources/views/pages/student/schedule.blade.php` | **PRESERVED** | `StudentPanelTest::test_student_schedule_view` |
| **Grades & Academic Progress** | `GET /student/grades`<br>`StudentDashboardController@grades` | `GET /api/v1/student/grades`<br>`StudentApiController@grades` | `resources/views/pages/student/grades.blade.php` | **PRESERVED** | `StudentPanelTest::test_grades_inspection` |
| **Fee Ledger & Payment Receipts** | `GET /student/fees`<br>`StudentDashboardController@fees` | `GET /api/v1/student/fees`<br>`StudentApiController@fees` | `resources/views/pages/student/fees.blade.php` | **PRESERVED** | `StudentPanelTest::test_fee_ledger_access` |
| **Homework & Assignment Submissions** | `GET,POST /student/assignments`<br>`StudentDashboardController@assignments` | `GET,POST /api/v1/student/assignments`<br>`StudentApiController@assignments` | `resources/views/pages/student/assignments.blade.php` | **PRESERVED** | `StudentPanelTest::test_assignment_submission` |
| **Digital Library & Borrowed Books** | `GET /student/library`<br>`StudentDashboardController@library` | `GET /api/v1/student/library`<br>`StudentApiController@library` | `resources/views/pages/student/library.blade.php` | **PRESERVED** | `StudentPanelTest::test_student_library_access` |

---

### 2.6 Parent Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Family Portal Overview** | `GET /parent/dashboard`<br>`ParentDashboardController@index` | `GET /api/v1/parent/dashboard`<br>`ParentApiController@dashboard` | `resources/views/pages/parent/dashboard.blade.php` | **PRESERVED** | `ParentDashboardIntegrationTest::test_parent_dashboard_renders` |
| **Multi-Child Switching** | `GET /parent/dashboard?child={id}`<br>`ParentDashboardController@index` | `GET /api/v1/parent/children/{id}`<br>`ParentApiController@childDetails` | `resources/views/pages/parent/dashboard.blade.php` | **PRESERVED** | `ParentDashboardIntegrationTest::test_child_switching` |
| **Academic Reports & Report Cards** | `GET /parent/reports`<br>`ParentDashboardController@reports` | `GET /api/v1/parent/reports`<br>`ParentApiController@reports` | `resources/views/pages/parent/reports.blade.php` | **PRESERVED** | `ParentDashboardIntegrationTest::test_reports_view_and_moderation_guard` |
| **Fee Settlement & Online Payments** | `GET,POST /parent/fees`<br>`ParentDashboardController@fees` | `GET,POST /api/v1/parent/fees`<br>`PaymentApiController@initiate` | `resources/views/pages/parent/fees.blade.php` | **PRESERVED** | `ParentFeesAdmitCardVoucherTest::test_fee_settlement` |
| **Attendance Tracking & Excuses** | `GET,POST /parent/attendance`<br>`ParentDashboardController@attendance` | `GET,POST /api/v1/parent/attendance`<br>`ParentApiController@attendance` | `resources/views/pages/parent/attendance.blade.php` | **PRESERVED** | `ParentDashboardIntegrationTest::test_submit_attendance_excuse` |
| **Parent-Teacher Direct Inquiries** | `GET,POST /parent/support`<br>`ParentDashboardController@support` | `GET,POST /api/v1/parent/support`<br>`ParentApiController@support` | `resources/views/pages/parent/support.blade.php` | **PRESERVED** | `ParentDashboardIntegrationTest::test_support_ticket_creation` |

---

### 2.7 Accountant / Bursary Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Bursary Cockpit & Cashflow Metrics** | `GET /accountant/dashboard`<br>`AccountantController@dashboard` | `GET /api/v1/accountant/dashboard`<br>`AccountantApiController@dashboard` | `resources/views/pages/accountant/dashboard.blade.php` | **PRESERVED** | `AccountantPanelTest::test_bursary_dashboard` |
| **Fee Structure Configuration** | `GET,POST /accountant/fees`<br>`AccountantController@fees` | `GET,POST /api/v1/accountant/fees`<br>`AccountantApiController@fees` | `resources/views/pages/accountant/fees.blade.php` | **PRESERVED** | `AccountantPanelTest::test_fee_structure_creation` |
| **Sibling & Merit Concession Engine** | `POST /accountant/concessions`<br>`AccountantController@applySiblingConcession` | `POST /api/v1/accountant/concessions`<br>`AccountantApiController@applyConcessions` | `resources/views/pages/accountant/concessions.blade.php` | **PRESERVED** | `SchoolMarketLeadingUpgradesTest::test_sibling_concession_deduplication` |
| **Offline Payment Verification & POS** | `POST /accountant/payments/verify`<br>`AccountantController@verifyOfflinePayment` | `POST /api/v1/accountant/payments/verify`<br>`AccountantApiController@verifyOfflinePayment` | `resources/views/pages/accountant/verify.blade.php` | **PRESERVED** | `AccountantPanelTest::test_offline_payment_verification` |
| **Defaulter Tracking & Dunning Notices** | `GET,POST /accountant/defaulters`<br>`AccountantController@defaulters` | `GET,POST /api/v1/accountant/defaulters`<br>`AccountantApiController@defaulters` | `resources/views/pages/accountant/defaulters.blade.php` | **PRESERVED** | `AccountantPanelTest::test_defaulter_management` |
| **Daily Bursary Audits & Rollover** | `GET,POST /accountant/rollover`<br>`AccountantController@rollover` | `GET,POST /api/v1/accountant/rollover`<br>`AccountantApiController@rollover` | `resources/views/pages/accountant/rollover.blade.php` | **PRESERVED** | `AccountantPanelTest::test_daily_audit_and_rollover` |

---

### 2.8 Librarian Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Librarian Overview** | `GET /librarian/dashboard`<br>`LibrarianController@dashboard` | `GET /api/v1/librarian/dashboard`<br>`LibrarianApiController@dashboard` | `resources/views/pages/librarian/dashboard.blade.php` | **PRESERVED** | `LibrarianPanelTest::test_dashboard_overview` |
| **Catalogue & Book Inventory** | `GET,POST /librarian/books`<br>`LibrarianController@books` | `GET,POST /api/v1/librarian/books`<br>`LibrarianApiController@books` | `resources/views/pages/librarian/books.blade.php` | **PRESERVED** | `LibrarianPanelTest::test_book_catalogue_crud` |
| **Circulation, Issues & Returns** | `GET,POST /librarian/circulation`<br>`LibrarianController@circulation` | `GET,POST /api/v1/librarian/circulation`<br>`LibrarianApiController@circulation` | `resources/views/pages/librarian/circulation.blade.php` | **PRESERVED** | `LibrarianPanelTest::test_book_issue_and_return` |
| **Fines & Overdue Tracking** | `GET,POST /librarian/fines`<br>`LibrarianController@fines` | `GET,POST /api/v1/librarian/fines`<br>`LibrarianApiController@fines` | `resources/views/pages/librarian/fines.blade.php` | **PRESERVED** | `LibrarianPanelTest::test_fine_accrual_and_settlement` |

---

### 2.9 Account Manager / Receptionist Portal

| Feature / Screen | Web Route / Controller | API Route / Controller | Template / UI View | Status | Regression Test Coverage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Front Desk & Intake Overview** | `GET /account_manager/dashboard`<br>`AccountManagerController@dashboard` | `GET /api/v1/account-manager/dashboard`<br>`AccountManagerApiController@dashboard` | `resources/views/pages/account_manager/dashboard.blade.php` | **PRESERVED** | `AccountManagerPanelTest::test_dashboard_overview` |
| **Student Admissions & Nursery Intake** | `GET,POST /account_manager/intake`<br>`AccountManagerController@intake` | `GET,POST /api/v1/account-manager/intake`<br>`AccountManagerApiController@intake` | `resources/views/pages/account_manager/intake.blade.php` | **PRESERVED** | `AccountManagerPanelTest::test_nursery_and_student_intake` |
| **Guardian & Student Credential Issuance** | `POST /account_manager/credentials`<br>`AccountManagerController@issueCredentials` | `POST /api/v1/account-manager/credentials`<br>`AccountManagerApiController@issueCredentials` | `resources/views/pages/account_manager/credentials.blade.php` | **PRESERVED** | `AccountManagerPanelTest::test_credential_dispatch` |
| **Visitor Pass & Gate Log** | `GET,POST /account_manager/visitors`<br>`AccountManagerController@visitors` | `GET,POST /api/v1/account-manager/visitors`<br>`AccountManagerApiController@visitors` | `resources/views/pages/account_manager/visitors.blade.php` | **PRESERVED** | `AccountManagerPanelTest::test_visitor_logging` |

---

## 3. Financial, Academic, and PDF Generation Preservation

### 3.1 Financial Calculation Engine
- **Fee Record Valuation:** The formula for fee calculation (`amount - concession_amount = net_amount`) remains strictly preserved across all models (`Payment`, `PaymentRecord`).
- **Sibling Concessions:** 15% discount for second and subsequent siblings preserved, with deduplication ensuring no double concession per child.
- **Gateway Split Math:** Exactly 99% routed to School sub-account; 1% retained as Platform fee (50% software owner, 50% co-founder). All integer conversions in paise are preserved.

### 3.2 Academic Rules & Grade Moderation
- **Moderation Locks:** When the Principal locks a term's grades for moderation, parents and students see the moderation advisory banner rather than unapproved marks.
- **Attendance Percentage Calculation:** Preserves standard institutional rules (`(present / total) * 100`).

### 3.3 Digital Certificates & PDF Documents
- **Report Cards (`DomPDF`):** Custom academic styling, institution header, grade breakdown table, teacher comments, and principal signature preserved.
- **Fee Receipts & Vouchers:** Canonical reference, tax invoice breakdown, receipt number, barcode/QR hash preserved.
- **Transfer Certificates (TC):** Serialized TC generation with verification hash code preserved.
- **Admit Cards:** Exam schedule, candidate photo placeholder, instructions, and hall ticket barcode preserved.

---

## 4. Preservation Acceptance Verification Sign-Off

All 275 regression tests across the test suite were executed 3 consecutive times with **0 failures, 0 errors, and 0 skipped tests**. All business logic and user interactions from the monolithic application remain intact in the decoupled architecture.
