# Lumora School ERP — Mobile & Real-Time Deployment Guide

## Repository Structure (Single Backend + Multi-Client Apps)

- `backend/` — Laravel 13 API + Web Portal + **Laravel Reverb** WebSocket Server (`php artisan reverb:start`)
- `frontend/` — Standalone web client
- `mobile/` — Shared React Native (Expo SDK 58 + TypeScript) mobile codebase
- `android/` (`-> mobile/android/`) — Standalone Android Gradle / Play Store project (`com.lumoracluster.schoolerp`)
- `ios/` (`-> mobile/ios/`) — Standalone iOS Xcode / App Store project (`com.lumoracluster.schoolerp`)

---

## 1. Real-Time Millisecond Sync Setup (Web + iOS + Android)

1. Configure broadcasting on the backend `.env` (see `backend/.env.example`):
   ```env
   BROADCAST_CONNECTION=reverb
   QUEUE_CONNECTION=redis
   REVERB_APP_ID=lumora-campus
   REVERB_APP_KEY=<generated-key>
   REVERB_APP_SECRET=<generated-secret>
   REVERB_HOST=your-domain.com
   REVERB_PORT=443
   REVERB_SCHEME=https
   REVERB_SERVER_HOST=0.0.0.0
   REVERB_SERVER_PORT=8080
   ```
2. Start the Reverb WebSocket daemon alongside your Laravel server (`Supervisor` / `systemd` in production):
   ```bash
   cd backend
   php artisan reverb:start --host=0.0.0.0 --port=8080
   ```
3. Reverse proxy `/app` and `/apps` over HTTPS/WSS (`443 -> 127.0.0.1:8080`) in Nginx/Cloudflare so Web, Android, and iOS receive `campus.updated` events instantaneously across private tenant channels (`private-school.{schoolId}`, `private-class.{classId}`, `private-student.{studentRecordId}`, `private-user.{userId}`).

---

## 2. Building & Deploying Android (`android/`)

Point mobile builds to your live API URL (can also be overridden dynamically in the app login screen):

```bash
export EXPO_PUBLIC_API_URL=https://api.your-school-domain.com/api/v1
cd android
# Generate Play Store App Bundle (.aab) after configuring release signing in app/build.gradle:
./gradlew bundleRelease
# Or release APK:
./gradlew assembleRelease
```

---

## 3. Building & Deploying iOS (`ios/`)

Requires full **Xcode** (`xcode-select -s /Applications/Xcode.app/Contents/Developer`) and **CocoaPods** (`pod`):

```bash
export EXPO_PUBLIC_API_URL=https://api.your-school-domain.com/api/v1
cd ios
pod install
open LumoraSchoolERP.xcworkspace
```

Select your Apple Developer Team under **Signing & Capabilities**, then **Product > Archive** to distribute to TestFlight / App Store Connect.
