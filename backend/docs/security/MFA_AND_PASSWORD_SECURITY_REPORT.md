# Privileged MFA & Breached Password Security Report
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `MFA_AND_PASSWORD_SECURITY_REPORT`  
**Date:** November 2026  
**Auditor:** Principal Identity & Access Security Architect  
**Standards:** RFC 6238 (TOTP) | NIST SP 800-63B Section 5.1.1.2 | HaveIBeenPwned API v3  

---

## 1. Executive Summary

This report establishes the implementation and architectural deployment plan for Multi-Factor Authentication (MFA) and breached-password detection (HIBP k-anonymity protocol). These controls directly close the two authentication-related ASVS Level 2 requirements (V6.6.1 and V6.2.1) previously marked as partially verified.

---

## 2. Multi-Factor Authentication Architecture (`TwoFactorAuthService`)

### 2.1. Cryptographic Principles & RFC 6238 TOTP
* **Algorithm:** HMAC-SHA1 calculated over 30-second time steps.
* **Secret Storage:** 16-character Base32 cryptographically secure secret (`TwoFactorAuthService::generateSecret()`).
* **URI Format:** Compatible with Google Authenticator, Microsoft Authenticator, and 1Password (`otpauth://totp/...`).
* **Time Drift Tolerance:** ±1 step (30 seconds before and after, providing a 90-second total validation window).

### 2.2. Replay Prevention & Anti-Brute Force
* **Replay Protection:** To prevent replay attacks within the 90-second window, validated codes are cached with a 120-second TTL:
  ```php
  $cacheKey = "mfa_used_{$userId}_{$code}";
  if (Cache::has($cacheKey)) {
      return false; // Replay attempt blocked
  }
  Cache::put($cacheKey, true, 120);
  ```
* **Rate Limiting:** Enforces 5 failed attempts per minute throttling via Laravel rate limiting.

### 2.3. Hashed One-Time Recovery Codes
* **Generation:** 8 random 10-character codes (`XXXXX-XXXXX`).
* **Secure Storage:** Recovery codes are hashed with `Hash::make()` (`bcrypt`) before being stored in the database. Plaintext codes are displayed to the user once during enrollment and never stored in cleartext.
* **Single-Use Invalidation:** Upon successful verification, the consumed code is removed from the user's active hashed code list (`TwoFactorAuthService::verifyAndConsumeRecoveryCode()`). Reused codes are immediately rejected.

---

## 3. Breached Password Protection (`PwnedPasswordService`)

### 3.1. k-Anonymity Range Protocol (HaveIBeenPwned API v3)
To verify whether a user's chosen password has appeared in a known data breach without compromising user privacy:
1. The plaintext password is SHA-1 hashed locally.
2. The hash is split into:
   * **Prefix:** First 5 characters (e.g., `5BAA6`).
   * **Suffix:** Remaining 35 characters (e.g., `1E4C9B93F3F0682250B6CF8331B7EE68FD8`).
3. Only the 5-character prefix is sent over HTTPS to `https://api.pwnedpasswords.com/range/{prefix}`.
4. The remote API returns approximately 500-1000 matching hash suffixes with breach counts.
5. The application compares the remaining 35-character suffix locally.

```mermaid
sequenceDiagram
    autonumber
    actor User as User / Admin
    participant App as Lumora Application
    participant HIBP as HaveIBeenPwned API v3
    User->>App: Submits password during reset/change
    App->>App: Computes SHA-1 hash locally
    App->>HIBP: GET /range/{5-char-prefix} (k-Anonymity)
    HIBP-->>App: Returns list of suffixes & counts
    App->>App: Local suffix comparison
    alt Suffix Found in Breach List
        App-->>User: Rejects password: "Password appeared in a data breach"
    else Suffix Not Found
        App-->>User: Accepts password & completes update
    end
```

### 3.2. Privacy & Availability Safeguards
* **Zero Plaintext Transmission:** The plaintext password never leaves the server memory.
* **Zero Logging:** Passwords and SHA-1 hashes are excluded from log context.
* **Fail-Safe Availability (No DoS Dependency):** If the HIBP API times out (2.0s limit) or returns a 5xx error, the service fails open with `'status' => 'service_unavailable'`. This prevents an external network outage from denying login or password recovery to legitimate institutional staff.

---

## 4. Institutional Rollout & Cadre MFA Policy

To balance maximum security with operational usability across diverse school environments:

| Cadre / Role | Privilege Level | MFA Policy | Recovery Procedure |
|---|---|---|---|
| **Software Owner** | SaaS Super Governance | **MANDATORY** | Pre-generated hardware recovery codes + secondary SaaS Owner approval |
| **Account Manager** | SaaS Operations | **MANDATORY** | Software Owner verification required for MFA reset |
| **School Owner** | Institution Governance | **MANDATORY** | Two School Board signatories + Account Manager verification |
| **Principal** | Academic Executive | **MANDATORY** | School Owner authorization required for reset |
| **Accountant** | Financial Clearance | **MANDATORY** | Principal & School Owner audit authorization |
| **Teacher** | Academic Staff | **OPTIONAL (Recommended)** | Self-service recovery code or Principal reset |
| **Student / Parent** | Public Consumers | **OPTIONAL** | Self-service password + SMS/WhatsApp recovery |

---

## 5. Automated Test Evidence

Automated verification tests implemented in [`tests/Feature/MfaAndSecurityRemediationTest.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/tests/Feature/MfaAndSecurityRemediationTest.php):
* `test_totp_generation_and_valid_verification` (**PASS**)
* `test_totp_rejects_invalid_and_out_of_window_codes` (**PASS**)
* `test_totp_replay_protection` (**PASS**)
* `test_recovery_codes_hashed_storage_and_single_use` (**PASS**)
* `test_pwned_password_service_k_anonymity_detection` (**PASS**)
* `test_pwned_password_service_fail_safe_on_timeout` (**PASS**)
