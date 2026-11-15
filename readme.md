# Inspired Academy / Lumora — Multi-School SaaS Platform

**Decoupled Architecture Monorepo**

[![Laravel](https://img.shields.io/badge/Backend-Laravel%208.83-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](backend/)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Frontend](https://img.shields.io/badge/Frontend-Decoupled%20Client-06B6D4?style=for-the-badge&logo=javascript&logoColor=white)](frontend/)
[![Tests](https://img.shields.io/badge/Tests-57%20Passed%20(100%25)-059669?style=for-the-badge&logo=checkmarx&logoColor=white)](backend/tests/)
[![Security](https://img.shields.io/badge/Multi--Tenancy-Fail--Closed-6E1426?style=for-the-badge)](backend/app/Scopes/SchoolScope.php)
[![License](https://img.shields.io/badge/License-MIT-D5AF62?style=for-the-badge)](LICENSE)
[![Master Docs](https://img.shields.io/badge/Master%20Docs-Canonical%20Knowledge%20Base-10223D?style=for-the-badge&logo=gitbook&logoColor=D5AF62)](PROJECT_MASTER_DOCUMENTATION.md)

> 📖 **Complete System Documentation:** For the full enterprise architecture, financial money flows (Point A to Z), business logic, role authority matrices, and developer onboarding, see [PROJECT_MASTER_DOCUMENTATION.md](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/PROJECT_MASTER_DOCUMENTATION.md).

---

## 🏛️ Project Architecture Overview

Inspired Academy (Lumora Cluster) is an enterprise multi-school SaaS platform structured into two strictly decoupled applications residing inside a single unified repository:

```text
Inspired-Academy/
│
├── frontend/                     # Independent Web Client Application
│   ├── src/                      # Source JavaScript, SASS, Components & API client
│   │   └── js/api.js             # Unified REST API client for all 9 sovereign roles
│   ├── public/                   # Public static web assets, HTML entry & PWA manifest
│   ├── package.json              # Frontend npm dependencies & build scripts
│   ├── webpack.mix.js            # Frontend asset compilation configuration
│   └── README.md                 # Frontend deployment & development guide
│
├── backend/                      # Independent Laravel Backend API & Sovereign Logic
│   ├── app/                      # Controllers, Models, Services, Scopes & Middleware
│   ├── bootstrap/                # Application bootstrap & container setup
│   ├── config/                   # Configuration files (database, auth, cors, etc.)
│   ├── database/                 # Migrations, seeders, factories & SQLite/Postgres DB
│   ├── docs/                     # OpenAPI specifications, architecture & security audits
│   │   └── OPENAPI.yaml          # Complete OpenAPI 3.0.3 API specification
│   ├── public/                   # HTTP public entry point (index.php)
│   ├── resources/                # Views, PDF templates, email templates & localization
│   ├── routes/                   # API, Web, and Console routing definitions
│   ├── storage/                  # Application logs, file uploads & cache
│   ├── tests/                    # Feature, Unit & Security Penetration test suites
│   ├── artisan                   # CLI management tool
│   ├── composer.json             # PHP dependencies & autoload mapping
│   ├── composer.lock             # Locked PHP dependency graph
│   └── phpunit.xml               # Test configuration
│
├── .github/                      # CI/CD Workflows
└── .gitignore                    # Root monorepo ignore rules
```

---

## 🔒 Security & Multi-Tenant Isolation Guarantee

1. **Fail-Closed Multi-Tenancy**:
   - `SchoolScope` appends `1 = 0` whenever an unauthenticated or unscoped request queries tenant-owned models. Missing tenant context can never result in cross-school data leakage.
2. **Real Persistence (Zero Mock APIs)**:
   - All student assignment submissions, teacher daily attendance batch updates, and principal class management write directly to atomic database transactions.
3. **Financial Protection & Razorpay Route Split**:
   - Client-provided amounts in payment orders are never trusted; amounts are strictly capped to the verified remaining ledger balance.
   - 99% of transaction volume settles directly to the verified school sub-merchant account; gateway fees are borne strictly by the school account.
   - Platform commission (1%) splits cleanly between Software Owner (0.5%) and Co-Founder (0.5%) when configured.
4. **Multi-Device Session Registry**:
   - Authentication generates independent device-bound tokens in `api_device_tokens`.
   - Logging in on a mobile phone does not terminate a web session; `/api/v1/auth/logout-all` terminates all active device tokens simultaneously.

---

## 🚀 Quick Start & Development

### 1. Backend Service

```bash
cd backend

# Copy environment configuration
cp .env.example .env

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate

# Execute automated test suites
vendor/bin/phpunit
```

### 2. Frontend Web Client

```bash
cd frontend

# Install client dependencies
npm install

# Build client assets
npm run dev
```

---

## 📜 Documentation

- Complete OpenAPI 3.0.3 Schema: [`backend/docs/OPENAPI.yaml`](backend/docs/OPENAPI.yaml)
- Backend Architecture Dossier: [`backend/BACKEND_ARCHITECTURE.md`](backend/BACKEND_ARCHITECTURE.md)
- Frontend Architecture Guide: [`frontend/README.md`](frontend/README.md)
