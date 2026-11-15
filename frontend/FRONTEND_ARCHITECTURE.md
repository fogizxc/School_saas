# Lumora Cluster — Frontend Architecture Guide
**Owner & System Authority:** Raghav Sharma (Lumora Cluster)

---

## 🌟 Overview & Separation of Concerns

Welcome to the **Frontend** module of the Lumora Cluster School Management System. 

In this architecture, **all user-facing elements** (pages, layouts, navigation, forms, modals, themes, stylesheets, and client scripts) are isolated in this directory, cleanly separated from the database and business logic in `backend/`.

```
lav_sms/
├── 📁 frontend/              <-- EVERYTHING YOU SEE & INTERACT WITH (UI & Styles)
│   ├── 📁 views/             <-- Blade HTML templates for all 9 user roles
│   │   ├── auth/             <-- Login, Password Reset, PIN authentication
│   │   ├── layouts/          <-- Master layout, portal shells, topbars
│   │   ├── partials/         <-- Navigation menus, header cards, footers
│   │   └── pages/            <-- Individual role panels & interactive pages
│   ├── 📁 css/               <-- Lumora theme stylesheets & design system
│   ├── 📁 js/                <-- Interactive charts, modals, and datatables
│   ├── 📁 images/            <-- Lumora badges, crests, logos, and portraits
│   ├── 📁 assets/            <-- Complete static asset library
│   └── 📁 sass/              <-- SCSS stylesheets & theme source files
└── 📁 backend/               <-- SINGLE SOURCE OF TRUTH (APIs & Database)
```

---

## 🏛️ All 9 Role Portals in `frontend/views/pages/`

Every user role in the institution has dedicated views located in `frontend/views/pages/`:

| Role Folder | Target User | Key Pages & Features |
|:---|:---|:---|
| `software_owner/` | **Raghav Sharma** | SaaS cockpit, institution licensing, recurring revenue, audit logs |
| `account_manager/` | Account Managers | Client school census, role credential management, security resets |
| `school_owner/` | School Owner / Chancellor | Institutional overview, branding studio, fee concessions, decrees |
| `principal/` | Principal / Headmaster | Result publication gates, honor rolls, faculty leave approvals |
| `teacher/` | Teachers / Faculty | Gradebook radar, daily attendance, lesson plans, assignments |
| `student/` | Students | Term marksheets, exam timetables, homework submissions, fees |
| `parent/` | Parents & Guardians | Multi-child switcher, marksheet downloads, fee vouchers, notices |
| `accountant/` | Bursars & Accountants | Fee invoice collection, locked receipts, scratch-card PINs |
| `librarian/` | Librarians | Book catalog, circulation desk, lending records, return audits |

---

## 🔄 How Web Changes Instantly Reflect on the Mobile APK

When an administrator, teacher, or parent changes anything on the Web:
1. **User Action:** The Web UI submits a form or AJAX request (e.g., a teacher marks attendance or an accountant issues a fee receipt).
2. **Backend Storage:** The request is sent to `backend/controllers`, validated against security policies, and written to the SQLite database.
3. **Instant Mobile APK Parity:** 
   - Because the **Mobile APK** and the **Web Interface** connect to the **EXACT SAME BACKEND**, the APK reads the updated database records immediately.
   - There is no delay or separate data copy: both Web and APK share one centralized database.

---

## 🎨 Design System & Customization

- **Theme Stylesheet:** [`frontend/css/lumora-theme.css`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/frontend/css/lumora-theme.css)
- **Branding Assets:** [`frontend/images/`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/frontend/images/)
- **Custom Scripts:** [`frontend/js/custom.js`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/frontend/js/custom.js)
