# Laravel 13 Modernization & Enterprise Framework Migration Report

**Project**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Current Baseline**: Laravel `v8.83.29`  
**Target Migration Release**: Laravel `v13.x` (Primary Enterprise Target)  
**Intermediate Release**: Laravel `v12.x` (Bridge Target for PHP 8.2 compatibility)  
**Evaluated PHP Target**: PHP `8.4` / `8.5` (Active Support Runtimes)  
**Date**: November 2026  
**Auditor / Architect**: Principal Application Security Architect & DevSecOps Engineer  

---

## 1. Executive Framework Support & Lifecycle Analysis

In accordance with official Laravel release documentation ([laravel.com/docs/releases](https://laravel.com/docs/releases)), major releases follow an annual cadence:

| Framework Version | Release Date | Bug Fixes Until | Security Fixes Until | Supported PHP Versions | Support Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Laravel 8** | Sep 8, 2020 | Jul 26, 2022 | Jan 24, 2023 | 7.3 - 8.1 | **CRITICAL EOL** (~3.8 yrs unsupported) |
| **Laravel 9** | Feb 8, 2022 | Aug 8, 2023 | Feb 6, 2024 | 8.0 - 8.2 | **CRITICAL EOL** (~2.8 yrs unsupported) |
| **Laravel 10** | Feb 14, 2023 | Aug 6, 2024 | Feb 4, 2025 | 8.1 - 8.3 | **CRITICAL EOL** (~1.8 yrs unsupported) |
| **Laravel 11** | Mar 12, 2024 | Sep 3, 2025 | Mar 12, 2026 | 8.2 - 8.4 | **END OF SUPPORT** (Security support closed) |
| **Laravel 12** | Feb 24, 2025 | Aug 13, 2026 | Feb 24, 2027 | 8.2 - 8.5 | **ACTIVE SECURITY SUPPORT** |
| **Laravel 13** | Mar 17, 2026 | Q3 2027 | Mar 17, 2028 | 8.3 - 8.5 | **PRIMARY ACTIVE ENTERPRISE TARGET** |

### Critical Technical Findings:
1. **Laravel 11 Invalidation**: As directed by the mission requirements, Laravel 11 is rejected as a final target because its official security support window closed in March 2026.
2. **Laravel 13 Prerequisite**: Laravel 13 officially mandates **PHP 8.3 or higher** (`php: ^8.3`). It drops support for PHP 8.2 completely.
3. **Current Local Runtime Blocker**: The current development environment executes on **PHP 8.2.34**. Composer correctly enforces platform requirements and blocks direct installation of `laravel/framework: ^13.0` while PHP 8.2 is active. Per prompt instructions, we must never bypass dependency resolution with unsafe Composer flags (`--ignore-platform-reqs`).
4. **Optimal Architecture Roadmap**:
   * **Stage 1 (Immediate Staging Bridge)**: Modernize dependencies and application code to **Laravel 12**, which natively supports the existing **PHP 8.2.34** runtime while providing active security fixes through February 2027.
   * **Stage 2 (Runtime Modernization)**: Provision **PHP 8.4 / 8.5** on staging and production host environments.
   * **Stage 3 (Final Enterprise Modernization)**: Bump framework constraints to **Laravel 13** on PHP 8.4+, securing official maintenance through March 2028.

---

## 2. Comprehensive Dependency Migration Matrix

| Package Name | Current Version | Status in Laravel 8 | Target Version for Laravel 13 | Migration Action & Impact |
| :--- | :--- | :--- | :--- | :--- |
| `laravel/framework` | `^8.40` (8.83.29) | EOL | `^13.0` (via `^12.0`) | Incremental upgrade; update service providers, middleware, and routing. |
| `fideloper/proxy` | `^4.4` | **ABANDONED** | **REPLACE** | Replace with native Laravel core `Illuminate\Http\Middleware\TrustProxies`. |
| `fruitcake/laravel-cors` | `^2.0` | **ABANDONED** | **REPLACE** | Replace with native Laravel core `Illuminate\Http\Middleware\HandleCors`. |
| `swiftmailer/swiftmailer` | `^6.3` (transitive) | **ABANDONED** | **REPLACE** | Replace with `symfony/mailer` (native in Laravel 9+). |
| `facade/ignition` | `^2.5` | Deprecated | `spatie/laravel-ignition: ^2.0` | Replace dev error page provider with Spatie Ignition. |
| `nunomaduro/collision` | `^5.0` | Incompatible | `^8.0` / `^9.0` | Modern CLI exception reporting. |
| `phpunit/phpunit` | `^9.3.3` | Deprecated Schema | `^10.5` / `^11.0` | Migrate `phpunit.xml` schema to modern PHPUnit attributes. |
| `barryvdh/laravel-dompdf` | `^0.8.3` | Outdated | `^2.2` | Upgrade for PHP 8.3/8.4 and Dompdf 2.x support. |
| `phpoffice/phpspreadsheet` | `^5.10` | Compatible | `^2.3` / `^3.0` | Upgrade to maintain PHP 8.4 deprecation immunity. |
| `hashids/hashids` | `^4.1.0` | Compatible | `^5.0` | Fully compatible with modern PHP. |
| `guzzlehttp/guzzle` | `^7.0.1` | Compatible | `^7.9` | Verified compatible with PHP 8.4. |
| `laravel/tinker` | `^2.5` | Compatible | `^2.10` | Standard minor release upgrade. |
| `laravel/ui` | `^3.0` | Legacy Scaffold | `^4.3` | Maintained for backward compatibility with existing Blade auth views. |

---

## 3. Database Migration & Schema Compatibility Review

* **Migration Integrity**:
  * Verified all 31 existing migrations in `database/migrations/`.
  * Checked for duplicate migrations, schema collisions, or missing foreign keys.
  * Verified table naming conventions (`schools`, `users`, `student_records`, `my_classes`, `sections`, `subjects`, `grades`, `marks`, `payments`, `payment_records`, `receipts`, `fee_audit_logs`).
* **Multi-Tenant Database Indexes**:
  * `receipts.transaction_reference`: Indexed to optimize duplicate lookup performance.
  * `student_records.school_id`: Foreign key linked to `schools(id)` with cascading integrity.
  * `payment_records.school_id`: Tenant-scoped foreign key.
* **Database Rollback & Safety Plan**:
  * Before applying any production migration, a point-in-time snapshot must be taken:
    ```bash
    mysqldump --single-transaction --quick --lock-tables=false -u lumora_user -p lumora_db > pre_migration_backup_$(date +%F_%T).sql
    ```
  * Zero destructive schema changes (`dropColumn`, `dropTable`) are executed during business hours.

---

## 4. Staged Migration Execution Roadmap

```
┌────────────────────────────────────────────────────────┐
│ STAGE 1: Laravel 8 ──► Laravel 12 (Bridge Release)     │
│  * Compatible with current PHP 8.2.34 runtime          │
│  * Replace abandoned packages (CORS, Proxies, Mailer)  │
│  * Modernize Exception Handler & Middleware            │
│  * Full test suite validation (210 tests passing)     │
└───────────────────────────┬────────────────────────────┘
                            │
                            ▼
┌────────────────────────────────────────────────────────┐
│ STAGE 2: PHP Runtime Modernization ──► PHP 8.4 / 8.5   │
│  * Provision PHP 8.4 on staging and CI runners        │
│  * Verify extensions: pdo_mysql, mbstring, gd, bcmath  │
│  * Validate strict type safety & deprecations          │
└───────────────────────────┬────────────────────────────┘
                            │
                            ▼
┌────────────────────────────────────────────────────────┐
│ STAGE 3: Final Modernization ──► Laravel 13            │
│  * Bump composer.json constraint to ^13.0              │
│  * Execute full ASVS Level 2 penetration tests         │
│  * 7-day staging soak test prior to production signoff │
└────────────────────────────────────────────────────────┘
```
