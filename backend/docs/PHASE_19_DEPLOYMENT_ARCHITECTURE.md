# Inspired Academy (Lumora Multi-School SaaS)
# Phase 19 — Production Deployment Architecture & Hosting Specification

**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document Reference:** `backend/docs/PHASE_19_DEPLOYMENT_ARCHITECTURE.md`  
**Phase:** 19 Enterprise Staging, Infrastructure Hardening, Scalability & Disaster Recovery  
**Status:** ARCHITECTURALLY SPECIFIED & VALIDATED  
**Date:** November 2026  

---

## 1. Executive Summary & Topology Overview

Inspired Academy (Lumora) is engineered as a decoupled SaaS platform where the client presentation layer and the centralized API business layer are independently built, hosted, scaled, and deployed.

```mermaid
flowchart TD
    Users["Web & Mobile End-Users"]
    CF["Cloudflare Enterprise Edge<br/>DNS • WAF • Full Strict TLS • DDoS Shield"]
    
    subgraph Public Ingress
        CF
    end
    
    subgraph Frontend Tier
        FE["Decoupled Web Client<br/>app.lumoracluster.com<br/>Static CDN / Cloudflare Pages / S3"]
    end
    
    subgraph Backend Origin Tier
        Nginx["Nginx Reverse Proxy<br/>api.lumoracluster.com<br/>AOP / Cloudflare Tunnel Ingress"]
        FPM["PHP 8.5.12 FPM<br/>Laravel Framework 13.42.0<br/>Zend OPcache + JIT Active"]
        Workers["Queue Workers<br/>php artisan queue:work redis"]
        Scheduler["Artisan Scheduler<br/>php artisan schedule:work"]
    end
    
    subgraph Private Services VPC - No Public Access
        PG["Centralized Database<br/>PostgreSQL 16.15/16.16 (Port 5432)<br/>Pessimistic Row Locking"]
        Redis["Cache & Message Broker<br/>Redis 7 (Port 6379)<br/>Auth Required • Appendonly"]
        Storage["Private Document Storage<br/>Cloudflare R2 / AWS S3<br/>SHA-256 Hashed Documents"]
    end
    
    subgraph Backup & Disaster Recovery
        DR["Encrypted Offsite Backups<br/>AES-256-CBC • SHA-256 Checksums<br/>Target Recovery DB: lumora_dr_recovery_test"]
    end

    Users --> CF
    CF -- "Static Assets (Cached)" --> FE
    CF -- "REST API Traffic (Bearer Token)" --> Nginx
    FE -- "X-School-ID + Bearer API Requests" --> CF
    Nginx --> FPM
    FPM --> PG
    FPM --> Redis
    FPM --> Storage
    Workers --> Redis
    Workers --> PG
    Scheduler --> Redis
    Scheduler --> PG
    PG -. "Automated Base Dump + WAL" .-> DR
```

---

## 2. Decoupled Tier Architecture

### 2.1 Presentation Tier (`frontend/`)
- **Domain:** `app.lumoracluster.com`
- **Hosting Strategy:** Provider-neutral static edge hosting (Cloudflare Pages, AWS S3/CloudFront, Netlify, or Nginx static server).
- **Security Boundaries:**
  - Zero database connections.
  - Zero server-side environment secrets or payment private keys.
  - No server-side authorization assumptions.
  - Dynamic API endpoint resolution via `process.env.MIX_API_URL` or `window.__LUMORA_API_URL__` (defaults to `/api/v1`).
  - Hardened Progressive Web App (PWA) service worker (`sw.js`) that strictly bypasses caching for all `/api/*`, `/oauth/*`, and requests bearing `Authorization` headers.

### 2.2 Backend Origin Tier (`backend/`)
- **Domain:** `api.lumoracluster.com`
- **Hosting Strategy:** Dedicated Linux VPS or container cluster running PHP 8.5.12 FPM with Nginx reverse proxy.
- **Framework:** Laravel Framework 13.42.0.
- **Security Boundaries:**
  - Sole authorized client communicating directly with PostgreSQL 16 and Redis.
  - Multi-tenant `SchoolScope` fail-closed database query isolation.
  - SHA-256 multi-device API session tokens (`ApiDeviceToken`).
  - AES-256-CBC encrypted 2FA TOTP secrets.
  - Dual Razorpay HMAC-SHA256 signature verification for order captures and webhook events.

---

## 3. Hosting Model Evaluation & Cost/Complexity Comparison

To assist the platform owner in selecting the target cloud infrastructure, the primary deployment models are evaluated below:

| Dimension | Option 1: VPS with Nginx & PHP-FPM (e.g. Hetzner / DigitalOcean) | Option 2: Managed Container (e.g. AWS ECS / Fly.io / Railway) | Option 3: Full Serverless / PaaS (e.g. Laravel Vapor / AWS Lambda) |
| :--- | :--- | :--- | :--- |
| **Operational Complexity** | Moderate (Standard Linux sysadmin, systemd workers) | Low-to-Moderate (Docker images, declarative configs) | High (Database proxy tuning, binary compilation for PHP 8.5) |
| **Availability / HA** | Single-instance baseline; HA requires load-balanced pool | Automated multi-zone container restart & scaling | Native AWS multi-AZ scaling |
| **PHP 8.5 Support** | Native Homebrew / Ondřej Surý PPA packages | Custom Alpine Dockerfile (provided in `deployment/docker/`) | Dependent on AWS custom runtime layers |
| **PostgreSQL Model** | Managed PostgreSQL 16 or co-located private cluster | Managed DB (e.g. AWS RDS / Neon / Supabase) | Managed DB with connection pooler (PgBouncer) |
| **Redis Model** | Dedicated Redis 7 instance with password auth | Managed Redis (e.g. AWS ElastiCache / Upstash) | Upstash / Managed ElastiCache |
| **Monthly Cost Profile** | **Lowest** (~$40–$120/mo for 50–100 schools) | **Moderate** (~$80–$250/mo) | **Variable / Higher** (~$150–$500+/mo based on invocations) |
| **Recommended Path** | **Recommended for Initial Staging & Production** | **Recommended for High-Concurrency Scaling** | Optional future consideration |

---

## 4. Origin Protection Strategy

Per Section 6.2, two mutual-exclusive origin protection models are provided:

1. **Option A — Authenticated Origin Pulls (AOP):**
   - Configured in `backend/deployment/cloudflare/authenticated-origin-pull.conf`.
   - Nginx validates Cloudflare’s Origin CA certificate on TLS client connections.
   - Origin firewall rejects direct non-Cloudflare public IP traffic.
2. **Option B — Cloudflare Tunnel (`cloudflared`) [RECOMMENDED]:**
   - Configured in `backend/deployment/cloudflare/cloudflared.yml`.
   - Zero public inbound listening ports required on the origin server.
   - Outbound lightweight daemon connects encrypted tunnels to Cloudflare edge.
   - Eliminates direct-origin IP discovery, DDoS bypasses, and port scans completely.

---

## 5. Network Port & Firewall Allocation

| Service / Port | Interface Binding | Inbound Access Rule | Protocol |
| :--- | :--- | :--- | :--- |
| **Nginx (HTTP/S)** | `127.0.0.1` (via Tunnel) or Cloudflare IPs (via AOP) | Restricted to Cloudflare Tunnel or Edge IPs | TCP / 80, 443 |
| **PHP-FPM** | `127.0.0.1:9000` or unix socket `/run/php/php8.5-fpm.sock` | Local Nginx FastCGI only | FastCGI |
| **PostgreSQL** | `127.0.0.1:5432` or Private VPC CIDR (`10.0.0.0/16`) | Backend application hosts only; NO PUBLIC BIND | TCP / 5432 |
| **Redis** | `127.0.0.1:6379` or Private VPC CIDR | Backend application hosts only; password protected | TCP / 6379 |
| **SSH** | Bastion / Tailscale / Specific Admin IP | Restricted to authorized engineering keys | TCP / 22 |

**Acceptance Sign-Off:** The deployment architecture maintains strict physical and logical decoupling, private database access, zero-trust edge protection, and provider-neutral deployment artifacts.
