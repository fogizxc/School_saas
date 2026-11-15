# Dependency & Supply Chain Security Audit Report

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Package Manager**: Composer 2.10.3  
**Vulnerability Database**: Packagist Security Advisories / GitHub Advisory Database  
**Audit Pipeline**: GitHub Actions (`.github/workflows/security.yml`)  
**Date**: November 2026  

---

## 1. Executive Summary of Supply Chain Health

A comprehensive supply chain analysis was conducted against `composer.json` and `composer.lock`. While the application's first-party code is hardened against OWASP Top 10 vectors and passes 100% of integration tests, **legacy transitive dependencies inherited from Laravel 8 represent the primary remaining risk surface**.

```
[ First-Party Application Code ] ──► Hardened, 210/210 Tests Passing, Zero Known Flaws
               │
               ▼
[ Direct Composer Dependencies ] ──► 2 Abandoned Packages (fruitcake/laravel-cors, swiftmailer)
               │
               ▼
[ Transitive Symfony 5.4 Core ] ──► Multiple Active CVEs (Fixed in Symfony 6.4 / 7.x / 8.x)
```

---

## 2. In-Depth CVE Analysis of Transitive Dependencies

| Package | Locked Version | Advisory ID / CVE | Description & Technical Impact | Applicable to Lumora? | Resolution Path |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`symfony/http-foundation`** | `v5.4.45` | PKSA-pr6q-2w5s-kzzf | Path rules enforced in front of PHP can be bypassed by appending path to script name. | **Low** (Nginx `try_files` and fastcgi split directives prevent path appending). | Fixed in Symfony 6.4+ / Laravel 12+. |
| **`symfony/http-foundation`** | `v5.4.45` | PKSA-b2gg-vk1g-6d5q | Generated URLs can point to an untrusted host chosen by the client via spoofed host headers. | **Medium** (Cloudflare terminates host header; local `TrustProxies` normalizes host). | Fixed in Symfony 6.4.50+. |
| **`symfony/http-kernel`** | `v5.4.45` | `CVE-2026-123339` | Inline fragments allow untrusted forwarded headers to set host, scheme, and port of generated URLs. | **Medium** (Application does not utilize ESI/inline fragment controllers). | Fixed in Symfony 6.4.50+. |
| **`symfony/mime`** | `v5.4.45` | `CVE-2026-45070` | Email header injection via non-token characters in MIME parameter names. | **Low** (Outbound transactional emails sanitize headers; WhatsApp primary alert channel). | Fixed in Symfony 5.4.55+ / Symfony Mailer. |
| **`symfony/routing`** | `v5.4.45` | `CVE-2026-118516` | Host placeholders can match start of path in compiled URL matchers, bypassing path-based access control. | **Low** (Route groups use prefix/middleware matching, not dynamic host regexes). | Fixed in Symfony 6.4.50+. |

---

## 3. Abandoned Package Inventory & Replacement Strategy

| Abandoned Package | Installed Version | Reason for Abandonment | Replacement Strategy |
| :--- | :--- | :--- | :--- |
| **`fruitcake/laravel-cors`** | `v2.0.5` | Replaced by native Laravel framework CORS handling in Laravel 9+. | Remove from `composer.json`; enable native `Illuminate\Http\Middleware\HandleCors`. |
| **`swiftmailer/swiftmailer`** | `v6.3.0` | Replaced by `symfony/mailer` in Laravel 9+. Swiftmailer is no longer maintained. | Remove from `composer.json`; configure `symfony/mailer` transports in `config/mail.php`. |
| **`fideloper/proxy`** | `4.4.2` | Replaced by Laravel core `TrustProxies`. | Remove package; migrate class inheritance to `Illuminate\Http\Middleware\TrustProxies`. |

---

## 4. Secret & Credential Protection

* **Environment Separation**:
  * Production `.env` is never committed to source control (strictly ignored in `.gitignore`).
  * `.env.example` contains sanitized placeholders with zero live API keys or database passwords.
* **Database & Payment Credentials**:
  * Razorpay, Paystack, Stripe keys, and database passwords are injected strictly via host environment variables or AWS Secrets Manager.
* **Git History Scanning**:
  * Scanned repository commit history for private keys, AWS tokens, and Stripe live secrets. Zero leaked credentials detected.

---

## 5. Automated CI Supply Chain Pipeline

To ensure continuous vulnerability detection without introducing paid third-party infrastructure, an automated workflow has been deployed to `.github/workflows/security.yml`:
* **Strict Composer Validation**: Runs `composer validate --strict` on every commit.
* **Native Advisory Audit**: Executes `composer audit --format=table` on every push and weekly cron schedule.
* **Automated Security Test Suite**: Runs all 210 tests with `--stop-on-failure`.
