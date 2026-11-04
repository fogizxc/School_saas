## **Lumora Cluster — School Management System**

**Lumora Cluster** is a unified multi-tenant institutional school management platform developed by **Raghav Sharma**. Built on Laravel 8/PHP 8.2 with high-performance multi-school administrative capabilities.

**SCREENSHOTS** 

**Dashboard**
<img src="https://i.ibb.co/D4T0z6T/dashboard.png" alt="dashboard" border="0">

**Login**
<img src="https://i.ibb.co/Rh1Bfwk/login.png" alt="login" border="0">

**Student Marksheet**
<img src="https://i.ibb.co/GCgv5ZR/marksheet.png" alt="marksheet" border="0">

**System Settings**
<img src="https://i.ibb.co/Kmrhw69/system-settings.png" alt="system-settings" border="0">

**Print Marksheet**
<div style="clear: both"> </div>
<img src="https://i.ibb.co/5c1GHCj/capture-20210530-115521-crop.png" alt="print-marksheet">

**Print Tabulation Sheet & Marksheet**
<img src="https://i.ibb.co/QmscPfn/capture-20210530-115802.png" alt="tabulation-sheet" border="0">

<hr />  

There are 9 specialized roles for institutional governance:
 
- Software Owner (Raghav Sharma)
- Super Admin
- School Owner
- Principal / Head of School
- Administrator
- Accountant
- Teacher
- Student
- Parent

**Requirements** 

Check Laravel 8 Requirements: https://laravel.com/docs/8.x

**Installation**
- Install dependencies (`composer install`)
- Set Database Credentials & App Settings in `.env`
- Migrate Database (`php artisan migrate`)
- Database seed (`php artisan db:seed`)

**Login Credentials**
After seeding, default administrative credentials:

| Account Type | Username | Email | Password |
| :--- | :--- | :--- | :--- |
| Super Admin | raghav | raghav@lumoracluster.com | lumora123 |
| School Owner | school_owner | owner@school.test | lumora123 |
| Principal | principal | principal@school.test | lumora123 |
| Admin | admin | admin@admin.com | lumora123 |
| Teacher | teacher | teacher@teacher.com | lumora123 |
| Parent | parent | parent@parent.com | lumora123 |
| Accountant | accountant | accountant@accountant.com | lumora123 |
| Student | student | student@student.com | lumora123 |

#### **FUNCTIONS OF ACCOUNTS** 

**-- SUPER ADMIN / SOFTWARE OWNER (Raghav Sharma)**
- Multi-school tenancy provisioning and domain management
- System-wide security enforcement & cross-tenant isolation
- Universal auditing and administrative controls

**-- SCHOOL OWNER**
- Campus oversight, finances, and executive board dossiers
- Institutional performance and high-level approvals

**-- PRINCIPAL / HEAD OF SCHOOL**
- Academic syllabus oversight, disciplinary registries, teacher evaluations
- Daily student attendance surveillance and term result approvals

**-- ADMINISTRATORS**
- Manage students, class structures, sections, and subjects
- Manage exam schedules, grading schemes, and report cards
- Manage institutional announcements and academic calendar

**-- ACCOUNTANT**
- Manage fee collections, receipt vouchers, bank reconciliation, and audit logs
- Print tamper-proof official payment receipts

**-- TEACHER**
- Manage assigned classes and subjects, record marks and homework assignments
- Track daily attendance, lesson plans, and homeroom thoughts

**-- STUDENT & PARENT**
- View timetable, marks, report cards, fee status, and campus announcements

### **Security Vulnerabilities**
If you discover a security vulnerability within Lumora Cluster, please contact **Raghav Sharma** directly at `security@lumoracluster.com`.

### **Contact & Ownership**
- **Creator & Owner:** Raghav Sharma
- **Brand:** Lumora Cluster
- **Country:** India
- **Phone:** +91 98765 43210
- **Email:** contact@lumoracluster.com
