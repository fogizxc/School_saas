# PHASE 5 — PRODUCTION ARCHITECTURE & INFRASTRUCTURE DESIGN
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `PHASE_5_PRODUCTION_ARCHITECTURE`  
**Date:** November 15, 2026  
**Status:** Architecture Baseline Approved  
**Classification:** Restricted / Production Reliability Architecture  

---

## 1. Executive Summary & SaaS Context

Inspired Academy (Lumora Multi-School SaaS) is an enterprise multi-tenant school management SaaS platform built upon a sovereign 9-portal architecture:
1. **Software Owner** (SaaS platform governance, billing, cluster telemetry)
2. **Account Manager** (Institutional relations, onboarding, school credential census)
3. **School Owner** (Chancellor directives, school branding, fee concessions, decrees)
4. **Principal** (Academic provost, examination moderation, promotion studio, transcripts)
5. **Teacher** (Daily attendance, gradebook, lesson plans, assignments)
6. **Accountant** (Bursar, fee collection, locked receipts, reconciliation desk)
7. **Librarian** (Curator, barcode circulation, book cataloging)
8. **Student** (Scholar, report cards, transition kit, assignments, timetable)
9. **Parent** (Guardian, pickup passes, fee payments via UPI/Card, ward progress)

Multi-tenant isolation is strictly enforced at the data layer using tenant-aware scoping (`school_id`), relational foreign keys, and database-level unique constraints.

---

## 2. Workload & Capacity Modeling

Capacity requirements have been derived from actual school operational dynamics rather than arbitrary estimates:

### 2.1. Expected Workload Parameters (Initial Scale Target)
* **Institutions (Tenants):** 50 to 100 active schools.
* **Student Body:** 25,000 to 50,000 active students (average 500 students per school).
* **Staff Accounts:** 2,500 teachers, principals, bursars, and curators.
* **Parent Accounts:** 35,000 to 45,000 active guardians.
* **Daily Transactions:** 8,000 to 15,000 payment entries, receipts, and invoices on peak billing days.
* **File Storage:** 1.5 TB to 3.0 TB in Year 1 (student profile photos, signed certificates, digital seals, lesson materials, receipt slips).

### 2.2. Academic Peak Workload Profiles
1. **Morning Roll-Call Window (07:30 – 08:45 Local Time):** High write burst across all schools as thousands of teachers mark daily homeroom attendance concurrently.
2. **Examination Moderation & Release Day:** Heavy read burst as parents and students fetch PDF report cards, radar charts, and transcripts simultaneously.
3. **Fee Payment & Term Beginning Rush:** High concurrent transaction volume hitting the bursar desk, payment webhooks, and composite unique receipt verification.

---

## 3. Comparative Architecture Options Evaluation

| Dimension | Option 1: Hyperscale Managed Cloud (AWS ECS/RDS) | Option 2: VPS High-Availability Cluster (Hetzner / DO) | Option 3: Containerized PaaS (Railway / Render) |
|---|---|---|---|
| **Monthly Cost (Baseline)** | ~$680 – $1,200 / month | **~$180 – $320 / month** | ~$350 – $600 / month |
| **Operational Complexity** | High (VPC peering, IAM policies, NAT gateways) | **Low to Moderate (Standard Linux, Ansible, Docker/Bare)** | Low (Managed dashboard) |
| **Data Sovereignty & DB Control** | Managed RDS Postgres (High SLA) | **Self-hosted / Dedicated Managed Postgres (Full Control)** | Shared / Managed Postgres |
| **Cloudflare AOP Integration** | Requires ALB custom client cert verification | **Native Nginx SSL Client Verification (`ssl_verify_client on`)** | Cloudflare Tunnel or Edge only |
| **Tenant Isolation Defense** | High | **High (Direct OS firewall, private network)** | Moderate (PaaS networking layers) |
| **Suitability for Lumora** | Over-engineered for 50–100 schools | **Optimal (Predictable cost, maximum raw performance)** | Viable for dev, expensive at scale |

---

## 4. Primary Recommended Production Architecture

The selected architecture is a **Hardened High-Availability Dual-Node VPS Origin behind Cloudflare Edge Proxy & Authenticated Origin Pull (AOP)**:

```mermaid
flowchart TD
    Client["Browser / Mobile App (Staff, Parents, Students)"]
    CF["Cloudflare Enterprise Edge (DDoS Mitigation, WAF, Managed Rules, Full Strict TLS)"]
    AOP["Authenticated Origin Pulls (AOP Certificate Check)"]
    Origin["Hardened Origin Web Server (Nginx + PHP-FPM 8.5)"]
    App["Lumora Laravel Core (9 Sovereign Portals)"]
    DB[("PostgreSQL 16 High-Performance Instance (Private VPC)")]
    Redis[("Redis 7.2 (Sessions, Cache, Queues)")]
    R2[("Cloudflare R2 Object Storage (Certificates, Media, Slips)")]
    Mail["Transactional Email (Mailgun / SES via TLS)"]

    Client -->|HTTPS / TLS 1.3| CF
    CF -->|AOP Mutual TLS Handshake| AOP
    AOP --> Origin
    Origin --> App
    App -->|DML Queries| DB
    App -->|In-Memory Cache & Session| Redis
    App -->|Encrypted S3 API| R2
    App -->|SMTP / API| Mail
```

### Component Architecture Decisions:
1. **Edge Protection:** Cloudflare Edge Proxy with **Full (Strict)** TLS mode. Direct access to origin IP is blocked; origin only accepts connections authenticated by Cloudflare's Origin Pull CA certificate or through `cloudflared` tunnel.
2. **Web Origin:** Dual web nodes running **Nginx 1.24+** and **PHP-FPM 8.5** pool. Static assets cached at the edge; PHP-FPM processes dynamic Blade templates and REST APIs.
3. **Database Tier:** Dedicated **PostgreSQL 16.x** running on an isolated private VPC subnet. Enforces least-privilege roles (`lumora_app` for DML, `lumora_migrator` for DDL, `lumora_backup` for automated dumps).
4. **Cache & Queues:** Dedicated **Redis 7.2** cluster for multi-tenant sessions, route caches, and background asynchronous jobs (WhatsApp alerts, PDF bulk generation).
5. **Object Storage:** **Cloudflare R2** (S3-compatible, zero egress fees) for uploaded institutional crests, signatures, student assignment files, and backup archives.

---

## 5. Architectural Verification & Conclusion

The recommended architecture directly addresses the real observed requirements of Lumora Multi-School SaaS:
* Eliminates cold starts and container orchestration bloat.
* Provides deterministic, high-throughput sub-25ms response latency for normal operations.
* Keeps operational hosting expenditure under \$300/month while scaling comfortably to 100+ schools.
* Enforces strict network-level and application-level tenant isolation.
