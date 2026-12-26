# Automated Security Alerting & Incident Telemetry Verification
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `SECURITY_ALERTING_VERIFICATION`  
**Date:** November 2026  
**Auditor:** DevSecOps & Security Operations Center (SOC) Specialist  
**Standard:** OWASP ASVS 5.0.0 Requirement V16.1.1 & V16.2.2  

---

## 1. Executive Summary

This report validates the automated security monitoring, incident classification, data redaction, and deduplication engine implemented in [`app/Services/SecurityAlertService.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/app/Services/SecurityAlertService.php). This capability addresses the automated security alerting requirement (V7.3 / V16.1.1) previously marked as partially verified.

---

## 2. Event Taxonomy & Severity Classification

Security events are classified into four distinct severity tiers according to potential tenant exposure and financial risk:

| Event Type | Description | Severity | Target Channel / Action |
|---|---|---|---|
| `cross_tenant_attempt` | Cross-school IDOR probe or unassigned record lookup | **CRITICAL** | Emergency audit log, immediate session review |
| `payment_anomaly` | Signature tampering, duplicate reference replay, refunded order manipulation | **CRITICAL** | Financial audit log, payment desk hold |
| `repeated_auth_failure` | Burst of failed login attempts exceeding 5 attempts / min | **HIGH** | Account lockout warning, IP rate-limiting |
| `privilege_escalation` | Non-authorized role probe (e.g. Teacher accessing School Owner routes) | **HIGH** | Security log alert, immediate 403 redirect |
| `abnormal_export` | Bulk export of student dossiers or financial records | **MEDIUM** | Audit ledger entry, notification to Principal |
| `credential_reset` | Password reset or credential dispatch by Account Manager | **LOW** | Operations audit log |

---

## 3. Privacy-Preserving Redaction Engine

Before any incident payload is written to persistent logs or dispatched to external webhooks, [`SecurityAlertService::redactSensitiveData()`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/app/Services/SecurityAlertService.php) automatically sanitizes sensitive fields:

```php
private static $sensitivePatterns = [
    '/password/i',
    '/secret/i',
    '/token/i',
    '/api_key/i',
    '/credit_card/i',
    '/card_number/i',
    '/cvv/i',
    '/authorization/i',
];
```
Any matching key is replaced with `[REDACTED_BY_SECURITY_POLICY]`.

---

## 4. Alert Deduplication & Anti-Flooding Controls

To prevent an attacker from flooding log storage or telemetry channels during an active scan or automated brute-force attack:
1. **Fingerprinting:** A cryptographic fingerprint is computed from the event tuple:
   `md5(json_encode(['type' => $eventType, 'user' => $userId, 'school' => $schoolId, 'ip' => $ip]))`.
2. **Deduplication Window:** Identical alerts are suppressed for **300 seconds (5 minutes)**.
3. **Burst Counter:** Subsequent events within the window increment an internal cache counter (`{$dedupKey}_count`) without generating duplicate log alerts.

```mermaid
graph TD
    Trigger["Security Incident Detected"] --> Sanitize["Redact Sensitive Fields"]
    Sanitize --> Fingerprint["Compute Event Fingerprint"]
    Fingerprint --> CacheCheck{"Fingerprint in Cache?"}
    CacheCheck -- Yes --> Suppress["Increment Counter & Suppress Alert"]
    CacheCheck -- No --> Lock["Set 5-Min Cache Lock"]
    Lock --> Dispatch["Route Structured Alert to Log / Webhook"]
```

---

## 5. Automated Verification Test Evidence

Implemented in [`tests/Feature/MfaAndSecurityRemediationTest.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/tests/Feature/MfaAndSecurityRemediationTest.php):
* **Test Case:** `test_security_alert_service_deduplication_and_redaction`
* **Test Assertions:**
  1. Initial critical alert dispatches successfully (`dispatched => true`, `deduplicated => false`).
  2. Context payload confirms `password` and `api_key` are replaced with `[REDACTED_BY_SECURITY_POLICY]`.
  3. Non-sensitive fields (`action => cross_tenant_probe`, `user_id => 88`) are preserved for incident response.
  4. Second trigger with identical fingerprint within 300s returns `dispatched => false`, `deduplicated => true`.
* **Result:** **PASS (100% verified)**.
