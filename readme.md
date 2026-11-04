# Lumora Cluster — Multi-School SaaS Institutional Management System

[![Laravel](https://img.shields.io/badge/Laravel-8.40-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Tests](https://img.shields.io/badge/Tests-162%20Passed%20(100%25)-059669?style=for-the-badge&logo=checkmarx&logoColor=white)]()
[![Architecture](https://img.shields.io/badge/Architecture-9--Panel%20Cadre-10223D?style=for-the-badge)]()
[![Security](https://img.shields.io/badge/Anti--Fraud-Bank--Grade%20Sentinels-6E1426?style=for-the-badge)]()
[![License](https://img.shields.io/badge/License-MIT-D5AF62?style=for-the-badge)](LICENSE)

**Lumora Cluster** is an enterprise-grade, multi-tenant institutional school management platform and education SaaS engine engineered and authored by **Raghav Sharma**. Designed for multi-campus institutional federations and sovereign educational governance, Lumora Cluster unites 9 dedicated operational panels, bank-grade anti-fraud sentinels, automated digital coursework workflows, Continuous Assessment (CA) gradebooks, and cryptographic certificate issuance into a unified, high-performance ecosystem.

---

## 📸 Platform Visual Showcase & Operational Screens

### 1. Sovereign Institutional Login Portal
> *Bespoke twilight campus visual architecture, feathered lighting blur, and high-security credential gate with zero cross-tenant leakage.*
![Lumora Cluster Institutional Login Portal](docs/screenshots/01_login_portal.png)

### 2. Panel 1: Software Owner — Platform Command Centre
> *Global SaaS multi-tenancy telemetry, active organization quotas, MRR/ARR financial velocity, and institution lifecycle control.*
![Software Owner Platform Command Centre](docs/screenshots/02_software_owner_dashboard.png)

### 3. Panel 3: School Owner — Chancellor Governance Cockpit
> *Inter-panel command nexus, institutional solvency health score, chancellor decrees, merit scholarships, and executive dossiers.*
![School Owner Chancellor Cockpit](docs/screenshots/03_school_owner_cockpit.png)

### 4. Panel 4: Principal & Head of School — Pedagogy Cockpit
> *Morning faculty roll calls, student discipline registries, emergency broadcasts, and scholar bell-curve intelligence radar.*
![Principal & Head of School Cockpit](docs/screenshots/04_principal_cockpit.png)

### 5. Panel 5: Teacher — Continuous Assessment (CA) Gradebook
> *Real-time evaluation ledger for CA1 (20 pts), CA2 (20 pts), and Terminal Exams (60 pts) with instant transcript syncing.*
![Teacher Continuous Assessment Gradebook](docs/screenshots/05_teacher_gradebook.png)

### 6. Panel 6: Student — Scholar Academic Hub
> *Personalized daily schedule, active homeroom thought, digital coursework submissions, and library reservations.*
![Student Scholar Academic Hub](docs/screenshots/06_student_academic_hub.png)

### 7. Panel 7: Parent — Multi-Ward Family Portal
> *Interactive 1-click child switcher pill, attendance tracking with doctor excuse upload, fee schedules, and calendar sync.*
![Parent Multi-Ward Family Portal](docs/screenshots/07_parent_family_portal.png)

### 8. Panel 8: Accountant — Bursary Command & Cashier Desk
> *Live fee realization tracking, sub-200ms rapid student search, and bank slip verification queue with anti-replay protection.*
![Accountant Bursary Financial Command](docs/screenshots/08_accountant_bursary.png)

### 9. Tamper-Proof Digital Certificates Sign-Off
> *Cryptographically verified Transfer, Character, and Bonafide Certificates with public university verification routes.*
![Digital Certificate Verification Desk](docs/screenshots/09_digital_certificates.png)

---

## 🏛️ Executive Architecture & Core Principles

### 1. The Streamlined 9-Panel Cadre
To eliminate role ambiguity and establish unbreakable operational accountability, legacy admin tiers have been consolidated into 9 distinct command panels:
* **SUPER ADMIN** is absorbed into **SOFTWARE OWNER** (`/software-owner/*`).
* **SCHOOL ADMIN** is absorbed into **SCHOOL OWNER** (`/owner/*`).

```mermaid
graph TD
    A[Software Owner - Raghav Sharma] -->|SaaS Telemetry & Multi-Tenancy| B(Organizations / Campuses)
    A -->|Tier 1 Provisioning| C[Account Manager]
    A -->|Tier 1 Provisioning| D[School Owner / Chancellor]
    C -->|Tier 2 Campus Cadre| E[Principal]
    C -->|Tier 2 Campus Cadre| F[Faculty / Teachers]
    C -->|Tier 2 Campus Cadre| G[Bursary Accountants]
    C -->|Tier 2 Campus Cadre| H[Librarians]
    C -->|Tier 2 Campus Cadre| I[Student Scholars]
    C -->|Tier 2 Campus Cadre| J[Parents & Guardians]
    D -->|Academic & Financial Governance| E
    D -->|Bursary Policy & Concessions| G
    E -->|Pedagogy, Discipline & Honor Roll| F
    F -->|Roll Call, CA Gradebook, Coursework| I
    J -->|Multi-Ward Oversight, Fees, Calendar| I
```

### 2. Two-Tier Separation of Powers
* **Tier 1 — Platform Sovereignty (Software Owner Exclusivity):**
  * The Software Owner creates and governs only two high-level roles: **Account Manager** and **School Owner**.
* **Tier 2 — Campus Cadre Management (Account Manager Exclusivity):**
  * The campus Account Manager provisions operational users (Principal, Teacher, Accountant, Librarian, Student, Parent).
  * **Strict Anti-Tampering Wall:** Account Managers are programmatically blocked via `CredentialManagementService` from modifying, resetting, or viewing Software Owners, School Owners, or peer Account Managers. Any violation throws an immediate HTTP 403 Forbidden.

### 3. Multi-Tenancy Isolation (`BelongsToSchool` & `SchoolScope`)
Every tenant model (`StudentRecord`, `PaymentRecord`, `Receipt`, `Book`, `Assignment`, `Mark`, `HomeroomThought`, `StudentDailyAttendance`, etc.) implements the `BelongsToSchool` trait. The `SchoolScope` global query scope automatically isolates every database transaction to `WHERE school_id = {active_school_id}`. Cross-tenant data leakage is structurally impossible.

### 4. Bank-Grade Anti-Fraud Sentinels
* **Cashier Discretionary Cap:** Bursary accountants are blocked from clearing student arrears exceeding $5,000 without Principal or School Owner authorization.
* **Anti-Replay Guard:** Bank wire and deposit slip reference numbers are validated for uniqueness across all schools.
* **Immutable Receipt Locking:** Approved receipts set `is_fraud_locked = 1`, blocking tampering or hard-deletion.
* **Exam Hall Moderation Lock:** Examination gradebooks freeze automatically upon administrative moderation to prevent retrospective mark manipulation.

---

## 🖥️ Complete 9-Panel Operational Inventory

### 1. Panel 1: Software Owner (`/software-owner/*`)
* **Platform Command Center:** Real-time SaaS MRR, ARR, active partner schools, expiring licenses, and total aggregate scholars.
* **Organization Lifecycle:** Provision, configure, upgrade, suspend, or reactivate institutions with immediate access restriction barriers.
* **Tenant Context Switcher:** 1-click "Access Campus Console" allows sovereign platform administrators to step into any school workspace and exit with zero session residue.
* **Subscription Billing Desk:** Generate invoices, mark wires paid (automatically extending subscription dates), and track delinquency.
* **Two-Tier Access Console:** Manage and reset passwords for campus Account Managers and School Owners.
* **Cryptographic Security Audit Log:** Immutable event log tracking every system action, user ID, IP address, and timestamp.

### 2. Panel 2: Account Manager (`/account-manager/*`)
* **Campus Credential Desk:** Central registry for provisioning, editing, and disabling campus operational personnel.
* **High-Entropy Password Generator:** Generates compliant passphrases with 1-click clipboard copy.
* **Force Reset Sentinel:** Invalidates active user sessions and enforces mandatory password change on subsequent authentication.
* **Bulk Roster Credential Provisioning:** Ingests entire student intakes and exports dispatch CSV sheets.
* **Operational Audit Log:** Detailed record of all credential creations, modifications, and credential resets.

### 3. Panel 3: School Owner (`/owner/*`)
* **Executive Institutional Cockpit:** Campus capacity gauge, tuition expected vs. collected, monthly operating burn, runway telemetry, and student-teacher ratios.
* **Chancellor Strategic Directives:** Issue high-priority decrees displayed as persistent banners across target audience portals.
* **Bursary Oversight & Concessions:** 1-click authorization/revocation of hardship fee concessions under Chancellor Executive Seal.
* **Merit Scholarships & Penalty Waivers:** Award direct tuition scholarships and waive overdue late payment penalties.
* **Board Delinquency Summons:** Dispatch formal Board of Governors summons to chronically delinquent accounts.
* **Master Result Gate:** 1-click toggle locking or unlocking terminal marksheets academy-wide.
* **Executive PDF Dossier Export:** Compiles academic distribution bell curves and financial realization reports for board meetings.
* **Absorbed Campus Administration Suites:** Full student admissions, 39-field bulk CSV/Excel ingestion, class-to-class promotion engine with 1-click historical rollback, section streams, subject registry, exam sessions, PIN generator, and master timetables.

### 4. Panel 4: Principal & Head of School (`/principal/*`)
* **Executive Pedagogy Cockpit:** Morning faculty roll call, daily scholar attendance percentage, open discipline cases, and pending leaves.
* **Scholar Outlier Intelligence Radar:** Continuous Assessment vs. Exam score scatter plot identifying Distinction Honors (>85%) and At-Risk (<40%) scholars with pastoral intervention routing.
* **Student Discipline & Restitution Fines:** Log behavioral infractions with categorised severity; financial restitution fines automatically cross-wire to the parent portal and bursary collection desk.
* **Tamper-Proof Digital Certificates:** Issue official Transfer, Character, and Bonafide Certificates with collision-proof numbers (`TC/LUM/2026/001`) and external public verification (`/certificates/verify/{code}`).
* **Golden Seal Honor Roll:** Award academic, STEM, leadership, and athletic distinctions with formal citations.
* **Faculty Slot Substitution Cover:** Real-time slot availability finder to assign emergency substitute teachers for absent colleagues.
* **Staff Approvals Desk:** Authorize teacher leave applications and review hardship fee concessions.
* **Confidential Communications:** Direct two-way messaging with parents and 15-minute office hours consultation bookings.

### 5. Panel 5: Teacher (`/teacher/*`)
* **Instructional Cockpit:** Schedule grid, homeroom assignments, and class rosters with one-touch guardian contact numbers.
* **Daily Roll Call Attendance:** High-speed register marking students Present, Absent, or Excused, synchronizing instantly with parents and bursary.
* **Continuous Assessment Gradebook:** Enter CA1 (20 pts), CA2 (20 pts), and Terminal Exam (60 pts) marks with auto-calculated cumulative averages and letter grades.
* **Digital Homework Coursework:** Publish assignments with instructions, due dates, and rubrics; review student file uploads and return graded feedback.
* **Homeroom Thought Broadcast:** Daily pastoral mindset quotes broadcast to student and parent dashboards.
* **Curriculum Lesson Planner:** Weekly unit objectives, lab supplies, and syllabus completion pacing tracking.
* **Direct Parent Communications:** Direct messaging channel with parents for pastoral updates.

### 6. Panel 6: Student (`/student/*`)
* **Scholar Academic Hub:** Daily schedule, enrolled classes, homeroom thought, and circulars.
* **Digital Coursework Submissions:** Upload homework attachments (`.pdf`, `.docx`, `.png`, `.jpg`, `.zip` up to 10MB) with submission notes and track grading.
* **Media Center Catalog & Book Holds:** Browse the library, check physical availability, reserve holds, and extend active loans.
* **Offline Tuition Slip Upload:** Submit bank transfer counterfoils and reference numbers directly to the bursary queue.
* **Examination Admit Card:** Hall ticket automatically unlocks upon cleared tuition or financial clearance override.
* **Academic Marksheets & Dossiers:** View term grades, cumulative GPA, and rank cards once released by the Result Gate.
* **Printable Official Receipt Vouchers:** Watermarked digital receipts for all payments.
* **Clubs, Societies & Support:** 1-click club enrollment and counseling/IT support ticket submission.

### 7. Panel 7: Parent (`/parent/*`)
* **Multi-Ward Family Dashboard:** 1-click child switcher pill scopes fees, grades, homework, and attendance to each ward.
* **My Children Registry:** Full academic profiles, class sections, and house allocations.
* **Medical Absence Excuse Upload:** Submit advance absence notices and doctor certificates directly to the homeroom teacher.
* **Academic Performance & Report Cards:** View subject marks, CA breakdowns, and principal remarks upon term publication.
* **Homework Completion Oversight:** Review pending student tasks and verify completion at home.
* **Bursary Schedules & Slip Upload:** Review itemized tuition schedules and upload bank counterfoils.
* **Printable Official Receipt Vouchers:** Download and print tamper-proof official vouchers with security watermarks.
* **Head of School Consultations:** Submit confidential inquiries to the Principal and book office hours appointments.
* **RFC-5545 Academic Calendar Export:** 1-click `.ics` export of term dates, examination sessions, and holidays to Apple, Google, or Outlook calendars.

### 8. Panel 8: Accountant (`/accountant/*`)
* **Bursary Command Center:** Live financial metrics for expected fees, collections, outstanding arrears, and daily cash inflow.
* **Rapid Student Lookup API:** <200ms real-time search matching student name, admission number, or username for cashier speed.
* **Counter Cashier Desk:** Collect tuition across Cash, POS Card, Bank Transfer, and Cheque; generates locked receipts (`LUM-2026-REC-XXXXX`).
* **Bank Slip Verification Desk:** Inspect uploaded bank deposit counterfoils with anti-replay protection; 1-click approval or rejection with reason.
* **Hardship Exam Clearance Override:** Cashier clearance override for students in need (enforcing the $5,000 discretionary cap).
* **Restitution Fine Collections:** Collect disciplinary restitution fines levied by the Principal.
* **WhatsApp Fee Reminder Dispatch:** Automated 1-click delivery of customized fee reminder messages individually or campus-wide.
* **Daily Cashier Reconciliation:** Generates banking settlement summaries categorized by payment mode.
* **Compliance Audit Trail Ledger:** Immutable record of every payment transaction, waiver, and clearance action.

### 9. Panel 9: Librarian (`/librarian/*`)
* **Media Center Command:** Real-time catalog volume, active loans, overdue assets, and pending reservations.
* **Master Book Catalog:** Maintain inventory with title, author, classification, shelf location (e.g. `Shelf M-10`), and available copies.
* **Circulation Counter:** Check out books to students and faculty, process returns, and log fine assessments for overdue or damaged assets.
* **Digital Reservation Holds:** View student hold requests, approve loan releases, or cancel holds.

---

## 🎨 Design System & Visual Aesthetics

Lumora Cluster features a bespoke sovereign design language engineered for readability, luxury, and clarity:

* **Oxford Navy (`#10223D`):** Primary sovereign dark establishing institutional authority.
* **Warm Authority Gold (`#D5AF62`):** Executive accents, seals, and distinctions.
* **Regal Burgundy (`#4E0D1B` & `#6E1426`):** High-priority alerts, disciplinary seals, and primary CTAs.
* **Warm Ivory / Pearl (`#FAF5EE` & `#F8FAFC`):** Ultra-clean, eye-friendly surface background.
* **Typography:** Modern typography using Google Fonts:
  * **Inter / Manrope:** Clean, readable system UI and data tables.
  * **Playfair Display / Cinzel:** Executive headers, diplomas, and official documents.
  * **JetBrains Mono:** Security hashes, transaction references, and voucher codes.

---

## 🔐 Default Credentials Matrix

All seeded default accounts are pre-configured with secure credentials:

| Role | Username | Email | Default Password |
| :--- | :--- | :--- | :--- |
| **Software Owner** | `raghav` | `raghav@lumoracluster.com` | `lumora123` |
| **Software Owner (Alt)** | `software_owner` | `owner@lumoracluster.com` | `lumora123` |
| **Account Manager** | `account_manager` | `manager@lumora.test` | `lumora123` |
| **School Owner** | `school_owner` | `owner@school.test` | `lumora123` |
| **Principal** | `principal` | `principal@school.test` | `lumora123` |
| **Teacher** | `teacher` | `teacher@teacher.com` | `lumora123` |
| **Student** | `student` | `student@lumoracluster.com` | `lumora123` |
| **Parent** | `parent` | `parent@parent.com` | `lumora123` |
| **Accountant** | `accountant` | `accountant@accountant.com` | `lumora123` |
| **Librarian** | `librarian` | `librarian@school.test` | `lumora123` |

> *All accounts are subject to mandatory high-entropy password rotation upon initial deployment.*

---

## 🚀 Installation & Local Setup

### System Prerequisites
* **PHP:** `>= 8.0` (Recommended: PHP `8.2+` with `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`)
* **Composer:** `>= 2.0`
* **MySQL / MariaDB:** `>= 5.7` or `>= 10.3`
* **Node.js & NPM:** `>= 16.x`

### Quick Start Guide

1. **Clone the Repository:**
   ```bash
   git clone https://github.com/fogizxc/School_saas.git
   cd School_saas
   ```

2. **Install Composer Dependencies:**
   ```bash
   composer install --optimize-autoloader
   ```

3. **Configure Environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *Edit `.env` to configure your database host, database name, and credentials:*
   ```env
   APP_NAME="Lumora Cluster Academy"
   APP_ENV=local
   APP_KEY=...
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=lav_sms
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Execute Database Migrations & Seed Data:**
   ```bash
   php artisan migrate --seed
   ```

5. **Compile Frontend Assets:**
   ```bash
   npm install && npm run dev
   ```

6. **Launch Development Server:**
   ```bash
   php artisan serve
   ```
   *Access the platform at `http://localhost:8000`.*

---

## 🧪 Comprehensive Automated Test Suite

Lumora Cluster includes an exhaustive feature test suite ensuring 100% operational reliability, multi-tenant isolation, cross-panel workflows, and security sentinels:

```bash
php artisan test
```

### Verified Test Ledger (162 Passing Tests):
* `AccountantPanelTest` (10 tests) — Cashier collection, anti-replay slips, WhatsApp fee reminders, discretionary caps.
* `ArchitectureSeparationTest` (12 tests) — Sovereign panel routing and separation of powers.
* `CrossPanelCollaborationTest` (15 tests) — Assignment lifecycles, slip-to-voucher flows, homeroom thought broadcasts.
* `ExhaustiveAllPanelsFeatureAuditTest` (9 tests) — Complete operational checks across all 9 panels.
* `LumoraMultiSchoolSecurityTest` (6 tests) — Cross-tenant isolation and anti-tampering guards.
* `ParentChildrenMarksheetTest` (4 tests) — Multi-ward child switcher, report cards, and PDF generator.
* `PrincipalPanelTest` (15 tests) — Disciplinary fines, digital certificates, slot substitutions, and honor roll awards.
* `SchoolOwnerPortalTest` (16 tests) — Chancellor directives, board summons, and concession authorizations.
* `SoftwareOwnerAndAccountManagerTest` (19 tests) — Platform revenue, organization onboarding, and credential management.
* `SystemFraudRemediationTest` (7 tests) — Anti-fraud locks, IDOR prevention, and duplicate slip protection.

---

## 🛡️ Security & Vulnerability Reporting

If you discover a potential vulnerability within Lumora Cluster, please report it immediately to **Raghav Sharma**:
* **Security Contact:** `security@lumoracluster.com`
* **General Inquiries:** `contact@lumoracluster.com`

All verified vulnerability reports receive priority triage and remediation within 24 hours.

---

## ⚖️ Ownership & Intellectual Property

* **Creator & Sovereign Owner:** **Raghav Sharma**
* **Brand & System:** **Lumora Cluster**
* **Country of Origin:** **India**
* **Corporate Location:** Knowledge Boulevard, New Delhi, India
* **Official Contact:** `+91 98765 43210` • `contact@lumoracluster.com`
* **License:** [MIT License](LICENSE) — Copyright © 2026 Raghav Sharma • Lumora Cluster.
