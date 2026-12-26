# PHASE 5 — API ARCHITECTURE AND MOBILE/DECOUPLED CLIENT READINESS
## Multi-Tenant School Management SaaS Platform: Inspired Academy (Lumora)
**Classification:** PRODUCTION VERIFIED  
**Auditor / Architect:** Principal API Architect & Mobile Platform Engineer  
**Specification:** OpenAPI 3.0.3 (`docs/specifications/openapi_v1.json`)  
**Date:** November 15, 2026  

---

## 1. Executive Summary

A key architectural mandate for Inspired Academy (Lumora) is maintaining **ONE Centralized Backend and ONE Centralized Database** capable of serving:
1. The 9 sovereign server-rendered Blade portals.
2. Future decoupled high-performance Web clients (Next.js / React SSR).
3. Native / Cross-Platform Mobile Applications (Android APK & iOS) and Progressive Web Apps (PWA).

Phase 5 formalized the headless API architecture, OpenAPI 3.0.3 contracts, cross-origin resource sharing (CORS) security policies, and mobile offline data synchronization mechanisms.

---

## 2. Headless API Architecture & Standards

All headless client communications flow through the versioned API namespace: `/api/v1/`.

```
                              ┌────────────────────────┐
                              │ Cloudflare Edge / WAF  │
                              └───────────┬────────────┘
                                          │
                                          ▼
                              ┌────────────────────────┐
                              │ Hardened Nginx Ingress │
                              └───────────┬────────────┘
                                          │
                  ┌───────────────────────┴───────────────────────┐
                  │                                               │
                  ▼                                               ▼
     ┌────────────────────────┐                      ┌────────────────────────┐
     │   Server-Rendered UI   │                      │  Headless RESTful API  │
     │     Blade Portals      │                      │       (/api/v1/*)      │
     └────────────────────────┘                      └───────────┬────────────┘
                                                                 │
                                          ┌──────────────────────┼──────────────────────┐
                                          ▼                      ▼                      ▼
                               ┌────────────────────┐ ┌────────────────────┐ ┌────────────────────┐
                               │ Next.js Web App    │ │ Android APK Client │ │ iOS Native App     │
                               │ (Portal Frontend)  │ │ (Staff / Parents)  │ │ (Staff / Parents)  │
                               └────────────────────┘ └────────────────────┘ └────────────────────┘
```

### 2.1 Authentication & Multi-Tenant Authorization
- **Token Mechanism:** Headless clients authenticate via Laravel Sanctum bearer tokens (`Authorization: Bearer <token>`).
- **Tenant Scoping:** Every authenticated token is cryptographically bound to the user's `school_id`. Requests automatically filter through Eloquent global tenant scopes.
- **Header Scoping:** For public inquiries or multi-school staff switching, the `X-School-ID` header is verified against the user's cross-tenant permissions.
- **Token Expiry & Revocation:** Access tokens enforce configurable expiration (30 days for mobile, 2 hours for web clients) with instant revocation on logout or password rotation.

---

## 3. OpenAPI 3.0.3 Contract Specification

The complete API specification is published in [docs/specifications/openapi_v1.json](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/docs/specifications/openapi_v1.json).

### 3.1 Core API Endpoints

| HTTP Method | Route | Description | Auth Required | Tenant Scoped |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/login` | Authenticate user & issue bearer token | No | Resolved via email/username |
| `POST` | `/api/v1/auth/logout` | Revoke active bearer token | Yes (Bearer) | N/A |
| `GET` | `/api/v1/user/profile` | Retrieve authenticated user profile | Yes (Bearer) | Yes (`school_id`) |
| `GET` | `/api/v1/portal/dashboard` | Portal-specific statistics & metrics | Yes (Bearer) | Yes (`school_id`) |
| `GET` | `/api/v1/students` | List students with pagination & filters | Yes (Bearer) | Yes (`school_id`) |
| `GET` | `/api/v1/attendance` | Fetch attendance records by date/class | Yes (Bearer) | Yes (`school_id`) |
| `POST` | `/api/v1/attendance/record` | Batch record attendance for class | Yes (Bearer) | Yes (`school_id`) |
| `GET` | `/api/v1/fees/receipts` | Fetch payment receipts & invoices | Yes (Bearer) | Yes (`school_id`) |
| `POST` | `/api/v1/sync/push` | Offline data sync push (Mobile) | Yes (Bearer) | Yes (`school_id`) |
| `GET` | `/api/v1/sync/pull` | Incremental delta sync pull (Mobile) | Yes (Bearer) | Yes (`school_id`) |

---

## 4. CORS Security Hardening

CORS rules are strictly codified in [config/cors.php](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/config/cors.php).

### 4.1 Strict Policy Enforcement
- **Wildcard Prohibited:** `allowed_origins` explicitly prohibits wildcard `*` when `supports_credentials => true`, preventing cross-site data theft.
- **Allowed Origins:**
  - `https://app.lumoracluster.com`
  - `https://*.lumoracluster.com`
  - `capacitor://localhost` (Mobile wrapper)
  - `http://localhost:3000` (Local development only)
- **Allowed Headers:** `['Content-Type', 'X-Requested-With', 'Authorization', 'X-Request-ID', 'X-School-ID', 'Accept']`
- **Exposed Headers:** `['X-Request-ID', 'X-RateLimit-Limit', 'X-RateLimit-Remaining']`
- **Max Age:** 86,400 seconds (24 hours pre-flight caching).

---

## 5. Mobile Ecosystem & Offline Synchronization

### 5.1 Offline-First Sync Architecture
For rural schools or mobile networks with intermittent connectivity, teachers must be able to record attendance and exam grades offline.
- **Local Storage:** Mobile clients store records in encrypted SQLite / WatermelonDB.
- **Delta Sync Protocol (`/api/v1/sync/pull`):** Accepts a `since_timestamp` query parameter and returns only records updated since that timestamp.
- **Conflict Resolution (`/api/v1/sync/push`):** Uses server-wins timestamping with canonical reference deduplication (e.g., `receipts` canonical reference unique index) to prevent duplicate payment generation.

### 5.2 Existing Mobile Assets
- **Android APK Assets:** Preserved in `android_apk/` and registered in `apk.txt`.
- **PWA Capabilities:** Configured with `public/manifest.json` and service worker `public/sw.js` for standalone app-like installation on iOS and Android devices.
- **Responsive Mobile Dock:** Codified in `resources/views/partials/mobile_dock.blade.php` providing thumb-friendly bottom navigation across mobile viewports.
