# CANONICAL ROLE & PERMISSION MATRIX — LUMORA MULTI-SCHOOL SAAS

**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Reference Authority:** `App\Services\AuthorizationPolicyService` & `App\Helpers\Qs`  
**Standardized Architecture:** 4-Tier Hierarchical RBAC with Multi-Tenant Scoping  

---

## 1. CANONICAL SYSTEM ROLES & TIER HIERARCHY

| Tier Level | Canonical Role | Legacy Alias | Portal Endpoint | Scope & Authority |
| :---: | :--- | :--- | :--- | :--- |
| **Tier 1: SaaS Platform** | `software_owner` | `super_admin` | `/software-owner/dashboard` | Sovereign SaaS platform owner. Governs multi-school licensing, 1% commission policies, and account managers. Has NO institutional class/fee editing rights. |
| **Tier 1: SaaS Platform** | `account_manager` | &mdash; | `/account-manager/dashboard` | Platform customer support specialist. Provisions staff/student credentials and conducts password resets. Strictly blocked from SaaS financial settings. |
| **Tier 2: School Governance** | `school_owner` | `admin` | `/owner/dashboard` | Sole institutional authority. Exclusive owner of school classes, sections, fee structures, directives, branding, and bank payout credentials. |
| **Tier 2: School Governance** | `principal` | &mdash; | `/principal/dashboard` | Campus operational lead. Authorizes leave requests, faculty substitutions, term result releases, and student disciplinary records. |
| **Tier 3: School Operations** | `accountant` | `bursar` | `/accountant/dashboard` | Institutional Bursar. Publishes term instalments, manages cashier till, collects offline fees, and settles the monthly 1% platform commission via gateway. |
| **Tier 3: School Operations** | `teacher` | &mdash; | `/teacher/dashboard` | Academic educator. Submits lesson plans, manages classroom attendance, enters assessment marks, and assigns homework. |
| **Tier 3: School Operations** | `librarian` | &mdash; | `/librarian/dashboard` | Media & resource custodian. Catalogs books, tracks book loans, and processes library returns. |
| **Tier 4: End User Client** | `student` | &mdash; | `/student/dashboard` | Enrolled scholar. Views report cards, class timetables, fee receipts, and homework assignments. |
| **Tier 4: End User Client** | `parent` | &mdash; | `/parent/dashboard` | Guardian. Receives WhatsApp fee notifications, views published fee instalments, and executes online tuition payments. |

---

## 2. GRANULAR PERMISSION CAPABILITY MATRIX

| System Capability / Operation | Software Owner | Account Manager | School Owner | Principal | Bursar (Accountant) | Teacher | Librarian | Student | Parent |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Create & Manage School Classes** | ❌ Blocked | ❌ Blocked | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Create & Edit Fee Structures** | ❌ Blocked | ❌ Blocked | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Publish Class Fee Structure Snapshots** | ❌ Blocked | ❌ Blocked | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Publish Individual Term Instalments** | ❌ Blocked | ❌ Blocked | 👁️ View Only | ❌ Blocked | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Collect Offline Fee Payments & Slips** | ❌ Blocked | ❌ Blocked | 👁️ View Only | ❌ Blocked | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Initiate Offline Commission Payment** | ❌ Blocked | ❌ Blocked | 👁️ View Only | ❌ Blocked | ✅ **Via Gateway** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Authorize Receipt Reversal / Refund** | ❌ Blocked | ❌ Blocked | ✅ **Authorized** | ❌ Blocked | ⚠️ Escalate Only | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Configure Platform Commission Rate** | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Configure Co-Founder Split (50/50)** | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Configure School Razorpay Payout Account** | ❌ Blocked | ❌ Blocked | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Configure Meta WhatsApp BYOK Settings** | ❌ Blocked | ❌ Blocked | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Provision School Owner Accounts** | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Provision Account Manager Accounts** | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Provision Campus Staff & Students** | ❌ Blocked | ✅ **Authorized** | ✅ **Authorized** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Grant Fee Concessions & Scholarships** | ❌ Blocked | ❌ Blocked | ✅ **Authorized** | ⚠️ Request Only | ⚠️ Request Only | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Waive Late Penalties** | ❌ Blocked | ❌ Blocked | ✅ **Authorized** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Enter Student Examination Marks** | ❌ Blocked | ❌ Blocked | 👁️ View Only | 👁️ View Only | ❌ Blocked | ✅ **Assigned Classes** | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Release Academic Result Gate** | ❌ Blocked | ❌ Blocked | ✅ **Authorized** | ✅ **Authorized** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Execute Scholar Auto-Promotion** | ❌ Blocked | ❌ Blocked | ✅ **Authorized** | ✅ **Authorized** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked |
| **Manage Library Circulation & Books** | ❌ Blocked | ❌ Blocked | 👁️ View Only | 👁️ View Only | ❌ Blocked | ❌ Blocked | ✅ **Sole Authority** | ❌ Blocked | ❌ Blocked |
| **View Published Fee Breakdown & Pay Online** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | 👁️ View Only | ✅ **Full Payment** |
| **Access Other Children's Academic Data** | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ Blocked | ❌ **Strict IDOR Block** |

---

## 3. STRICT ANTI-COLLUSION & SEPARATION OF POWERS

1. **Software Owner Independence:**
   The SaaS Software Owner cannot modify school fee structures, create school classes, or alter academic marks. All SaaS billing is calculated strictly from immutable receipt logs.

2. **School Owner Financial Governance:**
   The School Owner builds the fee structure, decides component amounts, and defines instalment count, but does NOT perform day-to-day cash drawer collection or payment publishing.

3. **Bursar Operational Accountability:**
   The Bursar publishes instalments, records offline counter payments, and issues receipts. The Bursar CANNOT unilaterally delete or reverse an accepted receipt once delivered to a parent — reversals must be escalated to the School Owner for audit review.

4. **Cashier Anti-Tampering Sentinel:**
   When a cashier accepts cash, pos, or cheque, an automated WhatsApp receipt is queued immediately. The receipt status is marked `issued` and `is_locked = 1`. Any attempt by cashier to delete or reverse the payment is intercepted and logged into `fee_audit_logs`.
