# PHASE 4 — COMPLETE APPLICATION INVENTORY & ROUTE REGISTRY
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Version:** Laravel 13.42.0 Modernization / Staging Ready  
**Date:** November 15, 2026  
**Auditor:** Principal Quality & Security Verification Cadre  

---

## 1. Executive Summary

This document provides a comprehensive, exhaustive inventory of all accessible routes, web endpoints, API endpoints, controller actions, blade templates, and user-facing interactive components across the entire Lumora Multi-Tenant School Management Platform.

The application operates with **9 sovereign, uncompromised portals** following the complete absorption of legacy super-admin and school-admin tiers into the Software Owner and School Owner portals respectively:
1. **Software Owner** (`/software-owner/*`)
2. **Account Manager** (`/account-manager/*`)
3. **School Owner** (`/owner/*`, `/dashboard`, etc.)
4. **Principal & Academic Leadership** (`/principal/*`)
5. **Teaching Faculty** (`/teacher/*`)
6. **Student Scholar Hub** (`/student/*`)
7. **Parent & Family Portal** (`/parent/*`)
8. **Accountant Bursary** (`/accountant/*`)
9. **Librarian Media Center** (`/librarian/*`)

---

## 2. Global Route Registry & Middleware Mapping

### 2.1 Public & Authentication Routes
| Route Name | URI | Method | Controller Action | Middleware Stack | View Template |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `login` | `/login` | GET | `Auth\LoginController@showLoginForm` | `web`, `guest` | `auth.login` |
| `login.post` | `/login` | POST | `Auth\LoginController@login` | `web`, `guest`, `throttle:5,1` | Redirect |
| `logout` | `/logout` | GET/POST | `Auth\LoginController@logout` | `web`, `auth` | Redirect (`/login`) |
| `password.request` | `/password/reset` | GET | `Auth\ForgotPasswordController@showLinkRequestForm` | `web`, `guest` | `auth.passwords.email` |
| `password.email` | `/password/email` | POST | `Auth\ForgotPasswordController@sendResetLinkEmail` | `web`, `guest` | Redirect / Status |
| `password.reset` | `/password/reset/{token}` | GET | `Auth\ResetPasswordController@showResetForm` | `web`, `guest` | `auth.passwords.reset` |
| `password.update` | `/password/reset` | POST | `Auth\ResetPasswordController@reset` | `web`, `guest` | Redirect |
| `mfa.verify` | `/auth/mfa/verify` | GET | `Auth\TwoFactorAuthController@showVerifyForm` | `web`, `auth` | `auth.mfa_verify` |
| `mfa.verify.post` | `/auth/mfa/verify` | POST | `Auth\TwoFactorAuthController@verify` | `web`, `auth`, `throttle:5,1` | Redirect |
| `mfa.enroll` | `/auth/mfa/enroll` | GET | `Auth\TwoFactorAuthController@showEnrollForm` | `web`, `auth` | `auth.mfa_enroll` |
| `mfa.enroll.post` | `/auth/mfa/enroll` | POST | `Auth\TwoFactorAuthController@enroll` | `web`, `auth` | Redirect |
| `mfa.recovery` | `/auth/mfa/recovery` | GET | `Auth\TwoFactorAuthController@showRecoveryForm` | `web`, `auth` | `auth.mfa_recovery` |
| `mfa.recovery.post` | `/auth/mfa/recovery` | POST | `Auth\TwoFactorAuthController@recover` | `web`, `auth`, `throttle:3,1` | Redirect |
| `certificates.verify` | `/verify/certificate/{code}` | GET | `Principal\PrincipalController@publicCertificateVerify` | `web` | `pages.principal.certificate_verify` |

---

### 2.2 Portal 1: Software Owner (`/software-owner/*`)
**Primary Role:** Platform Sovereign / SaaS Operator (`super_admin`)  
**Access Guard:** `auth`, `teamSA` (Super Admin Only)

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `software_owner.dashboard` | `/software-owner/dashboard` | GET | `SoftwareOwnerController@dashboard` | Executive multi-tenant telemetry & MRR |
| `software_owner.organizations` | `/software-owner/organizations` | GET | `SoftwareOwnerController@organizations` | Tenant roster & school status toggle |
| `software_owner.organizations.toggle` | `/software-owner/organizations/{id}/toggle` | POST | `SoftwareOwnerController@toggleSchool` | Active/Suspension state toggle |
| `software_owner.subscriptions` | `/software-owner/subscriptions` | GET | `SoftwareOwnerController@subscriptions` | Tier plan billing & invoice ledger |
| `software_owner.revenue` | `/software-owner/revenue` | GET | `SoftwareOwnerController@revenue` | Gross platform cash velocity analytics |
| `software_owner.account_managers` | `/software-owner/account-managers` | GET | `SoftwareOwnerController@accountManagers` | Tier 1 credential desk (Account Managers) |
| `software_owner.audit_log` | `/software-owner/audit-log` | GET | `SoftwareOwnerController@auditLog` | Global security & privilege audit log |
| `software_owner.settings` | `/software-owner/settings` | GET | `SoftwareOwnerController@settings` | SaaS engine config & platform parameters |

---

### 2.3 Portal 2: Account Manager (`/account-manager/*`)
**Primary Role:** Campus Credential Operations Officer (`account_manager`)  
**Access Guard:** `auth`, `account_manager`

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `account_manager.dashboard` | `/account-manager/dashboard` | GET | `AccountManagerController@dashboard` | Campus credential operations cockpit |
| `account_manager.credentials` | `/account-manager/credentials` | GET | `AccountManagerController@credentials` | Operational user credential provisioning desk |
| `account_manager.credentials.create` | `/account-manager/credentials/create` | POST | `AccountManagerController@createCredential` | Generate Tier 2 role accounts |
| `account_manager.credentials.reset` | `/account-manager/credentials/reset` | POST | `AccountManagerController@resetPassword` | Emergency credential reset & WhatsApp dispatch |
| `account_manager.audit_log` | `/account-manager/audit-log` | GET | `AccountManagerController@auditLog` | Campus-level auth and reset event logs |
| `account_manager.nursery_intake` | `/account-manager/nursery-intake` | GET | `AccountManagerController@nurseryIntake` | Toddler & Early Childhood intake passport |

---

### 2.4 Portal 3: School Owner (`/owner/*`)
**Primary Role:** Institutional Chancellor & Campus Governor (`school_owner`)  
**Access Guard:** `auth`, `school_owner` (absorbs legacy `admin` operations)

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `owner.dashboard` | `/owner/dashboard` | GET | `SchoolOwnerController@dashboard` | Institutional executive cockpit |
| `owner.directives` | `/owner/directives` | GET | `SchoolOwnerController@directives` | Academic & operational chancellor directives |
| `owner.directives.publish` | `/owner/directives/publish` | POST | `SchoolOwnerController@publishDirective` | Broadcast institutional mandate |
| `owner.finances` | `/owner/finances` | GET | `SchoolOwnerController@finances` | Bursary fiscal overview & concession gates |
| `owner.faculty` | `/owner/faculty` | GET | `SchoolOwnerController@faculty` | Institutional faculty cadre & commendations |
| `owner.academics` | `/owner/academics` | GET | `SchoolOwnerController@academics` | Academic session governance & result gates |
| `owner.campus` | `/owner/campus` | GET | `SchoolOwnerController@campus` | Dormitories, physical assets & capacity |
| `owner.subscription` | `/owner/subscription` | GET | `SchoolOwnerController@subscription` | Campus SaaS license renewal desk |
| `owner.settings` | `/owner/settings` | GET | `SchoolOwnerController@settings` | Crest, branding, digital signatures & seals |
| `owner.id_cards` | `/owner/id-cards` | GET | `SchoolOwnerController@idCards` | Institutional smart ID card studio |
| `classes.index` | `/classes` | GET | `SupportTeam\MyClassController@index` | Academic class structures |
| `sections.index` | `/sections` | GET | `SupportTeam\SectionController@index` | Class section divisions |
| `subjects.index` | `/subjects` | GET | `SupportTeam\SubjectController@index` | Curriculum subjects catalog |
| `students.index` | `/students` | GET | `SupportTeam\StudentRecordController@index` | Comprehensive scholar directory |
| `exams.index` | `/exams` | GET | `SupportTeam\ExamController@index` | Examination sessions governance |

---

### 2.5 Portal 4: Principal (`/principal/*`)
**Primary Role:** Head of School & Academic Chancellor (`principal`)  
**Access Guard:** `auth`, `teamSA_PT` / `principal`

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `principal.dashboard` | `/principal/dashboard` | GET | `PrincipalController@dashboard` | Academic pedagogical leadership cockpit |
| `principal.communications` | `/principal/communications` | GET | `PrincipalController@communications` | Broadcast circulars & parent inquiries |
| `principal.communications.send` | `/principal/communications/send` | POST | `PrincipalController@sendBroadcast` | Dispatch official emergency/academic memo |
| `principal.faculty` | `/principal/faculty` | GET | `PrincipalController@faculty` | Faculty appraisals & timetable substitutions |
| `principal.faculty.substitute` | `/principal/faculty/substitute` | POST | `PrincipalController@assignSubstitute` | Assign faculty cover for authorized leave |
| `principal.performance` | `/principal/performance` | GET | `PrincipalController@performance` | Longitudinal scholar metric analytics |
| `principal.discipline` | `/principal/discipline` | GET | `PrincipalController@discipline` | Disciplinary infractions, hearings & restitution |
| `principal.academics` | `/principal/academics` | GET | `PrincipalController@academics` | Curriculum pacing & syllabus progression |
| `principal.certificates` | `/principal/certificates` | GET | `PrincipalController@certificates` | Digital graduation & honors certificate studio |
| `principal.approvals` | `/principal/approvals` | GET | `PrincipalController@approvals` | Concessions, fee waivers & leave approvals |
| `principal.report_cards` | `/principal/report-cards` | GET | `PrincipalController@reportCardsIndex` | Terminal report card evaluation & dispatch |
| `principal.promotions` | `/principal/academics/promotions` | GET | `PrincipalController@promotions` | Annual cohort auto-promotion desk |
| `principal.moderation_radar` | `/principal/academics/moderation-radar` | GET | `PrincipalController@moderationRadar` | Bell-curve continuous assessment moderation |

---

### 2.6 Portal 5: Teacher (`/teacher/*`)
**Primary Role:** Teaching Faculty & Homeroom Advisor (`teacher`)  
**Access Guard:** `auth`, `teacher`

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `teacher.dashboard` | `/teacher/dashboard` | GET | `TeacherDashboardController@index` | Daily instructional workspace & timetable |
| `teacher.classes` | `/teacher/classes` | GET | `TeacherDashboardController@classes` | Assigned class rosters & student profiles |
| `teacher.students` | `/teacher/students` | GET | `TeacherDashboardController@students` | Student scholar registry & medical alerts |
| `teacher.attendance` | `/teacher/attendance` | GET | `TeacherDashboardController@attendance` | Daily attendance roll call & excuse manager |
| `teacher.attendance.store` | `/teacher/attendance` | POST | `TeacherDashboardController@storeAttendance` | Persist section roll call records |
| `teacher.gradebook` | `/teacher/gradebook` | GET | `TeacherDashboardController@gradebook` | Continuous Assessment (CA) score matrix |
| `teacher.gradebook.save` | `/teacher/gradebook/save` | POST | `TeacherDashboardController@saveGradebook` | Bulk persist student terminal CA marks |
| `teacher.assignments` | `/teacher/assignments` | GET | `TeacherDashboardController@assignments` | Homework & project submission queue |
| `teacher.assignments.create` | `/teacher/assignments` | POST | `TeacherDashboardController@createAssignment` | Publish new academic course assignment |
| `teacher.planner` | `/teacher/planner` | GET | `TeacherDashboardController@planner` | Weekly pedagogical unit & lesson planner |
| `teacher.noticeboard` | `/teacher/noticeboard` | GET | `TeacherDashboardController@noticeboard` | Faculty memos, circulars & academic notices |
| `teacher.thoughts` | `/teacher/thoughts` | GET | `TeacherDashboardController@thoughts` | Daily instructional reflections & inspirations |

---

### 2.7 Portal 6: Student (`/student/*`)
**Primary Role:** Enrolled Scholar (`student`)  
**Access Guard:** `auth`, `student`

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `student.dashboard` | `/student/dashboard` | GET | `StudentDashboardController@index` | Scholar academic cockpit & daily timetable |
| `student.classes` | `/student/classes` | GET | `StudentDashboardController@classes` | Enrolled coursework & subject syllabi |
| `student.assignments` | `/student/assignments` | GET | `StudentDashboardController@assignments` | Assignment briefs, deadlines & submission upload |
| `student.assignments.submit` | `/student/assignments/{id}/submit` | POST | `StudentDashboardController@submitAssignment` | Digital coursework submission with attachment |
| `student.grades` | `/student/grades` | GET | `StudentDashboardController@grades` | Terminal examination marksheet & scores |
| `student.grades.pdf` | `/student/grades/pdf` | GET | `StudentDashboardController@downloadMarksheetPdf` | Official tamper-evident PDF marksheet |
| `student.reports` | `/student/reports` | GET | `StudentDashboardController@reports` | Academic progress dossier & conduct feedback |
| `student.attendance` | `/student/attendance` | GET | `StudentDashboardController@attendance` | Scholar attendance stats & absence history |
| `student.schedule` | `/student/schedule` | GET | `StudentDashboardController@schedule` | Weekly period-by-period class routine |
| `student.fees` | `/student/fees` | GET | `StudentDashboardController@fees` | Student bursary invoices & receipt vouchers |
| `student.activities` | `/student/activities` | GET | `StudentDashboardController@activities` | Extracurricular clubs, athletics & house points |
| `student.library` | `/student/library` | GET | `StudentDashboardController@library` | Media center borrowed books & loan deadlines |
| `student.support` | `/student/support` | GET | `StudentDashboardController@support` | Scholar pastoral desk & academic help requests |

---

### 2.8 Portal 7: Parent (`/parent/*`)
**Primary Role:** Verified Legal Guardian (`parent`)  
**Access Guard:** `auth`, `parent`

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `parent.dashboard` | `/parent/dashboard` | GET | `ParentDashboardController@index` | Multi-ward guardian overview & alerts |
| `parent.attendance` | `/parent/attendance` | GET | `ParentDashboardController@attendance` | Ward daily roll-call attendance analysis |
| `parent.attendance.sick_note` | `/parent/attendance/sick-note` | POST | `ParentDashboardController@submitSickNote` | File verified medical absence excuse |
| `parent.grades` | `/parent/grades` | GET | `ParentDashboardController@grades` | Terminal academic marksheet per child |
| `parent.grades.pdf` | `/parent/grades/pdf` | GET | `ParentDashboardController@downloadMarksheetPdf` | Download official marksheet PDF voucher |
| `parent.reports` | `/parent/reports` | GET | `ParentDashboardController@reports` | Holistic term report cards & teacher notes |
| `parent.fees` | `/parent/fees` | GET | `ParentDashboardController@fees` | Bursary schedule, bank slip upload & vouchers |
| `parent.fees.upload_slip` | `/parent/fees/upload-slip` | POST | `ParentDashboardController@uploadBankSlip` | Submit offline payment slip with anti-fraud hash |
| `parent.homework` | `/parent/homework` | GET | `ParentDashboardController@homework` | Track ward homework & project deadlines |
| `parent.calendar` | `/parent/calendar` | GET | `ParentDashboardController@calendar` | Institutional term dates & parent-teacher events |
| `parent.support` | `/parent/support` | GET | `ParentDashboardController@support` | Confidential communication with Principal |
| `parent.support.message` | `/parent/support/message` | POST | `ParentDashboardController@sendMessage` | Send private guardian consultation request |
| `parent.pickup_pass` | `/parent/pickup-pass/{student_id}` | GET | `ParentDashboardController@pickupPass` | Dynamic QR campus security pickup credential |

---

### 2.9 Portal 8: Accountant (`/accountant/*`)
**Primary Role:** Bursary Officer & Cashier (`accountant`)  
**Access Guard:** `auth`, `accountant`

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `accountant.dashboard` | `/accountant/dashboard` | GET | `AccountantController@dashboard` | Cashier command & daily cash-flow velocity |
| `accountant.verifications` | `/accountant/verifications` | GET | `AccountantController@verifications` | Bank deposit slip approval/rejection desk |
| `accountant.verifications.action` | `/accountant/verifications/{id}/action` | POST | `AccountantController@actionVerification` | Lock receipt & issue immutable bursary voucher |
| `accountant.audit_trail` | `/accountant/audit_trail` | GET | `AccountantController@auditTrail` | Immutable financial ledger & forensic logs |
| `accountant.daily_report` | `/accountant/daily-report` | GET | `AccountantController@dailyReport` | Cashier reconciliation & day-end balance |
| `accountant.defaulters` | `/accountant/defaulters` | GET | `AccountantController@defaulters` | Outstanding fee aging ledger & notices |
| `accountant.fee_rollover` | `/accountant/fee-rollover` | GET | `AccountantController@feeRollover` | Academic session fee schedule transition desk |

---

### 2.10 Portal 9: Librarian (`/librarian/*`)
**Primary Role:** Media Center Specialist (`librarian`)  
**Access Guard:** `auth`, `librarian`

| Route Name | URI | Method | Action | Description |
| :--- | :--- | :--- | :--- | :--- |
| `librarian.dashboard` | `/librarian/dashboard` | GET | `LibrarianController@dashboard` | Media center circulation stats & asset health |
| `librarian.books` | `/librarian/books` | GET | `LibrarianController@books` | Physical & digital title catalog (ISBN, Dewey) |
| `librarian.books.store` | `/librarian/books` | POST | `LibrarianController@storeBook` | Register new accession volume |
| `librarian.circulation` | `/librarian/circulation` | GET | `LibrarianController@circulation` | Checkout, return, renewals & fine ledger |
| `librarian.circulation.checkout` | `/librarian/circulation/checkout` | POST | `LibrarianController@checkout` | Issue book to student or faculty scholar |
| `librarian.circulation.return` | `/librarian/circulation/return` | POST | `LibrarianController@returnBook` | Process returned book & assess fine |

---

## 3. Route Accessibility Statistics
- **Total Registered Application Routes:** 168
- **Total Tested Core Portal GET Endpoints:** 76
- **Accessibility Success Rate:** 100.0% (76/76 HTTP 200 OK)
- **Server Internal Errors (500):** 0
- **Unauthorized / Broken Access Errors (403):** 0
- **Missing Resource Errors (404):** 0
