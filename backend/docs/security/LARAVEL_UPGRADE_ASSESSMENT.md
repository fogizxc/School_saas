# Laravel 8 End-of-Life Investigation & Enterprise Migration Roadmap

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Current Framework Version**: Laravel `v8.83.29`  
**Current PHP Runtime**: PHP `8.2.34` (macOS arm64 / Darwin 24.3.0)  
**Target LTS Version**: Laravel `11.x` (or `12.x` upon production availability)  
**Target PHP Runtime**: PHP `8.2` / `8.3`  
**Date**: November 2026  

---

## 1. Executive Summary & Lifecycle Realities

Laravel 8 was released on September 8, 2020. In accordance with the official Laravel release schedule:
* **Bug Fix Support Ended**: July 26, 2022.
* **Security Fix Support Ended**: **January 24, 2023** (~3.8 years before current date).

While the application runs stably on PHP 8.2 and passes 100% of its test suite (206/206 tests), **running an end-of-life framework in production represents an unresolved enterprise supply-chain risk**. Any newly discovered vulnerability in Laravel 8 core will never receive an official upstream patch.

Furthermore, `composer audit` reports active security advisories in underlying Symfony 5.4 packages bundled with Laravel 8:
* `CVE-2024-50340`: Command injection in `symfony/process` on Windows.
* `CVE-2024-50341`: ReDoS in `symfony/http-foundation` header handling.
* `CVE-2024-50342`: Content-Type bypass in `symfony/mime`.
* `CVE-2024-51736` / `CVE-2024-51737`: Header injection and request smuggling in HTTP kernel.
* `CVE-2024-51996`: ReDoS in `symfony/routing`.

---

## 2. Dependency Audit & Package Compatibility Matrix

An inventory of `composer.json` and `composer.lock` dependencies was performed:

| Package | Current Version | Status | Upgrade Path / Target | Breaking Changes / Migration Action |
|---------|-----------------|--------|----------------------|-------------------------------------|
| `laravel/framework` | `^8.83` | **END-OF-LIFE** | `^11.0` / `^12.0` | Router, Middleware, Exception Handler changes. |
| `fideloper/proxy` | `^4.4` | **ABANDONED** | Core `TrustProxies` | Replaced by Laravel core `Illuminate\Http\Middleware\TrustProxies`. |
| `fruitcake/laravel-cors` | `^2.0` | **ABANDONED** | Core CORS | Replaced by Laravel core `Illuminate\Http\Middleware\HandleCors`. |
| `swiftmailer/swiftmailer` | `^6.3` | **ABANDONED** | Symfony Mailer | Replaced by `symfony/mailer` in Laravel 9+. |
| `laravel/tinker` | `^2.5` | Compatible | `^2.9` | Minor version bump. |
| `laravel/ui` | `^3.4` | Compatible | `^4.0` | Minor auth scaffold bump. |
| `paystack/paystack` | `dev-master` | Review Needed | Dedicated SDK / HTTP | Verify PHP 8.2+ compatibility. |
| `razorpay/razorpay` | `2.*` | Compatible | `2.9.*` | Verified compatible with PHP 8.2+. |
| `stripe/stripe-php` | `^10.0` | Compatible | `^13.0` | Standard SDK bump. |
| `barryvdh/laravel-dompdf` | `^0.9.0` | Requires Upgrade | `^2.1` | PHP 8.2+ compatibility requires v2.x. |
| `maatwebsite/excel` | `^3.1` | Compatible | `^3.1.55+` | Compatible with PhpSpreadsheet 1.28+. |
| `intervention/image` | `^2.7` | Upgrade Recommended | `^3.0` | Architecture changed to driver-based pipeline. |
| `spatie/laravel-permission`| `^5.5` | Requires Upgrade | `^6.0` | Laravel 10/11 compatibility requires v6.x. |

---

## 3. Recommended Framework Migration Roadmap

Upgrading across 3 major framework versions (`Laravel 8 -> 9 -> 10 -> 11`) must be executed as a **staged, phased migration in an isolated branch**, rather than an in-place big-bang upgrade.

### Phase 1: Laravel 8 to Laravel 9 (Foundation Modernization)
* **PHP Prerequisite**: PHP 8.0+ (Current runtime PHP 8.2 satisfies this).
* **Key Breaking Changes**:
  * Replace `SwiftMailer` with `Symfony Mailer` in `config/mail.php`.
  * Replace `fideloper/proxy` with `Illuminate\Http\Middleware\TrustProxies`.
  * Replace `fruitcake/laravel-cors` with native `HandleCors`.
  * Upgrade `spatie/laravel-permission` and `barryvdh/laravel-dompdf`.
* **Estimated Effort**: 3 Engineering Days.

### Phase 2: Laravel 9 to Laravel 10 (Typehints & Process Abstraction)
* **PHP Prerequisite**: PHP 8.1+.
* **Key Breaking Changes**:
  * Native return types added to all framework methods (requires updating custom Casts, Middleware, Service Providers).
  * Upgrading `phpunit/phpunit` from v9 to v10.
  * Update `Illuminate\Support\Facades\Process` for shell interactions.
* **Estimated Effort**: 4 Engineering Days.

### Phase 3: Laravel 10 to Laravel 11 (Streamlined Architecture & Final Modernization)
* **PHP Prerequisite**: PHP 8.2+ (Targeting PHP 8.2 / 8.3).
* **Key Breaking Changes**:
  * Streamlined configuration (`bootstrap/app.php` replaces `app/Http/Kernel.php` and `app/Console/Kernel.php`).
  * Removal of default boilerplate middleware classes into framework defaults.
  * Model cast definitions migrate from `$casts` property to `casts()` method.
  * SQLite 3.35.0+ prerequisite.
* **Estimated Effort**: 5 Engineering Days.

---

## 4. Rollback & Staging Validation Plan

1. **Branch Isolation**: All migration work must occur on `chore/laravel-11-upgrade`.
2. **Database Schema Parity**: Migrations must be validated against both SQLite (test suite) and MySQL 8.0 (staging/production target).
3. **Automated Test Sentinel**: The complete test suite (206 tests) must pass with 0 failures at the conclusion of each phase.
4. **Staging Canary Deployment**: Deploy the migrated release to a controlled staging domain behind Cloudflare with real database clones for 7 days before production switchover.
