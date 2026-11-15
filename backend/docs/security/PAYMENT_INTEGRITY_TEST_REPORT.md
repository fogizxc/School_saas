# Payment Integrity & Fraud Prevention Test Report

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Payment Integrations**: Stripe, Razorpay, Paystack, Mock Gateway (Development Only), Offline Bank Transfer Verification  
**Evaluation Scope**: Gateway Parameter Tampering, Production Mock Rejection, Bank-Slip Reference Replay, Webhook Verification, Receipt Immutability  
**Date**: November 2026  

---

## 1. Overview of Payment Architecture

The Lumora financial subsystem supports two payment rails:
1. **Online Payment Gateways**: Managed via `App\Services\GatewayPaymentService` and `App\Http\Controllers\SupportTeam\GatewayController`.
   * Orders are initialized as records in `gateway_orders` with status `pending`.
   * Payment confirmation occurs either via browser callback or server-to-server webhook.
   * Gateways supported: `stripe`, `razorpay`, `paystack`, and a developer `mock` gateway.
2. **Offline Bank Slip Submissions**: Managed via `ParentDashboardController` and `StudentDashboardController`.
   * Parents and students upload bank deposit counterfoils or wire transfer receipts with bank reference numbers.
   * Institutional accountants verify and approve submissions before balances are cleared.

---

## 2. In-Depth Vulnerability Analysis & Hardening

### 2.1 Mock Payment Gateway Production Acceptance
* **Vulnerability Description**:
  Development teams frequently introduce mock payment gateways for automated testing or demo workflows. If these gateways remain accessible in production, attackers can forge successful payment callbacks and bypass payment collection completely.
* **Independent Investigation**:
  In `GatewayPaymentService::verifySignature()`:
  ```php
  if ($gateway === 'mock') {
      if (app()->environment('production') || config('app.env') === 'production') {
          return false; // Strictly rejected in production
      }
      return $signature === 'mock_valid_signature';
  }
  ```
  While the check rejected `mock` under `production`, a flaw existed in `GatewayController::callback()` where the gateway string was extracted from the user's HTTP request (`$request->get('gateway')`) instead of the database order.
* **Remediation**:
  `GatewayPaymentService::verifyAndReconcile()` now rejects any untrusted request gateway parameter and forces verification against `$order->gateway`. If the database order was registered under Razorpay, only a valid Razorpay HMAC signature will mark the order paid.
* **Verification**:
  Verified by `TenantIsolationPenetrationTest::test_gateway_parameter_tampering_cannot_override_database_order_gateway`.

---

### 2.2 Bank-Slip Reference Replay Fraud
* **Vulnerability Description**:
  Offline bank transfers are prone to duplicate reference replay attacks, where a customer reuses a legitimate payment reference across multiple terms, students, or schools.
* **Weakness Discovered in Phase 2**:
  The Phase 1 fix introduced an exact equality query on `transaction_reference`. However:
  * An attacker could submit `"HDFC-12345"`, followed by `"  HDFC-12345  "` or `"hdfc-12345"`.
  * In case-sensitive or un-trimmed database setups, multiple records were created for the same physical bank transaction.
* **Remediation**:
  Implemented input normalization and case-insensitive SQL matching:
  ```php
  $normalizedRef = strtoupper(trim($request->transaction_reference));
  $duplicate = PaymentRecord::whereRaw('UPPER(TRIM(transaction_reference)) = ?', [$normalizedRef])->exists();
  if ($duplicate) {
      return back()->with('flash_danger', 'DUPLICATE TRANSACTION REFERENCE: This bank slip has already been recorded.');
  }
  ```
* **Verification**:
  Verified by `TenantIsolationPenetrationTest::test_offline_payment_reference_normalization_blocks_evasion`.

---

### 2.3 Receipt Immutability & Concurrency Protection
* **Vulnerability Description**:
  Corrupt school staff or compromised accountant accounts could attempt to delete or alter locked receipts to conceal fee misappropriation.
* **Investigation**:
  * Inspected `App\Models\Receipt` and `App\Traits\SuperAdminDeleteOnly`.
  * The trait overrides the `delete()` method on financial models:
    ```php
    public function delete()
    {
        if ($this->locked && !Qs::userIsSuperAdmin()) {
            throw new \Exception('Locked receipts cannot be deleted by non-super-administrators.');
        }
        return parent::delete();
    }
    ```
  * Once a receipt is finalized, only the platform `super_admin` can authorize a deletion, preserving audit trail integrity for accounting compliance.
* **Verification**:
  Verified by `SystemFraudRemediationTest::test_reset_record_cannot_hard_delete_locked_receipts`.

---

## 3. Webhook Security & Signature Validation

| Payment Gateway | Verification Method | Shared Secret Location | Fail-Safe Behavior |
|-----------------|---------------------|------------------------|--------------------|
| **Razorpay** | HMAC-SHA256 of `order_id . '|' . payment_id` | `env('RAZORPAY_KEY_SECRET')` | Returns HTTP 400 on signature mismatch |
| **Paystack** | HMAC-SHA512 of raw request body | `env('PAYSTACK_SECRET_KEY')` | Drops unauthenticated webhooks |
| **Stripe** | Stripe SDK `Webhook::constructEvent` with timestamp check | `env('STRIPE_WEBHOOK_SECRET')` | Rejects replay attacks and invalid signatures |
| **Mock** | Gated to non-production environments | Fixed test signature | Permanently rejected if `APP_ENV=production` |

---

## 4. Payment Test Suite Execution Results

All dedicated payment integrity tests pass with 100% success rate:
* `TenantIsolationPenetrationTest::test_cross_school_payment_schedule_idor_is_blocked` — **PASS**
* `TenantIsolationPenetrationTest::test_offline_payment_reference_normalization_blocks_evasion` — **PASS**
* `TenantIsolationPenetrationTest::test_gateway_parameter_tampering_cannot_override_database_order_gateway` — **PASS**
* `SystemFraudRemediationTest::test_reset_record_cannot_hard_delete_locked_receipts` — **PASS**
* `SystemFraudRemediationTest::test_pay_now_locks_receipt_and_dispatches_whats_app` — **PASS**
* `SystemFraudRemediationTest::test_duplicate_bank_slip_reference_blocked` — **PASS**
