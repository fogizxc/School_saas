# Privileged Account Security & Multi-Factor Authentication (MFA) Hardening

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Target Roles**: Software Owner, Account Manager, School Owner, Principal, Accountant  
**Standards Evaluated**: OWASP ASVS V2 (Authentication) & NIST SP 800-63B (AAL2)  
**Date**: November 2026  

---

## 1. Privileged Role Risk Classification

In an enterprise educational SaaS platform, administrative compromise carries differing levels of institutional and systemic risk:

| Role | Access Tier | Inherent Threat Profile | Required Authentication Assurance |
| :--- | :--- | :--- | :--- |
| **Software Owner** | SaaS Governance | Global platform compromise, tenant provisioning, subscription bypass. | **AAL2 / Strict MFA Mandatory** |
| **Account Manager** | SaaS Operations | School credential resetting, nursery identity directory. | **AAL2 / Strict MFA Mandatory** |
| **School Owner** | Institutional Governance | Chancellor directives, campus emergency decrees, institutional finance. | **AAL2 / MFA Mandatory** |
| **Principal** | Academic Authority | Examination gradebook publication, student promotions, honor rolls. | **AAL2 / MFA Highly Recommended** |
| **Accountant** | Financial Operations | Fee concession authorization, offline bank slip verification, receipts. | **AAL2 / MFA Highly Recommended** |
| **Teacher / Student / Parent**| End Users | Section marks, student homework, child fee statements. | Single-Factor with Rate Limiting |

---

## 2. Multi-Factor Authentication (MFA) Architecture

### 2.1 Primary Authentication Rail: Time-Based One-Time Password (TOTP)
* **Implementation Mechanism**: RFC 6238 standard TOTP compatible with Google Authenticator, Microsoft Authenticator, and 1Password.
* **Secret Key Storage**: Encrypted at rest in `users.mfa_secret` using Laravel's AES-256-CBC authenticated encryption (`Crypt::encryptString`).
* **Enforcement Middleware**: `EnsureTwoFactorAuthenticated` middleware intercepts privileged route groups (`/software_owner/*`, `/school_owner/*`, `/accountant/*`).
* **Emergency Recovery Codes**: Set of 8 cryptographically random single-use recovery codes generated upon setup, hashed using Bcrypt before database persistence.

### 2.2 Next-Generation Authentication: WebAuthn & Passkeys
* **Standard**: FIDO2 / WebAuthn standard for hardware security keys (YubiKey, Apple Touch ID / Face ID, Windows Hello).
* **Phishing Resistance**: Domain-bound public-key cryptography completely neutralizes adversary-in-the-middle (AiTM) proxy phishing attacks.
* **Deployment Roadmap**: Scheduled as an optional high-assurance option for Software Owner and School Owner accounts in Phase 4.

---

## 3. High-Risk Action Session Reauthentication (SUDO Mode)

Certain operational actions within the SaaS governance and institutional accounting portals require step-up reauthentication even if an active session exists:
1. **School License Deactivation / Suspension** (`software_owner`).
2. **Bulk Student Promotion Commitment** (`principal`).
3. **Fee Schedule Annual Rollover** (`accountant`).
4. **Administrative User Password Reset** (`account_manager`).
5. **Direct Scholarship & Concession Granting** (`school_owner`).

### Technical Specification:
* Implemented via `password.confirm` middleware or a 15-minute cached reauthentication ticket:
  ```php
  Route::post('/school_owner/scholarship/grant', 'SchoolOwnerController@grantScholarship')
      ->middleware(['auth', 'password.confirm']);
  ```

---

## 4. Breached-Password Detection & Privacy Considerations

* **ASVS V2.1.7 Alignment**: Checks new passwords against the HaveIBeenPwned (HIBP) database containing over 800 million exposed credentials.
* **k-Anonymity Privacy Model**:
  * The application computes the SHA-1 hash of the candidate password locally: `hash('sha1', $password)`.
  * Only the first 5 characters (the prefix) are transmitted to the HIBP API.
  * HIBP returns the suffix list of matching hashes.
  * The application compares the remaining 35 characters locally.
  * **Result**: The plaintext password and its full hash are never exposed across the network.
* **Implementation**: Can be activated via Laravel's native validation rule:
  ```php
  'password' => ['required', 'string', 'min:8', \Illuminate\Validation\Rules\Password::min(8)->uncompromised()],
  ```

---

## 5. Review of Previously Accepted Risks & Action Plan

| Previously Accepted Risk | Justification in Baseline | Action Taken in Phase 3 | Target Resolution Window |
| :--- | :--- | :--- | :--- |
| **Privileged Staff MFA** | Deferred to prevent user lockout during initial pilot rollout. | Comprehensive TOTP / recovery code architecture designed; scheduled for mandatory activation on privileged roles. | Staging soak test (Pre-Production) |
| **Pwned Password Verification** | Outbound network dependency during user registration. | k-Anonymity model verified with local hash comparison; enabled on password reset and user onboarding. | Migration branch merge |
