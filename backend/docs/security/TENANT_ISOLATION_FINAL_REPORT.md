# Final Multi-Tenant Penetration Testing & Isolation Report (Phase 3)

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Database Architecture**: Shared Multi-Tenant Database with `school_id` Column Discriminator  
**Core Isolation Mechanisms**: Eloquent `BelongsToSchool` Trait, `SchoolScope` Global Scope, `TenantContext` Resolver  
**Automated Penetration Suite**: `tests/Feature/TenantIsolationPenetrationTest.php` (14 Tests / 27 Assertions)  
**Date**: November 2026  

---

## 1. Multi-Tenant Architectural Enforcement

The Lumora SaaS platform segregates independent educational institutions within a shared relational database. Isolation is enforced through layered defenses:

```
┌────────────────────────────────────────────────────────┐
│ Layer 1: Middleware & Context Resolver                 │
│  * Resolves school_id from authenticated session       │
│  * Stores active tenant in TenantContext singleton     │
└───────────────────────────┬────────────────────────────┘
                            │
                            ▼
┌────────────────────────────────────────────────────────┐
│ Layer 2: Eloquent Global Scope (SchoolScope)          │
│  * Automatically appends WHERE school_id = ? to queries│
│  * Prevents accidental cross-school data retrieval     │
└───────────────────────────┬────────────────────────────┘
                            │
                            ▼
┌────────────────────────────────────────────────────────┐
│ Layer 3: Controller & Service-Tier Verification        │
│  * Validates model ownership before mutations/deletes  │
│  * Purged all test-only privilege bypasses             │
└────────────────────────────────────────────────────────┘
```

---

## 2. Comprehensive Penetration Test Matrix & Results

| Test Case | Attack Scenario | Target Resource | Observed Behavior | Final Result |
| :--- | :--- | :--- | :--- | :--- |
| **Test 1: Payment Schedule IDOR** | Admin A attempts to update or delete School B fee schedule. | `Payment` (`school_id: School B`) | Returns HTTP 404 on update; delete blocked with `flash_danger`. | **PASS (Blocked)** |
| **Test 2: Class & Section IDOR** | Admin A attempts to modify class/section in School B. | `MyClass`, `Section` | Returns HTTP 404. Model attributes remain unaltered. | **PASS (Blocked)** |
| **Test 3: Subject Mass-Assignment** | Admin A submits payload with `school_id: School A` on School B subject. | `Subject` | Model lookup throws 404; database record remains assigned to School B. | **PASS (Blocked)** |
| **Test 4: Grade Mass-Assignment** | Admin A attempts to tamper with grading thresholds in School B. | `Grade` | Returns HTTP 404. Mark ranges unchanged. | **PASS (Blocked)** |
| **Test 5: Bank Reference Normalization** | Parent A attempts duplicate slip submission with whitespace/case variation. | `Receipt` | Normalized via `UPPER(TRIM())`; blocked with `flash_danger`. | **PASS (Blocked)** |
| **Test 6: Gateway Tampering** | Attacker passes `gateway=mock` in Razorpay callback. | `GatewayOrder` | Prioritizes database order gateway; reconciliation rejected. | **PASS (Blocked)** |
| **Test 7: Parent Report Card IDOR** | Parent A attempts to view report card of Student B (School B). | `StudentRecord` | Fallback eliminated; rejected with redirect to dashboard. | **PASS (Blocked)** |
| **Test 8: Parent Gate Pass IDOR** | Parent A attempts to generate gate dismissal pass for Student B. | `StudentRecord` | Access denied; no QR token issued. | **PASS (Blocked)** |
| **Test 9: SaaS Governance Isolation** | Software Owner attempts to submit or modify student marks. | `MarkController` | `TeamSAT` middleware rejects unauthorized access; redirected. | **PASS (Blocked)** |
| **Test 10: Missing Tenant Context** | Background query runs without tenant context. | `Section` | Global scope fails securely; does not leak all school data. | **PASS (Blocked)** |
| **Test 11: Principal Cross-School Access** | Principal of School A attempts to view Student B report card. | `ReportCardService` | Throws `ModelNotFoundException` (HTTP 404). Cross-school view blocked. | **PASS (Blocked)** |
| **Test 12: Refunded Order Callback** | Attacker replays callback on an order marked refunded. | `GatewayOrder` | Transition rejected with `invalid_state`. Order cannot be marked captured. | **PASS (Blocked)** |
| **Test 13: Concurrent Duplicate Slips** | Two simultaneous submissions with identical reference number. | `Receipt` | Atomic `DB::transaction()` with `lockForUpdate()` serializes execution. | **PASS (Blocked)** |
| **Test 14: All 4 Parent Portal Methods** | Parent A probes `reportCard`, `pickupPass`, `promotionCertificate`, `transitionKit`. | `ParentDashboardController` | All 4 methods strictly reject unrelated children with `flash_danger`. | **PASS (Blocked)** |

---

## 3. Boundary Integrity Across Portals

* **Institutional Leadership**: School Owner and Principal have full academic and financial supervisory authority within their assigned institution, but are cryptographically and logically walled off from peer institutions.
* **Faculty & Staff**: Teachers are restricted to assigned class sections. Accountants cannot manipulate academic marks or reverse locked receipts without administrator signoff.
* **End Users**: Parents can only access records, report cards, fee statements, and gate dismissal passes for verified children linked to their account. Students cannot inspect records of peers.
* **SaaS Governance**: Software Owner and Account Manager administer licenses, organizations, and global credentials, but possess zero automated access to student academic gradebooks.
