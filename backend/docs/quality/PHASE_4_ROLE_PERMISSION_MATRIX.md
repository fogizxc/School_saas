# PHASE 4 — ROLE-TO-PAGE & PERMISSION ACCESS MATRIX
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Version:** Laravel 13.42.0 Modernization / Staging Ready  
**Date:** November 15, 2026  
**Auditor:** Principal Quality & Security Verification Cadre  

---

## 1. Executive Summary & Separation of Powers

The Lumora Multi-School SaaS architecture strictly enforces the **Principle of Least Privilege (PoLP)** and sovereign operational boundaries. To safeguard institutional autonomy, eliminate privilege escalation vectors, and guarantee strict separation of concerns, the platform divides administrative authority into two distinct tiers:

1. **Tier 1 (SaaS Sovereignty — Software Owner):** Exclusively manages global SaaS multi-tenancy, subscription billing, organization onboarding, and the creation of campus Account Managers and School Owners.
2. **Tier 2 (Campus Sovereignty — Account Manager):** Provisions and manages operational campus cadres (Principal, Teachers, Students, Parents, Accountants, Librarians). The Account Manager is mathematically blocked from altering Software Owner or School Owner credentials.

---

## 2. Definitive Role Cadre & Access Hierarchy

| Role Code | Operational Title | Primary Portal | Access Scope |
| :--- | :--- | :--- | :--- |
| `super_admin` | Software Owner | `/software-owner/*` | Global Multi-Tenancy Sovereign (absorbs legacy super-admin) |
| `account_manager` | Account Manager | `/account-manager/*` | Campus Credential Operations Officer |
| `school_owner` | School Owner (Chancellor) | `/owner/*`, `/dashboard` | Campus Governor & Chief Administrator (absorbs admin) |
| `principal` | Principal & Head of School | `/principal/*` | Academic Pedagogy, Discipline & Certification Sovereign |
| `teacher` | Teaching Faculty | `/teacher/*` | Instructional Workspace, Gradebook & Homeroom |
| `student` | Student Scholar | `/student/*` | Scholar Academic Hub, Assignments & Learning Passport |
| `parent` | Verified Guardian | `/parent/*` | Multi-Ward Oversight, Bursary & Performance Portal |
| `accountant` | Bursary Officer / Cashier | `/accountant/*` | Bursary Command, Payment Verification & Audit Trail |
| `librarian` | Media Center Specialist | `/librarian/*` | Library Catalog & Physical Circulation Counter |

---

## 3. Comprehensive Role-to-Portal Access Matrix

| Route Namespace / Module | Software Owner | Account Manager | School Owner | Principal | Teacher | Student | Parent | Accountant | Librarian |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Software Owner (`/software-owner/*`)** | **ALLOW** | DENY | DENY | DENY | DENY | DENY | DENY | DENY | DENY |
| **Account Manager (`/account-manager/*`)** | DENY | **ALLOW** | DENY | DENY | DENY | DENY | DENY | DENY | DENY |
| **School Owner Cockpit (`/owner/*`)** | **ALLOW** | DENY | **ALLOW** | DENY | DENY | DENY | DENY | DENY | DENY |
| **Principal Portal (`/principal/*`)** | **ALLOW** | DENY | **ALLOW** | **ALLOW** | DENY | DENY | DENY | DENY | DENY |
| **Teacher Portal (`/teacher/*`)** | DENY | DENY | **ALLOW** | **ALLOW** | **ALLOW** | DENY | DENY | DENY | DENY |
| **Student Hub (`/student/*`)** | DENY | DENY | **ALLOW** | **ALLOW** | DENY | **ALLOW** | DENY | DENY | DENY |
| **Parent Portal (`/parent/*`)** | DENY | DENY | DENY | DENY | DENY | DENY | **ALLOW** | DENY | DENY |
| **Accountant Bursary (`/accountant/*`)**| **ALLOW** | DENY | **ALLOW** | DENY | DENY | DENY | DENY | **ALLOW** | DENY |
| **Librarian Center (`/librarian/*`)** | **ALLOW** | DENY | **ALLOW** | DENY | DENY | DENY | DENY | DENY | **ALLOW** |
| **Shared Class & Section Setup** | **ALLOW** | DENY | **ALLOW** | **ALLOW** | DENY | DENY | DENY | DENY | DENY |
| **Student Record Creation / Edit** | DENY | **ALLOW** | **ALLOW** | **ALLOW** | DENY | DENY | DENY | DENY | DENY |
| **Marks Entry & Continuous Assessment**| DENY | DENY | **ALLOW** | **ALLOW** | **ALLOW** | DENY | DENY | DENY | DENY |
| **Result Release Gate (Lock/Unlock)** | DENY | DENY | **ALLOW** | **ALLOW** | DENY | DENY | DENY | DENY | DENY |
| **Fee Concession Authorization** | DENY | DENY | **ALLOW** | **ALLOW** | DENY | DENY | DENY | DENY | DENY |
| **Payment Slip Cashier Verification** | DENY | DENY | **ALLOW** | DENY | DENY | DENY | DENY | **ALLOW** | DENY |
| **Library Book Issue & Return** | DENY | DENY | **ALLOW** | DENY | DENY | DENY | DENY | DENY | **ALLOW** |

---

## 4. Cross-Tenant Isolation Enforcement Matrix

Every multi-tenant database entity is bounded by the `BelongsToSchool` trait and global `SchoolScope`:

| Operation | Tenant Enforcement Mechanism | Failure Response | Test Coverage |
| :--- | :--- | :--- | :--- |
| **Direct Model Query (`find`, `all`)** | Global `SchoolScope` filters `school_id = Auth::user()->school_id` | Returns `null` or Empty Collection | `TenantIsolationPenetrationTest` |
| **Route Parameter IDOR Injection** | Controller verifies `$record->school_id === Auth::user()->school_id` | HTTP 403 Forbidden / 404 ModelNotFound | `ComprehensiveAllPortalsDeepAuditTest` |
| **Cross-School Payment Tampering** | Normalized canonical reference with school-scoped unique index | Integrity constraint / HTTP 422 | `PostgresStagingPaymentConcurrencyTest` |
| **Cross-School Class/Section Assign** | Custom validation rule `TenantClassBelongsToSchool` | Validation error: Invalid Class ID | `TenantIsolationPenetrationTest` |
| **Cross-Tenant Parent-Ward View** | Explicit `where('parent_id', $user->id)` verification | HTTP 403 Access Denied | `SchoolMarketLeadingUpgradesTest` |
| **Cross-Tenant Report Card Access** | Dynamic watermark + token verification + school_id match | HTTP 403 Forbidden | `PrincipalPanelTest` |

---

## 5. Security & Boundary Verification Summary

1. **No Super-User Leakage:** Software Owner (`super_admin`) has platform telemetry access but cannot alter academic marksheets directly (`saas software owner cannot alter student academic marks` passed).
2. **Account Manager Isolation:** The Account Manager cannot provision or reset credentials for Software Owners or School Owners (`account manager strictly cannot reset school owner` passed).
3. **Parent Strict Ward Boundary:** Parents can only observe and pay fees for biological/legal wards registered in their account (`parent cannot access unrelated child report card` passed).
4. **Student Privacy:** Students have read-only visibility into their own grades and fees (`student cannot access school owner portal` passed).
