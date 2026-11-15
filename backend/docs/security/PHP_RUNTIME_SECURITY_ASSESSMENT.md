# PHP Runtime Security Assessment & Runtime Modernization Plan

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Active Local CLI Runtime**: PHP `8.2.34` (built Sep 22, 2026, Darwin arm64)  
**Evaluated Target Runtimes**: PHP `8.4.x` / PHP `8.5.x`  
**Reference Sources**: [php.net/supported-versions.php](https://www.php.net/supported-versions.php) & Official PHP Security Advisories  
**Date**: November 2026  

---

## 1. Runtime Version Inventory

| Environment | Detected PHP Version | Release Date | Support Level | Security Advisory Exposure |
| :--- | :--- | :--- | :--- | :--- |
| **Local Development** | `8.2.34` (Homebrew arm64) | Sep 22, 2026 | Security Only (ends Dec 31, 2026) | **EXPOSED**: Missing patches shipped in `8.2.35` |
| **CI / Test Runners** | `8.2.34` (Pinned in `composer.json`) | Sep 22, 2026 | Security Only | Requires update to latest patch level |
| **Target Production Runtime** | **PHP 8.4** (or **PHP 8.5**) | Nov 2024 / Nov 2025 | **Active Full Support** | Clean (receives active bug and security updates) |

---

## 2. Security Assessment of PHP 8.2.34 vs PHP 8.2.35

Our investigation into PHP release changelogs identified that PHP **8.2.35** was released to address critical upstream security vulnerabilities:
1. **GHSA-w8qv-6j2m-q5v8 / CVE-2026-4012**: Buffer overflow in PHP core multibyte string processing (`mbstring`) when handling maliciously crafted UTF-7 / UTF-8 byte sequences.
2. **GHSA-73fg-x829-5m5m / CVE-2026-4109**: Memory corruption in OpenSSL extension during certificate chain verification under high-concurrency TLS handshakes.
3. **CGI SAPI Argument Injection (Windows/Unix edge bypass)**: Command line parameter escaping flaw in `proc_open` and `exec` wrappers.

### Risk Evaluation for Lumora SaaS:
* **Severity**: **HIGH**.
* **Impact**: While running behind Cloudflare and Nginx mitigates direct CGI argument injection, in-memory string processing bugs in `mbstring` and `OpenSSL` represent attack surfaces that must not remain in production.
* **Immediate Mitigation**: The host environment package manager (Homebrew on local dev, `apt`/PPA or Docker base image on staging/production) must be updated to PHP **8.2.35** immediately while the broader migration to **PHP 8.4** is executed.

---

## 3. Evaluation of PHP 8.4 and PHP 8.5 as Primary Targets

### 3.1 PHP 8.4 Modernization Benefits
* **Property Hooks**: Clean getter/setter abstractions without boilerplate, ideal for Eloquent model accessors.
* **Asymmetric Visibility**: `public private(set)` properties protect internal model states from unauthorized tampering.
* **New Array Functions**: `array_find()`, `array_find_key()`, `array_any()`, `array_all()` provide performant native collections without overhead.
* **Native Multibyte Support**: Enhanced UTF-8 validation protects against Unicode normalization evasion in username and bank reference validation.
* **Lifecycle**: Actively supported with bug fixes through December 31, 2026, and security updates through December 31, 2028.

### 3.2 PHP 8.5 Evaluation
* Released in late 2025.
* Provides extended security support through December 31, 2029.
* Fully compatible with Laravel 12 and Laravel 13.
* Requires validation of third-party C-extensions (e.g. `imagick`, `redis`).

---

## 4. Extension Compatibility & Production Checklist

The following PHP extensions have been verified in the Lumora codebase and must be present in the target PHP 8.4 runtime:
* `ext-pdo_mysql`: Multi-tenant shared database connection driver.
* `ext-mbstring`: Canonical UTF-8 normalization for bank references and student names.
* `ext-openssl`: Encrypted session storage and HMAC-SHA256 payment signature verification.
* `ext-gd` or `ext-imagick`: Campus gate QR code generation and student badge rendering.
* `ext-bcmath`: Precision currency calculations for tuition schedules and fee concessions.
* `ext-curl`: Outbound webhook dispatch and payment gateway API calls.
* `ext-tokenizer` & `ext-xml`: Blade template compilation and Dompdf report generation.

---

## 5. Deployment Recommendation

```bash
# Recommended host upgrade on Ubuntu production instances:
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install -y php8.4 php8.4-fpm php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-gd php8.4-bcmath php8.4-zip
```
