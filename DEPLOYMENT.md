# Lumora Multi-Campus ERP — Folder-Isolated Production Deployment Guide

Each platform client connects in real time over HTTPS REST (`/api/v1`) and Laravel Reverb WebSockets (`/app`) to the single backend database and Redis cluster. Zero code modifications are required to deploy — inject secrets only.

---

## 1. `backend/` — Laravel 13 API, Web Portal & Reverb WebSockets

Files ready for direct cloud / VPS / Cloudflare Tunnel deployment:
- `backend/Dockerfile` (runs Nginx + PHP 8.5 FPM + Laravel Reverb `:8080` + Queue Worker + Task Scheduler under Supervisor)
- `backend/docker-compose.yml` (self-contained `app` + `postgres:16-alpine` + `redis:7-alpine` + optional `cloudflared` tunnel profile)
- `.github/workflows/deploy-backend-cloud.yml` (pushes container image from `backend/`)

### Required Environment Variables (`backend/.env` or Container Secrets)
| Key | Description |
|---|---|
| `APP_KEY` | Generate via `php artisan key:generate --show` |
| `APP_ENV`, `APP_DEBUG` | `production` / `false` |
| `APP_URL` | e.g. `https://portal.yourdomain.com` |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | PostgreSQL 16 (or managed Postgres) credentials |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` | Redis cache, session, and queue credentials |
| `CACHE_DRIVER`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | Set all three to `redis` |
| `BROADCAST_CONNECTION`, `BROADCAST_DRIVER` | `reverb` |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` | Random Reverb WebSocket app credentials |
| `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` | Public domain (`portal.yourdomain.com`), `443`, `https` |
| `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` | Platform master Razorpay Route credentials |
| `CLOUDFLARE_R2_ACCESS_KEY_ID`, `CLOUDFLARE_R2_SECRET_ACCESS_KEY`, `CLOUDFLARE_R2_BUCKET`, `CLOUDFLARE_R2_ENDPOINT`, `CLOUDFLARE_R2_URL` | Cloudflare R2 object storage |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Transactional SMTP gateway |
| `CLOUDFLARE_TUNNEL_TOKEN` | Optional: zero-trust Cloudflare Tunnel (`docker compose --profile cloudflare up -d`) |

---

## 2. `frontend/` — Decoupled Web Portal on Cloudflare Pages

Upload `frontend/` alone (standalone workflow included at `frontend/.github/workflows/deploy-cloudflare-pages.yml`) or deploy directly from monorepo (`.github/workflows/deploy-frontend-cloudflare.yml`).

- **Cloudflare Pages Build Command:** `npm run prod`
- **Build Output Directory:** `public`
- **Wrangler Config:** `frontend/wrangler.toml`

### Required Secrets (Cloudflare Pages / GitHub Actions)
| Secret | Example Value |
|---|---|
| `MIX_API_URL` | `https://api.yourdomain.com/api/v1` |
| `MIX_WEB_URL` | `https://portal.yourdomain.com` |
| `MIX_REVERB_APP_KEY` | Matches backend `REVERB_APP_KEY` |
| `MIX_REVERB_HOST` | `api.yourdomain.com` |
| `CLOUDFLARE_API_TOKEN` | Cloudflare Pages Edit API token |
| `CLOUDFLARE_ACCOUNT_ID` | Cloudflare Account ID |
| `CLOUDFLARE_PAGES_PROJECT` | Target Cloudflare Pages project name (default `lumora-school-erp`) |

---

## 3. `mobile/` (Android Play Store & iOS App Store)

`mobile/android` (Google Play `.aab`) and `mobile/ios` (Xcode Workspace `.ipa`) live inside `mobile/`. Standalone GitHub workflows also live inside `mobile/.github/workflows/` (`deploy-android.yml` and `deploy-ios.yml`), so pushing only `mobile/` to GitHub builds and publishes both apps automatically.

> **Important Note on Native Folder Coupling:** `mobile/ios/Podfile` and `mobile/android/app/build.gradle` resolve `react-native`, `expo`, and the JS/Hermes bundle from `mobile/node_modules` and `mobile/package.json`. Keep `mobile/` as the CI root (the root symlinks `android` and `ios` point directly to `mobile/android` and `mobile/ios`).

### Android (Google Play Console) GitHub Secrets
| Secret | Description |
|---|---|
| `EXPO_PUBLIC_API_URL` | `https://api.yourdomain.com/api/v1` |
| `EXPO_PUBLIC_REVERB_APP_KEY`, `EXPO_PUBLIC_REVERB_HOST` | Matches backend Reverb app key & host |
| `EXPO_PUBLIC_ANDROID_PACKAGE` | Optional override (default `com.lumoracluster.schoolerp`) |
| `ANDROID_KEYSTORE_BASE64` | Base64-encoded `.keystore` / `.jks` upload key |
| `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD` | Upload keystore credentials |
| `GOOGLE_PLAY_SERVICE_ACCOUNT_JSON` | Google Play Console API JSON key (`internal` track upload) |

### iOS (App Store Connect / TestFlight) GitHub Secrets
| Secret | Description |
|---|---|
| `EXPO_PUBLIC_API_URL`, `EXPO_PUBLIC_REVERB_APP_KEY`, `EXPO_PUBLIC_REVERB_HOST` | Matches backend API & Reverb |
| `EXPO_PUBLIC_IOS_BUNDLE_ID` | Optional override (default `com.lumoracluster.schoolerp`) |
| `APPLE_TEAM_ID` | 10-character Apple Developer Team ID |
| `IOS_CERT_P12_BASE64`, `IOS_CERT_PASSWORD` | Base64-encoded Apple Distribution `.p12` certificate & password |
| `IOS_PROVISION_PROFILE_BASE64`, `IOS_PROVISION_PROFILE_NAME` | App Store `.mobileprovision` file & profile name |
| `APP_STORE_CONNECT_API_KEY_ID`, `APP_STORE_CONNECT_ISSUER_ID`, `APP_STORE_CONNECT_API_KEY_BASE64` | App Store Connect `.p8` key for `xcrun altool` upload |
