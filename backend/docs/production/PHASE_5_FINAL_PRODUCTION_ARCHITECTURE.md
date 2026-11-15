# PHASE 5 FINAL — PRODUCTION ARCHITECTURE & TARGET TOPOLOGY SPECIFICATION
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `PHASE_5_FINAL_PRODUCTION_ARCHITECTURE`  
**Date:** November 15, 2026  
**Auditor:** Principal Cloud Infrastructure Architect & SRE Lead  
**Status:** Approved Target Baseline  

---

## 1. Executive Summary & SaaS Topology

Inspired Academy (Lumora Multi-School SaaS) delivers centralized institutional management across **nine sovereign operational portals** operating on a unified relational database:

1. **Software Owner:** SaaS platform licensing, subscription billing, and infrastructure telemetry.
2. **Account Manager:** Institutional client relations, school credential census, and onboarding.
3. **School Owner:** Chancellor decrees, emergency broadcasts, fee concessions, and school branding.
4. **Principal:** Academic provost desk, exam moderation, promotion studio, and cumulative transcripts.
5. **Teacher:** Daily homeroom attendance, subject gradebook, lesson plans, and assignments.
6. **Accountant:** Bursar cashier desk, fee collection, locked receipts, and payment reconciliation.
7. **Librarian:** Catalog curator, barcode circulation, and book reservation tracking.
8. **Student:** Academic marksheet carousel, transition kits, assignments, and timetable.
9. **Parent:** Ward progress, fee payments via UPI/Card, pickup passes, and attendance tracking.

The target production topology establishes **ONE CENTRALIZED BACKEND** with **ONE CENTRALIZED DATABASE**, strictly enforcing mathematical multi-tenant data isolation via `school_id` foreign keys and global query scopes.

```mermaid
flowchart TD
    Client["Clients: Browser, Next.js SPA, Android APK, iOS App"]
    Edge["Cloudflare Enterprise Edge (DDoS Shield, WAF, Managed Rules, Full Strict TLS)"]
    AOP["Authenticated Origin Pull (Mutual TLS with Cloudflare CA)"]
    Web1["Primary Web Origin Node (Nginx 1.24 + PHP-FPM 8.5 Pool)"]
    Web2["Standby Web Origin Node (Hot Spare / Failover)"]
    DB[("PostgreSQL 16 Enterprise Instance (Private VPC Subnet)")]
    Redis[("Redis 7.2 In-Memory Cluster (Cache, Sessions, Queues)")]
    R2[("Cloudflare R2 Object Storage (Certificates, Student Media, Slips)")]
    Mail["Transactional Mail Egress (Mailgun / SES via TLS)"]

    Client -->|HTTPS TLS 1.3| Edge
    Edge -->|mTLS Handshake| AOP
    AOP --> Web1
    AOP -.->|Failover| Web2
    Web1 -->|Least-Privilege DML| DB
    Web2 -->|Least-Privilege DML| DB
    Web1 -->|Multi-Tenant Session & Cache| Redis
    Web1 -->|Encrypted S3 Media API| R2
    Web1 -->|SMTP / API| Mail
```

---

## 2. Infrastructure Component Allocation

| Subsystem | Specification & Runtime | Purpose & Architectural Justification |
|---|---|---|
| **Edge Proxy** | Cloudflare Enterprise Edge | Terminates public TLS 1.3, absorbs volumetric DDoS, executes WAF inspection, and enforces Layer 7 rate limits. |
| **Origin Transport** | Authenticated Origin Pull (AOP) | Mutual TLS verification ensuring the origin server accepts HTTP requests exclusively from Cloudflare. Direct internet traffic is dropped. |
| **Web Origin Tier** | Dual-node VPS (8 vCPU, 16 GB RAM) | Runs Nginx 1.24 and hardened PHP-FPM 8.5 pool. Delivers sub-25ms response times with zero container orchestration overhead. |
| **Database Tier** | Dedicated PostgreSQL 16 (4 vCPU, 16 GB RAM) | Isolated on private VPC subnet. Enforces relational schema, composite unique payment indexes, and least-privilege roles. |
| **Cache & Session** | Redis 7.2 (2 vCPU, 4 GB RAM) | Fast in-memory tenant session storage, distributed rate limiting, and asynchronous queue workers. |
| **Media Storage** | Cloudflare R2 Object Storage | S3-compatible, zero-egress fee storage for uploaded crests, digital seals, student assignment PDFs, and immutable DR backups. |
| **Mail Delivery** | Mailgun / AWS SES | Transactional notification delivery with authenticated SPF, DKIM, and DMARC enforcement. |

---

## 3. Multi-Client Readiness Architecture

The backend architecture is structured to support future decoupled user interfaces without modifying business logic:
* **Web Frontend:** Decoupled Next.js application consuming JSON endpoints via `/api/v1/` using Sanctum cookie sessions with strict CORS.
* **Mobile Clients:** Native Android APK and iOS applications authenticated via personal bearer access tokens, connecting to versioned endpoints (`/api/v1/mobile/*`) with offline delta synchronization.
* **Central Source of Truth:** A single PostgreSQL 16 cluster maintains all tenant data; zero database access is ever exposed directly to client applications.
