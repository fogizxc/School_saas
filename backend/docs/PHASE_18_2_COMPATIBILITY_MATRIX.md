# Inspired Academy / Lumora — Phase 18.2 Dependency & Framework Compatibility Matrix

**Document Reference:** `backend/docs/PHASE_18_2_COMPATIBILITY_MATRIX.md`  
**Phase:** 18.2 Enterprise Laravel 13 Modernization & PHP 8.5 Migration  
**Active Baseline:** Laravel 8.83.29 on PHP 8.2.34  
**Target Architecture:** Laravel 13.x on PHP 8.5.12  
**Audit Date:** November 2026  

---

## 1. Sequential Upgrade Checkpoints & Requirements Overview

| Checkpoint | Target Framework | Required PHP | Key Breaking Changes & Deprecations | Testing Framework |
| :---: | :---: | :---: | :--- | :---: |
| **Baseline** | Laravel 8.83.29 | PHP 7.3 - 8.2 | Active baseline state | PHPUnit 9.6.38 |
| **Checkpoint 1** | Laravel 9.x | PHP ^8.0.2 - 8.2 | SwiftMailer replaced by Symfony Mailer; Flysystem v1 $\to$ v3; `fideloper/proxy` replaced by core `TrustProxies`; `facade/ignition` replaced by `spatie/laravel-ignition`. | PHPUnit 9.5+ |
| **Checkpoint 2** | Laravel 10.x | PHP ^8.1 - 8.3 | Return & argument type declarations added across framework; `dispatchNow` removed; `fruitcake/laravel-cors` replaced by core `HandleCors`. | PHPUnit 10.x |
| **Checkpoint 3** | Laravel 11.x | PHP ^8.2 - 8.4 | Streamlined directory structure supported in-place; column modifier changes; Carbon 3; model casts refactor. | PHPUnit 10/11 |
| **Checkpoint 4** | Laravel 12.x | PHP ^8.2 - 8.4 | Modern typing, serialization and container refinements. | PHPUnit 11.x |
| **Checkpoint 5** | Laravel 13.x | PHP ^8.3 - 8.5 | PHP 8.5 compatibility, strict typing, updated cache & session serialization. | PHPUnit 11/12 |

---

## 2. Package-by-Package Detailed Compatibility Matrix

The table below catalogs every direct dependency in `backend/composer.json`, detailing compatibility across each major version transition:

| Dependency / Component | Current Version | Required Target (L13 / PHP 8.5) | Compatibility Issue | Required Change | Regression Test |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`php`** | `^7.2\|\|^8.0\|\|^8.2` | `^8.3 \|\| ^8.4 \|\| ^8.5` | Laravel 13 requires PHP ^8.3; target is PHP 8.5.12. | Update platform config and root requirement in `composer.json`. | PHP syntax check across backend. |
| **`laravel/framework`** | `^8.40` (8.83.29) | `^13.0` | 5 major-version transitions with breaking architectural changes. | Sequential stepwise upgrades ($8 \to 9 \to 10 \to 11 \to 12 \to 13$). | Full 275 regression tests. |
| **`fideloper/proxy`** | `^4.4` | *(Remove)* | Abandoned; incompatible with Laravel 9+. | Remove package; update `TrustProxies.php` to extend `Illuminate\Http\Middleware\TrustProxies`. | Cloudflare IP and HTTPS tests. |
| **`fruitcake/laravel-cors`** | `^2.0` | *(Remove)* | Abandoned; integrated into Laravel core in 9.2+. | Remove package; utilize core `Illuminate\Http\Middleware\HandleCors`. | API CORS headers test. |
| **`facade/ignition`** | `^2.5` | `spatie/laravel-ignition: ^2.4` | Incompatible with Laravel 9+. | Replace with `spatie/laravel-ignition`. | Local error handling tests. |
| **`barryvdh/laravel-dompdf`**| `^0.8.3` | `^2.2 \|\| ^3.0` | Version 0.8.x incompatible with Laravel 9+. | Bump to `^2.2` (preserves all Dompdf options and rendering). | Report card and fee receipt PDF tests. |
| **`guzzlehttp/guzzle`** | `^7.0.1` | `^7.8` | Lower 7.x releases incompatible with newer Symfony HTTP clients. | Update constraint to `^7.8`. | Webhook and gateway mock tests. |
| **`hashids/hashids`** | `^4.1.0` | `^4.1.0` | None; fully compatible with PHP 8.5. | Retain existing version. | Canonical ID obfuscation tests. |
| **`laravel/tinker`** | `^2.5` | `^2.9` | Dependency on older PsySH shells. | Bump to `^2.9` for PHP 8.4/8.5 compatibility. | Artisan tinker boot test. |
| **`laravel/ui`** | `^3.0` | `^4.2` | Preset scaffolding compatibility. | Bump to `^4.2`. | Authentication UI route tests. |
| **`phpoffice/phpspreadsheet`**| `^5.10` | `^1.29 \|\| ^2.0` | Modern PHP 8.5 string / number deprecations. | Ensure modern compatible version is locked. | Excel export tests. |
| **`barryvdh/laravel-ide-helper`**| `^2.8` | `^3.0` | Doctrine DBAL 3+ compatibility. | Update to `^3.0`. | Dev artisan command tests. |
| **`mockery/mockery`** | `^1.4.2` | `^1.6` | PHP 8.4/8.5 reflection method changes. | Bump to `^1.6.15`. | Mock-based unit tests. |
| **`nunomaduro/collision`** | `^5.0` | `^7.0 \|\| ^8.0` | Major version tied to framework major versions. | Stepwise upgrade across L9 ($6.x$), L10 ($7.x$), L11+ ($8.x$). | Console error rendering tests. |
| **`phpunit/phpunit`** | `^9.3.3` | `^10.5 \|\| ^11.5` | PHPUnit 9 incompatible with PHP 8.5 / Laravel 11+. | Stepwise configuration and API modernization. | Full 275 regression tests. |

---

## 3. Subsystem Upgrade Analysis

### 3.1 Mail Subsystem (`SwiftMailer` $\to$ `Symfony Mailer`)
- **Current State:** The application uses standard Laravel Mailable classes (`Notification`, `PasswordReset`, `ReceiptMail`).
- **Inspection:** Laravel 9 automatically adapts standard Mailables to Symfony Mailer. No low-level `Swift_Message` hooks exist in application code.

### 3.2 File Storage (`Flysystem v1` $\to$ `Flysystem v3`)
- **Current State:** Storage disks defined in `config/filesystems.php` (local, public).
- **Inspection:** Standard `Storage::disk('public')->put()` and `get()` calls remain fully compatible under Flysystem v3.

### 3.3 Trusted Proxies & CORS
- **Current State:** `fideloper/proxy` and `fruitcake/laravel-cors` are currently active.
- **Modernization:** Switch `TrustProxies` middleware to extend `Illuminate\Http\Middleware\TrustProxies` and `cors.php` to native Laravel CORS.

### 3.4 Multi-Device Tokens & Authentication Preservation
- Existing SHA-256 `ApiDeviceToken` architecture, `logoutAll`, password reset invalidation, and AES-256 encrypted MFA TOTP operate directly via Eloquent and native encryption. They do not depend on legacy framework internals and will be 100% preserved.

### 3.5 PostgreSQL Concurrency & Staging Tests
- Row-level locking (`lockForUpdate()`) and canonical reference uniqueness (`school_id, ref_no`) operate on PostgreSQL 16.15 and are fully supported in all modern Laravel versions.
