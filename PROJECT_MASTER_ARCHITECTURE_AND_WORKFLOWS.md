# INSPIRED ACADEMY — LUMORA MULTI-SCHOOL SAAS PLATFORM
## Master System Architecture, Financial Workflows & Complete Operational Specification

**Project:** Inspired Academy — Lumora Multi-School SaaS Platform  
**System Architecture:** Multi-Tenant Architecture, PostgreSQL Scoped Isolation, Role-Based Access Control (RBAC)  
**Primary Financial Stakeholders:** Software Owner (Platform Proprietor), School Owner (Chancellor/Proprietor), Bursar (Accountant/Cashier), Parent (Payer)  
**Version:** 5.0.0 Parts 2, 3 and 4 Complete Production Readiness Edition  
**Date of Audit & Specification:** November 20, 2026  
**Active Working Branch:** `feat/lumora-complete-production-readiness`  
**Starting Commit SHA:** `493f819`  
**Preceding Commit SHAs:** `57858b9` (Part 1.1) -> `334651a` (Part 1.1.1)  
**Audit Reference:** `AUDIT_CLOSURE_MATRIX.md` | `ROLE_PERMISSION_MATRIX.md` | `REMAINING_RISK_REGISTER.md` | `APPLICATION_WIDE_QA_REPORT.md` | `APPLICATION_WIDE_DEFECT_REGISTER.md` | `PERFORMANCE_AND_LOAD_TEST_REPORT.md` | `BACKUP_AND_RESTORE_VERIFICATION.md` | `PRODUCTION_RELEASE_ACCEPTANCE.md`  

---

## TABLE OF CONTENTS

1. [Executive Summary & Core Business Model](#1-executive-summary--core-business-model)
2. [Role-Based Access Control (RBAC) & Authority Matrix](#2-role-based-access-control-rbac--authority-matrix)
3. [Multi-Tenant Isolation Architecture](#3-multi-tenant-isolation-architecture)
4. [Master Fee Structure Builder & Dynamic Mathematical Engine](#4-master-fee-structure-builder--dynamic-mathematical-engine)
5. [Bursar Independent Publishing & Term Activation](#5-bursar-independent-publishing--term-activation)
6. [Point A to Point Z: All Financial & Money Workflows](#6-point-a-to-point-z-all-financial--money-workflows)
   - [Workflow A: Master Fee Configuration & Dynamic Calculation](#workflow-a-master-fee-configuration--dynamic-calculation)
   - [Workflow B: Bursar Term Publishing & Parent Notification](#workflow-b-bursar-term-publishing--parent-notification)
   - [Workflow C: Online Fee Payment & Automated 1% Gateway Split (Razorpay Route)](#workflow-c-online-fee-payment--automated-1-gateway-split-razorpay-route)
   - [Workflow D: Offline Counter Fee Collection & Instant WhatsApp Receipting](#workflow-d-offline-counter-fee-collection--instant-whatsapp-receipting)
   - [Workflow E: 1% Offline Processing Fee Accrual & Monthly Platform Billing](#workflow-e-1-offline-processing-fee-accrual--monthly-platform-billing)
   - [Workflow F: School Owner Settlement & Software Owner Reconciliation](#workflow-f-school-owner-settlement--software-owner-reconciliation)
   - [Workflow G: SaaS Subscription Licensing & Tier Renewal](#workflow-g-saas-subscription-licensing--tier-renewal)
7. [Meta WhatsApp Cloud API BYOK & Father-First Contact Resolution](#7-meta-whatsapp-cloud-api-byok--father-first-contact-resolution)
8. [4-Stage Automated Dunning Engine & Daily Late Penalty System](#8-4-stage-automated-dunning-engine--daily-late-penalty-system)
9. [Academic, Exam & Administrative Subsystems](#9-academic-exam--administrative-subsystems)
10. [Database Schema Deep Dive (Financial & Core Tables)](#10-database-schema-deep-dive-financial--core-tables)
11. [Verification, Test Suites & Production Pre-Flight Checklist](#11-verification-test-suites--production-pre-flight-checklist)

---

## 1. EXECUTIVE SUMMARY & CORE BUSINESS MODEL

Inspired Academy (Lumora SaaS) is an enterprise multi-school educational management and financial platform designed for multi-institution scalability. The system addresses three distinct financial layers:

```
┌─────────────────────────────────────────────────────────────────────────┐
│                           SOFTWARE OWNER                                │
│                     (Platform Proprietor)                               │
│  - Receives 1% Platform Processing Fee on ALL student fee payments      │
│  - Online payments: 1% automatically split via Razorpay Route           │
│  - Offline payments: 1% auto-accrued and billed to School monthly       │
│  - Receives recurring SaaS License Subscriptions per school tier        │
└────────────────────────────────────┬────────────────────────────────────┘
                                     │
                                     ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                            SCHOOL OWNER                                 │
│                 (Institution Chancellor / Proprietor)                   │
│  - Owns Class & Section creation (Zero dependence on Software Owner)    │
│  - Designs class-wise fee structures & custom/suggested fee components  │
│  - Sets recurring vs annual one-time billing behavior                   │
│  - Configures Meta WhatsApp BYOK credentials & daily late penalty rate  │
│  - Settles monthly 1% offline fee commission invoice with Software Owner│
└────────────────────────────────────┬────────────────────────────────────┘
                                     │
                                     ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                          BURSAR / ACCOUNTANT                            │
│                 (Financial Operations & Cashier Desk)                   │
│  - Independently publishes fee instalments with custom due dates        │
│  - Collects offline payments (Cash, Cheque, Bank Transfer)              │
│  - Issues locked, tamper-proof receipts with live WhatsApp slips        │
│  - Manages concessions, waivers, and defaulter tracking                 │
└────────────────────────────────────┬────────────────────────────────────┘
                                     │
                                     ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                                 PARENT                                  │
│                             (End Payer)                                 │
│  - Views student fee breakdown and published instalments in-app only    │
│  - Pays fee securely online via Razorpay (No external link bypass)      │
│  - Receives instant school-branded WhatsApp receipts & 4-stage reminders│
└─────────────────────────────────────────────────────────────────────────┘
```

### Core Business Pillars
1. **Contractual 1% Platform Commission:** The Software Owner is contractually owed **1.00% of all student fee payments collected by every school**.
   - **Online fees:** 1% is immediately routed to the Software Owner's master gateway account; 99% lands in the school's linked bank account.
   - **Offline fees:** 1% is calculated and recorded into an audit ledger whenever an offline receipt is issued, bundled into a monthly invoice, and paid by the School Owner to the Software Owner.
2. **Total Separation of Governance:** The Software Owner **never** enters school fee components or creates classes. School Owners independently configure classes and fees.
3. **App-Centric Parent Payment Model:** Parents cannot pay through open, unauthenticated payment links. Fee payments require authenticating through the application to protect against spoofing and ensure linked receipts.

---

## 2. ROLE-BASED ACCESS CONTROL (RBAC) & AUTHORITY MATRIX

The platform enforces strict role-based authorization across 9 distinct user personas:

| Capability / Action | Software Owner (`super_admin`) | School Owner (`school_owner`) | Bursar / Accountant (`accountant`) | Principal (`principal`) | Teacher (`teacher`) | Parent (`parent`) | Student (`student`) |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| Onboard / Suspend Schools | **YES** | NO | NO | NO | NO | NO | NO |
| Configure Master Gateway & Co-Founder Split | **YES** | NO | NO | NO | NO | NO | NO |
| View Platform-Wide 1% Revenue & Invoices | **YES** | NO | NO | NO | NO | NO | NO |
| Create Classes & Sections | **YES** (Global) | **YES** (Own School) | NO | NO | NO | NO | NO |
| Define Fee Components (Custom/Suggested) | NO | **YES** | NO | NO | NO | NO | NO |
| Build & Publish Master Fee Structures | NO | **YES** | NO | NO | NO | NO | NO |
| Configure WhatsApp Meta BYOK Credentials | NO | **YES** | NO | NO | NO | NO | NO |
| Set Daily Late Penalty Rate (e.g. ₹100/day) | NO | **YES** | NO | NO | NO | NO | NO |
| View School 1% Offline Commission Ledger | NO | **YES** | NO | NO | NO | NO | NO |
| Settle Monthly Offline Platform Bill | NO | **YES** | NO | NO | NO | NO | NO |
| Publish Fee Instalments to Parents | NO | NO | **YES** | NO | NO | NO | NO |
| Record Offline Counter Payments | NO | NO | **YES** | NO | NO | NO | NO |
| Grant Fee Concessions & Scholarships | NO | **Authorize** | **Apply** | NO | NO | NO | NO |
| Academic Gradebook & Class Attendance | NO | View | NO | Supervise | **YES** | NO | NO |
| Mark Moderation & Promotions | NO | View | NO | **YES** | NO | NO | NO |
| View Fee Breakdown & Pay Online | NO | NO | NO | NO | NO | **YES** (In-App) | View |
| Receive WhatsApp Receipts & Reminders | NO | NO | NO | NO | NO | **YES** | NO |

---

## 3. MULTI-TENANT ISOLATION ARCHITECTURE

Multi-tenancy is enforced at both the database and application levels:

1. **Database Schema:** Every institution has a unique record in the `schools` table with a distinct `code`, `slug`, and institutional settings.
2. **Tenant Scoping:** Domain models implement `App\Traits\BelongsToSchool`. When a query executes, Eloquent automatically appends `WHERE school_id = ?` based on the active session.
3. **Tenant Context Engine:** `App\Services\TenantContext` manages the current tenant state. When platform tasks (such as end-of-month dunning or multi-school platform revenue aggregation) execute, they run via `TenantContext::runAsPlatform()`, temporarily bypassing local tenant scopes while maintaining row-level institutional integrity.
4. **Institutional Branding Isolation:** Communications (WhatsApp slips, invoices, receipts, and board dossiers) use exclusively the specific school's name, logo, and credentials. **Cross-tenant data leakage is structurally impossible.**

---

## 4. MASTER FEE STRUCTURE BUILDER & DYNAMIC MATHEMATICAL ENGINE

The School Owner possesses sole authority to create and manage fee structures from the School Owner Console (`/owner/fee-structures`).

### 4.1 Component Catalog & Classifications
Fee components (`fee_components`) are categorized by:
- **Requirement Type:**
  - `mandatory`: Compulsory for all enrolled students in the class (e.g. Tuition Fee).
  - `conditional`: Mandatory only when a criterion is met (e.g. Transport Fee, Hostel Fee, Admission Fee).
  - `optional`: Elective services selected by parent (e.g. Special Coaching, Swimming Club).
- **Billing Behavior:**
  - `recurring`: Re-billed across every single instalment of the academic year.
  - `annual_one_time`: Billed **exclusively once per academic year in Term 1**.
  - `admission_only`: Billed **exclusively once upon initial school admission in Term 1**.

### 4.2 Mathematical Formula Engine
The calculation engine ([FeeCalculationEngineService.php](./backend/app/Services/Fees/FeeCalculationEngineService.php)) implements strict financial precision:

Let:
$$R = \sum \text{Amounts of all Recurring Components}$$
$$A = \sum \text{Amounts of all Annual One-Time and Admission-Only Components}$$
$$N = \text{Total number of instalments in the academic year (e.g., 2, 3, 4, or 12)}$$

The instalment values are generated automatically:
$$\text{Term 1 Amount} = R + A$$
$$\text{Term } k \text{ Amount} = R \quad \forall \; k \in \{2, 3, \dots, N\}$$
$$\text{Total Academic Year Fee} = (R \times N) + A$$

#### Concrete Financial Example:
A School Owner configures Class 5 with 4 terms ($N = 4$):
- **Tuition Fee (Recurring):** ₹15,000 per term $\to R = 15,000$
- **Annual Development Fee (Annual One-Time):** ₹10,000 in Term 1
- **Admission Fee (One-Time):** ₹5,000 in Term 1 $\to A = 10,000 + 5,000 = 15,000$

**Generated Calculations:**
- **Term 1 (Master):** $₹15,000 + ₹15,000 = \mathbf{₹30,000}$
- **Term 2:** $₹15,000 = \mathbf{₹15,000}$
- **Term 3:** $₹15,000 = \mathbf{₹15,000}$
- **Term 4:** $₹15,000 = \mathbf{₹15,000}$
- **Total Annual Fee:** $(15,000 \times 4) + 15,000 = \mathbf{₹75,000}$

### 4.3 Drafts, Cloning & Version History
- **Independent Cloning:** While creating Class 2, the School Owner can clone Class 1's structure. The cloned structure is created as an independent draft. Modifying Class 2 never alters Class 1.
- **Publishing & Version History:** When the School Owner clicks "Publish", the structure moves from `status = 'draft'` to `status = 'published'`, version increments (`v1` $\to$ `v2`), and the structure is locked and exposed to the Bursar desk.

---

## 5. BURSAR INDEPENDENT PUBLISHING & TERM ACTIVATION

The Bursar cannot alter master fee amounts, but possesses the operational authority to publish individual terms for collection (`/accountant/fee-publishing`).

```
┌─────────────────────────────────┐
│     School Owner Publishes      │
│  Class 5 Master Fee Structure   │
│   (Terms 1, 2, 3, 4 Defined)    │
└────────────────┬────────────────┘
                 │
                 ▼
┌─────────────────────────────────┐
│      Bursar Fee Publishing      │
│  Selects "Class 5 - Term 1"     │
│  - Sets Due Date: 15-Apr-2026   │
│  - Sets Grace Period: 5 Days    │
│  - Confirms Late Fine: ₹100/day │
│  Clicks "Publish for Payment"   │
└────────────────┬────────────────┘
                 │
                 ▼
┌────────────────────────────────────────────────────────┐
│               Automated Publishing Engine              │
│  1. Activates instalment for all enrolled students     │
│  2. Generates/Updates PaymentRecords                   │
│  3. Father-First Contact Resolution Strategy           │
│  4. Automated WhatsApp Term Notification Dispatched   │
└────────────────────────────────────────────────────────┘
```

---

## 6. POINT A TO POINT Z: ALL FINANCIAL & MONEY WORKFLOWS

### WORKFLOW A: Master Fee Configuration & Dynamic Calculation
1. **Point A:** School Owner navigates to `/owner/fee-structures` and selects or creates a class.
2. **Point B:** School Owner adds components (Tuition, Development, Lab, Library, Sports).
3. **Point C:** System calculates Recurring Sum ($R$), Annual Sum ($A$), Term 1 total ($R + A$), and future instalment totals ($R$).
4. **Point D:** School Owner reviews mathematical totals and clicks "Publish Structure".
5. **Point Z:** Structure is finalized as an active version in `class_fee_structures` with linked `fee_structure_instalments`.

---

### WORKFLOW B: Bursar Term Publishing & Parent Notification
1. **Point A:** Bursar navigates to `/accountant/fee-publishing`.
2. **Point B:** Bursar selects an unpublished instalment (e.g. Term 2) and specifies the payment due date.
3. **Point C:** [BursarFeePublishingService.php](./backend/app/Services/Fees/BursarFeePublishingService.php) updates `is_published = true`, sets `published_at = now()`, and creates/links `Payment` and `PaymentRecord` entities for each student.
4. **Point D:** [ParentContactResolutionService.php](./backend/app/Services/Fees/ParentContactResolutionService.php) evaluates contacts:
   - Validates Father mobile. If present and valid, routes message to Father.
   - If Father number is missing/invalid, routes message to Mother mobile.
   - If both missing/invalid, logs record in `fee_notification_exceptions` for Bursar resolution.
5. **Point Z:** WhatsApp Cloud API dispatches formal notification containing ward name, class, instalment name, exact amount, and due date.

---

### WORKFLOW C: Online Fee Payment & Automated 1% Gateway Split (Razorpay Route)

```
[Parent Mobile App] ──> Clicks "Pay ₹15,000"
                              │
                              ▼
[Backend API] ───────> Calls Razorpay Route Orders API
                              │
                              ▼
[Razorpay Gateway] ──> Auto-Splits Payment:
                        ├── 99% (₹14,850) ──> School Linked Bank Account
                        └──  1%   (₹150)  ──> Software Owner Platform Account
                              │               (Optionally split 50/50 if Co-Founder active)
                              ▼
[Webhook Handler] ───> Signature Verified (HMAC SHA-256)
                        ├── Updates PaymentRecord (balance = 0, paid = 1)
                        ├── Creates Receipt (payment_method: 'online')
                        └── Dispatches Immediate WhatsApp Formal Receipt Slip to Parent
```

1. **Point A:** Parent logs into mobile app, opens Fee Desk, and views published Term 1 breakdown.
2. **Point B:** Parent clicks "Proceed to Pay" $\to$ Backend invokes [GatewayPaymentService.php](./backend/app/Services/GatewayPaymentService.php).
3. **Point C:** System calculates the 1% split and creates a Razorpay Route Order with a transfers payload:
   - $99\%$ transferred to school's linked sub-account (`razorpay_account_id`).
   - $1\%$ retained in the Software Owner's master merchant account.
   - If Co-Founder is active in platform settings, the 1% is divided 0.5% (Software Owner) and 0.5% (Co-Founder).
4. **Point D:** Parent authorizes payment via UPI, Card, or Net Banking on the Razorpay modal.
5. **Point E:** Webhook `/api/v1/payment/razorpay/webhook` receives `order.paid` payload, verifies cryptographic signature, and executes database transaction:
   - Updates `PaymentRecord` (`amt_paid += 15000`, `balance = 0`, `paid = 1`, `status = 'paid'`).
   - Generates official `Receipt` entity (`status = 'issued'`, `payment_method = 'online'`).
   - Audit trail logged in `fee_audit_logs`.
6. **Point Z:** System fires `WhatsAppNotificationService::queueReceiptNotification($receipt)`, immediately dispatching a formal confirmation receipt to the Father/Mother.

---

### WORKFLOW D: Offline Counter Fee Collection & Instant WhatsApp Receipting
1. **Point A:** Parent visits the school Bursary desk and pays Cash or presents a physical Cheque/Bank Draft.
2. **Point B:** Bursar enters admission number, selects the student's fee record, inputs amount (e.g. ₹20,000), payment method (`cash`, `cheque`, or `bank_deposit`), and transaction reference.
3. **Point C:** Bursar clicks "Collect Payment" at `/accountant/collect-payment`.
4. **Point D:** Transaction executes in [AccountantController.php](./backend/app/Http/Controllers/Accountant/AccountantController.php):
   - Updates `PaymentRecord` with new amount paid and recalculated balance.
   - Issues official `Receipt` with sequential reference (e.g. `LUM-2026-REC-48291`).
   - Locks receipt digitally against cashier tampering or deletion.
5. **Point E (The 1% Offline Commission Hook):**
   - In [Receipt.php](./backend/app/Models/Receipt.php), the `created` model event fires.
   - `OfflineFeeBillingService::isOfflinePayment($receipt->payment_method)` evaluates to `true`.
   - Calls `OfflineFeeBillingService::recordOfflineCommission($receipt)`.
   - Calculates exact 1.00% Software Owner commission: $\text{Round}(20,000 \times 0.01, 2) = \mathbf{₹200.00}$.
   - Creates/Updates record in `offline_fee_commissions` (`status = 'accrued'`, `billing_month = '2026-11'`).
6. **Point Z:** Bursar cashier desk immediately dispatches a formal WhatsApp confirmation receipt to the Father's registered mobile number.

---

### WORKFLOW E: 1% Offline Processing Fee Accrual & Monthly Platform Billing
1. **Point A:** Multiple offline receipts are issued across the calendar month by the Bursar desk across various classes.
2. **Point B:** Every offline slip adds an entry in `offline_fee_commissions`.
3. **Point C:** At month end, [OfflineFeeBillingService.php](./backend/app/Services/Fees/OfflineFeeBillingService.php) aggregates monthly institution totals:
   $$\text{Total Offline Collected} = \sum \text{offline\_amount}$$
   $$\text{Total Software Owner 1\% Due} = \sum \text{commission\_amount}$$
4. **Point D:** Invoking `generateMonthlyInvoice($schoolId, $month)` creates an official `SubscriptionInvoice` (`invoice_type = 'offline_commission'`).
5. **Point Z:** All constituent `offline_fee_commissions` records are transitioned from `status = 'accrued'` to `status = 'invoiced'`, linked to the invoice ID.

---

### WORKFLOW F: Bursar Gateway Commission Settlement & Software Owner Reconciliation (GAP 5)
1. **Point A:** Bursar navigates to the **Bursar Platform Commission Desk** (`/accountant/platform-commission`). The School Owner maintains executive view-only audit oversight (`/owner/offline-commission`).
2. **Point B:** Bursar reviews monthly accruals:
   - Total offline collections received at campus cashier desk.
   - 1.00% contractual platform fee due to Software Owner.
   - Itemized receipt breakdown and active monthly `SubscriptionInvoice`.
3. **Point C:** Bursar clicks **"Pay Commission via Gateway"**. The system invokes `accountant.platform_commission.initiate`, generating a Razorpay Gateway Order and marking the invoice status as `payment_initiated`.
4. **Point D:** Bursar completes checkout via gateway (Card, NetBanking, UPI).
5. **Point E (Automated Reconcile & Beneficiary Distribution):**
   - Gateway callback triggers `reconcileGatewaySettlement()`.
   - `SubscriptionInvoice` transitions to `paid`, storing `gateway_payment_id` and `renewed_by = bursar_id`.
   - Linked `offline_fee_commissions` transition to `paid`.
   - System evaluates `PlatformCommissionPolicy::getActivePolicy()` and creates immutable `BeneficiaryTransfer` records:
     - If Co-founder active: 50% to Software Owner, 50% to Co-founder.
     - If No Co-founder: 100% to Software Owner.
6. **Point Z:** Software Owner observes reconciled status and beneficiary transfer splits on **Platform Revenue Desk** (`/software-owner/offline-commissions`).

---

### WORKFLOW G: SaaS Subscription Licensing & Tier Renewal
1. **Point A:** School Owner navigates to `/owner/subscription`.
2. **Point B:** Selects renewal duration (1, 3, 6, or 12 months with up to 20% discount).
3. **Point C:** Initiates renewal payment.
4. **Point D:** Software Owner dashboard reflects license renewal and revenue logs.

---

### WORKFLOW H: Financial Reversals, Refunds & Anti-Fraud Escalation (GAP 7, GAP 16)
1. **Point A:** Bursar attempts to reverse an issued receipt due to a student fee adjustment or cashier error.
2. **Point B (Anti-Fraud Sentinel):** Because the receipt was accepted and delivered via WhatsApp, `AccountantController@reversal` blocks unilateral cashier deletion. The receipt is flagged with `reversal_requested = 1` and logged in `fee_audit_logs`.
3. **Point C (Executive Review):** School Owner reviews the escalated reversal request on the Chancellor Console.
4. **Point D (Authorization & Execution):** School Owner invokes `owner.reversals.authorize`. `FinancialReversalService::processReversal()` executes:
   - Original receipt is preserved and marked `reversed`, `is_locked = 1` (never deleted).
   - An immutable `ReceiptReversal` record is inserted with full audit metadata.
   - Student's `PaymentRecord` balance is restored (balance incremented, amt_paid decremented).
   - A negative adjustment record is added to `offline_fee_commissions` to claw back the 1% platform fee.
   - If online payment, linked beneficiary transfers are marked `reversed`.
5. **Point Z:** Financial integrity is preserved under GAAP double-entry standards with zero data destruction.
1. **Point A:** School operates on a SaaS license tier (`starter`, `growth`, `premium`, `mega`, `ultimate`, `enterprise`).
2. **Point B:** School Owner accesses `/owner/subscription` to inspect student capacity and license expiry days left.
3. **Point C:** School Owner selects duration (1, 3, 6, or 12 months with 20% discount).
4. **Point D:** [SubscriptionService.php](./backend/app/Services/SubscriptionService.php) calculates license fee, generates `SubscriptionInvoice` (`invoice_type = 'subscription'`), and records payment.
5. **Point Z:** School's `subscription_expires_at` is extended, audit trail logged in `credential_audit_logs`.

---

## 7. META WHATSAPP CLOUD API BYOK & FATHER-FIRST CONTACT RESOLUTION

### 7.1 Bring Your Own Key (BYOK) Architecture
Every school configures their own official Meta WhatsApp Cloud API credentials via `/owner/whatsapp-settings`:
- **Phone Number ID:** Meta registered WhatsApp phone identity.
- **WABA ID:** WhatsApp Business Account ID.
- **System User Access Token:** Permanent access token with `whatsapp_business_messaging` permissions.
- **Sender Phone Number:** Official displayed support phone.
- **Strict Brand Isolation:** The parameter `{{1}}` in all official templates is permanently assigned to `$school->name`. Templates to parents of "Cambridge International" will **never** display any other school name.

### 7.2 Contact Resolution Priority Pipeline

```mermaid
flowchart TD
    Start["Instalment Published or Receipt Issued"] --> Step1{"Check Father's Mobile Number"}
    Step1 -- "Valid E.164 Number Found" --> SendFather["Dispatch WhatsApp Notice to Father"]
    Step1 -- "Missing or Invalid" --> Step2{"Check Mother's Mobile Number"}
    Step2 -- "Valid E.164 Number Found" --> SendMother["Dispatch WhatsApp Notice to Mother"]
    Step2 -- "Missing or Invalid" --> Step3["Log Entry in fee_notification_exceptions Table"]
    Step3 --> AlertBursar["Flag Exception on Bursar Dashboard for Manual Follow-up"]
```

---

## 8. 4-STAGE AUTOMATED DUNNING ENGINE & DAILY LATE PENALTY SYSTEM

Automated dunning and late fine accrual run unattended via the console command [ProcessDailyPenaltiesAndDunning.php](./backend/app/Console/Commands/ProcessDailyPenaltiesAndDunning.php), scheduled in `app/Console/Kernel.php` to run daily at `00:05` midnight.

### 8.1 Automated Daily Late Fine Accrual
- When an instalment due date passes without full settlement ($\text{Today} > \text{Due Date}$):
  $$\text{Days Overdue} = \text{DateDiff}(\text{Today}, \text{Due Date})$$
  $$\text{Accrued Penalty} = \min(\text{Days Overdue} \times \text{Daily Late Fine}, \text{Max Late Fine Cap})$$
- Default daily late fine is **₹100/day**, customizable per school by the School Owner.
- Penalty is automatically added to `PaymentRecord.late_fee_amount`, balance is recalculated, and total payable increases.

### 8.2 The 4-Stage Notification Schedule

| Stage | Trigger Timing | Recipient Message Intent | Parent Action Directed |
|---|---|---|---|
| **Stage 1 (Day 0)** | On the exact **Due Date** ($\text{DiffDays} = 0$) | Formal notice that school fee is due today. Itemizes ward name, class, instalment, and fee total. | Prompt to open mobile app and pay immediately before penalty begins. |
| **Stage 2 (Day 3)** | **3rd day** after due date ($\text{DiffDays} = 3$) | First overdue warning. Mentions daily late penalty is now accumulating on the student account. | Must open the application to complete settlement. |
| **Stage 3 (Day 7)** | **7th day** after due date ($\text{DiffDays} = 7$) | Second urgent overdue reminder. Shows accumulated late fine and revised total balance. | Directs parent to settle promptly in-app to avoid exam restrictions. |
| **Stage 4 (Day 9)** | **9th day** after due date ($\text{DiffDays} = 9$) | Final institutional default alert. Formal chancellor escalation notice regarding bursary default. | Final warning before academic report card and clearance withholding. |

---

## 9. ACADEMIC, EXAM & ADMINISTRATIVE SUBSYSTEMS

Beyond financial operations, the platform integrates institutional administration:

1. **Academic Moderation Radar (Principal):** Statistical z-score outlier detection identifying inflated or deflated teacher grading across sections. Allows uniform curve scaling.
2. **Annual Promotion Engine (Principal):** Multi-conditional academic rollover evaluating pass-mark thresholds across terms, auto-promoting qualifying scholars to the next class and section.
3. **Gradebook & Attendance (Teacher):** Daily subject attendance tracking and continuous assessment mark recording.
4. **Chancellor Decrees & Emergency Broadcasts (School Owner):** System-wide institutional decrees, grace period authorizations, and emergency broadcast dispatch.
5. **Defaulter Exam Clearance Gating:** School Owner can toggle institutional result withholding, blocking digital report card access for students with unpaid bursary balances.
6. **Library Circulation Desk (Librarian):** ISBN cataloguing, book lending/return tracking, and overdue book fine assessment.

---

## 10. DATABASE SCHEMA DEEP DIVE (FINANCIAL & CORE TABLES)

### 10.1 `fee_components`
Stores individual building blocks of school fees configured by the School Owner.
- `id` (BigInt, PK)
- `school_id` (BigInt, FK `schools.id`)
- `name` (VarChar 100) — e.g. "Tuition Fee", "Lab Fee"
- `code` (VarChar 50) — e.g. "TUI", "LAB"
- `category` (VarChar 50) — e.g. "Academic", "Facility"
- `requirement_type` (Enum: `mandatory`, `conditional`, `optional`)
- `billing_type` (Enum: `recurring`, `annual_one_time`, `admission_only`)
- `default_amount` (Decimal 10,2)
- `is_active` (Boolean)

### 10.2 `class_fee_structures` & `class_fee_structure_items`
Stores class-specific fee blueprints.
- `class_fee_structures`:
  - `id` (BigInt, PK)
  - `school_id` (BigInt, FK `schools.id`)
  - `my_class_id` (BigInt, FK `my_classes.id`)
  - `academic_year` (VarChar 20) — e.g. "2026-2027"
  - `instalments_count` (Integer) — e.g. 4
  - `total_annual_fee` (Decimal 12,2)
  - `term_1_amount` (Decimal 12,2)
  - `subsequent_term_amount` (Decimal 12,2)
  - `status` (Enum: `draft`, `published`, `archived`)
  - `version` (Integer) — Increments on publish
- `class_fee_structure_items`:
  - `id` (BigInt, PK)
  - `class_fee_structure_id` (BigInt, FK)
  - `fee_component_id` (BigInt, FK)
  - `amount` (Decimal 10,2)
  - `requirement_type`, `billing_type`

### 10.3 `fee_structure_instalments`
Stores individual terms generated dynamically from the master structure.
- `id` (BigInt, PK)
- `class_fee_structure_id` (BigInt, FK)
- `instalment_number` (Integer) — 1, 2, 3, etc.
- `name` (VarChar 50) — e.g. "Term 1", "Term 2"
- `total_amount` (Decimal 10,2)
- `is_published` (Boolean) — Managed by Bursar
- `due_date` (Date)
- `grace_period_days` (Integer)
- `daily_late_penalty` (Decimal 8,2)

### 10.4 `offline_fee_commissions`
The financial ledger tracking the Software Owner's 1% platform fee on all counter payments.
- `id` (BigInt, PK)
- `school_id` (BigInt, FK `schools.id`)
- `receipt_id` (BigInt, FK `receipts.id`)
- `payment_record_id` (BigInt, FK `payment_records.id`)
- `receipt_no` (VarChar 100)
- `offline_amount` (Decimal 12,2) — Bill amount collected by Bursar
- `commission_rate` (Decimal 5,2) — Fixed at 1.00%
- `commission_amount` (Decimal 12,2) — Exact 1% platform cut
- `billing_month` (VarChar 7) — e.g. "2026-11"
- `subscription_invoice_id` (BigInt, Nullable, FK `subscription_invoices.id`)
- `status` (Enum: `accrued`, `invoiced`, `paid`)
- `paid_at` (Timestamp, Nullable)

### 10.5 `subscription_invoices`
Consolidated billing table for both SaaS license renewals and monthly 1% offline fee invoices.
- `id` (BigInt, PK)
- `school_id` (BigInt, FK `schools.id`)
- `invoice_number` (VarChar 50, Unique)
- `invoice_type` (Enum: `subscription`, `offline_commission`, `hybrid`)
- `plan` (VarChar 50)
- `amount` (Decimal 12,2)
- `offline_fee_collected` (Decimal 12,2)
- `offline_commission_amount` (Decimal 12,2)
- `currency` (VarChar 10) — "INR"
- `status` (Enum: `pending`, `paid`, `overdue`, `cancelled`)
- `payment_method`, `transaction_ref`, `paid_at`, `billing_period_start`, `billing_period_end`

---

## 11. VERIFICATION, TEST SUITES & PRODUCTION PRE-FLIGHT CHECKLIST

### 11.1 Test Suite Verification & Evidence
The entire codebase was independently audited and executed against live PostgreSQL test transactions across 15 comprehensive feature suites. All 128 feature tests passed with 750 assertions and 0 failures:

```
PHPUnit 12.5.44 by Sebastian Bergmann and contributors.
...............................................................  63 / 128 ( 49%)
............................................................... 126 / 128 ( 98%)
..                                                              128 / 128 (100%)

Time: 00:08.287, Memory: 79.00 MB
OK (128 tests, 750 assertions)
```

**Full 15-Suite Verification Breakdown:**
1. `RoleAuthorizationMatrixTest`: 4 tests, 24 assertions
2. `FeeCalculationExhaustiveTest`: 8 tests, 49 assertions
3. `SchoolFeeStructureAndBursarPublishingTest`: 9 tests, 95 assertions
4. `ParentContactResolutionDeepTest`: 14 tests, 49 assertions
5. `FinancialRefundAndCommissionClawbackTest`: 7 tests, 69 assertions
6. `FinancialReversalAndRefundLifecycleTest`: 3 tests, 26 assertions
7. `OfflineFeeCommissionBillingTest`: 9 tests, 79 assertions
8. `TenantIsolationPenetrationTest`: 15 tests, 36 assertions
9. `CrossTenantExtendedPenetrationTest`: 5 tests, 20 assertions
10. `SystemFraudRemediationTest`: 7 tests, 18 assertions
11. `BackupCryptographyIntegrityTest`: 6 tests, 21 assertions
12. `MetaWhatsAppDeliveryStatusWebhookTest`: 3 tests, 11 assertions
13. `AccountantPanelTest`: 10 tests, 123 assertions
14. `RazorpayRouteMarketplaceSplitTest`: 9 tests, 48 assertions
15. `SoftwareOwnerAndAccountManagerTest`: 19 tests, 82 assertions

1. **[OfflineFeeCommissionBillingTest.php](./backend/tests/Feature/OfflineFeeCommissionBillingTest.php):**
   - Automatically accrues 1% on cash, cheque, and bank deposit counter slips.
   - Bypasses online gateway payments (already split via Razorpay Route).
   - Aggregates monthly institution volume into official `SubscriptionInvoice`.
   - Verifies School Owner ledger view & settlement workflow.
   - Verifies Software Owner multi-school overview, billing triggers, and bank reconciliation.
2. **[SchoolFeeStructureAndBursarPublishingTest.php](./backend/tests/Feature/SchoolFeeStructureAndBursarPublishingTest.php):**
   - School Owner class and fee structure creation authority.
   - Exact mathematical formula execution ($R \times N + A$).
   - Bursar independent instalment publishing with custom due dates.
   - Father-first contact resolution strategy and WhatsApp dispatch.
3. **[WhatsAppMetaByokAndDunningTest.php](./backend/tests/Feature/WhatsAppMetaByokAndDunningTest.php):**
   - Meta Cloud API BYOK verification.
   - Immediate WhatsApp digital receipt slips on payment confirmation.
   - 4-Stage automated dunning schedule (Day 0, Day 3, Day 7, Day 9).
   - Automated daily late penalty accrual.

### 11.2 Complete Production Test Coverage & Empirical Benchmarks
The application has been verified across all 45 automated feature test suites in `backend/tests/Feature/`:
* **Total Feature Test Suites:** 45 suites (100% Green)
* **Total Automated Tests Executed:** 356 tests passed (0 failures, 0 errors)
* **Total Assertions Verified:** 2,229 assertions
* **Load Test Aggregate Rate:** 963.78 requests/second (p50: 2.08 ms, p99: 46.11 ms, 0 5xx errors)
* **Disaster Recovery Verified:** AES-256-GCM AEAD encrypted backup, 12-step drill, RTO 0.65s, RPO 0.00s
* **Asynchronous Jobs Hardened:** `SendWhatsAppNotificationJob` (exponential backoff & dead-letter tracking) and `GenerateMonthlyCommissionInvoicesJob`
* **Defect Elimination:** All nine defects DEF-01 to DEF-09 cataloged and verified resolved in `APPLICATION_WIDE_DEFECT_REGISTER.md`

### 11.3 Production Pre-Flight Checklist
Before moving from staging to live public production:

1. **Meta WhatsApp Business Templates:** Register and submit the following approved template names in Meta Business Manager for each live phone number:
   - `fee_receipt_issued`
   - `fee_instalment_published`
   - `fee_dunning_stage_0`
   - `fee_dunning_stage_3`
   - `fee_dunning_stage_7`
   - `fee_dunning_stage_9`
2. **Production System Crontab:** Add the Laravel schedule worker to the server's crontab (with `withoutOverlapping()` protection built-in):
   ```bash
   * * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
   ```
3. **Queue Supervisor Daemon:** Ensure background queue worker daemon is running with Redis connection to process asynchronous jobs:
   ```bash
   supervisorctl start lumora-worker:*
   ```
4. **Live Razorpay Webhook Configuration:** Enter the live Razorpay webhook secret in the Software Owner settings and register the webhook URL:
   `https://<your-domain>/api/v1/payment/razorpay/webhook`
   with active events: `order.paid`, `payment.captured`.
5. **Production Deployment Runbook & Disaster Recovery:** Follow the exact procedures documented in `PRODUCTION_DEPLOYMENT_RUNBOOK.md` and `DISASTER_RECOVERY_RUNBOOK.md`.
