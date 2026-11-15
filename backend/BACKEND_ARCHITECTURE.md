# Lumora Cluster — Backend Architecture Guide
**Owner & System Authority:** Raghav Sharma (Lumora Cluster)

---

## ⚙️ Overview: The Centralized Brain & Single Source of Truth

The **Backend** is the central engine of the entire Lumora Cluster platform. It controls the database, business calculations, authentication, permission enforcement, and API distribution.

```
lav_sms/
├── 📁 backend/               <-- CENTRAL BRAIN & SINGLE SOURCE OF TRUTH
│   ├── 📁 api/               <-- REST API Controllers for Mobile APK & Client Apps
│   ├── 📁 controllers/       <-- Business logic for all 9 user cadres
│   ├── 📁 models/            <-- Eloquent Data Models & Database Relationships
│   ├── 📁 database/          <-- Database schema, migrations, and database.sqlite
│   ├── 📁 repositories/      <-- Data access layers (Payments, Students, Users)
│   ├── 📁 services/          <-- PDF engines, promotion logic, PIN generators
│   ├── 📁 routes/            <-- Web routes (web.php) & API endpoints (api.php)
│   └── 📁 helpers/           <-- Global utilities, Qs helper, formatting
└── 📁 frontend/              <-- PRESENTATION LAYER (Web UI & Views)
```

---

## 📱 How Web Changes Reflect on the Mobile APK in Real Time

### The Core Architectural Principle
A mobile APK and a Web browser **never** have separate databases. They are two different windows looking into the **exact same room** (the Backend Database).

```
   ┌───────────────────────────┐         ┌───────────────────────────┐
   │        WEB BROWSER        │         │      MOBILE APK APP       │
   │   (Desktop / Laptop UI)   │         │    (Android Smartphone)   │
   └─────────────┬─────────────┘         └─────────────┬─────────────┘
                 │                                     │
          HTTP / Web Forms                      REST API / JSON
                 │                                     │
                 ▼                                     ▼
        ┌─────────────────────────────────────────────────────┐
        │            CENTRALIZED BACKEND ENGINE               │
        │  • Controllers & Services                           │
        │  • Security & Multi-Tenant Context                  │
        │  • REST API Endpoints (/api/v1/...)                 │
        └──────────────────────────┬──────────────────────────┘
                                   │
                                   ▼
        ┌─────────────────────────────────────────────────────┐
        │                 DATABASE.SQLITE                     │
        │           (Single Source of Truth)                  │
        └─────────────────────────────────────────────────────┘
```

### Real-Life Workflow:
1. **Teacher on Web** marks Student "Rahul" as *Present* or enters an exam grade *94%*.
2. The Web form hits `backend/controllers/Teacher/` and commits the record into `backend/database/database.sqlite`.
3. **Parent on Mobile APK** opens their phone. The APK queries `/api/v1/mobile/sync` (or the student grades endpoint).
4. **Instant Update:** The mobile app displays Rahul as *Present* with the *94%* score.
5. **No APK rebuild is needed** because the data is dynamic and served live from the backend!

---

## 🚀 Live Mobile & REST API Endpoints

The backend comes pre-equipped with active REST API routes configured in [`backend/routes/api.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/backend/routes/api.php):

| Endpoint | Method | Description |
|:---|:---|:---|
| `/api/v1/mobile/status` | `GET` | Health check, server timestamp, and database connectivity for APK |
| `/api/v1/mobile/sync` | `GET` | Real-time changes, latest notices, and current academic session |
| `/api/v1/subscriptions/catalog` | `GET` | Multi-school licensing tiers and pricing |
| `/api/v1/subscriptions/calculate` | `POST` | Dynamic license calculation |
| `/api/v1/credentials/census` | `GET` | User credentials census (Auth required) |
| `/api/v1/schools/{id}/telemetry` | `GET` | School metrics & governance (Auth required) |

---

## 🛠️ Recommended Paths for Creating the Mobile APK

When you are ready to generate the Android `.apk`:

1. **Option A (Capacitor / Trusted Web App / WebView): Fastest & Zero Maintenance**
   - Packages the live Lumora web portal inside an Android `.apk` container.
   - Any design, template, or feature changed on the web appears **immediately inside the APK** without users needing to update the app from the Play Store!

2. **Option B (Native Flutter / React Native Client):**
   - Uses native Android/iOS mobile UI widgets.
   - Reads and writes data directly to the endpoints in `backend/api/`.
