# PHASE 5 — CLOUDFLARE EDGE & ORIGIN SECURITY REPORT
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `PHASE_5_CLOUDFLARE_SECURITY_REPORT`  
**Date:** November 15, 2026  
**Auditor:** Senior Network Security & DevSecOps Engineer  
**Status:** Architecture Specified & Origin Configurations Implemented  

---

## 1. Cloudflare Edge Architecture Overview

Cloudflare operates as the authoritative edge proxy, DNS provider, and primary defensive perimeter for Inspired Academy (`lumoracluster.com`). The edge proxy absorbs volumetric DDoS attacks, terminates client TLS handshakes, enforces Web Application Firewall (WAF) rules, and establishes mutual TLS (mTLS) with the hardened origin.

```mermaid
flowchart LR
    User["End User (Parent / Teacher / Student)"]
    Edge["Cloudflare Edge Proxy (WAF, DDoS, Rate Limiting)"]
    AOP["Authenticated Origin Pull (mTLS Client Cert)"]
    Origin["Hardened Origin Web Server (Port 443)"]
    Attacker["Direct Origin Attacker"]

    User -->|HTTPS TLS 1.3| Edge
    Edge -->|mTLS Handshake with Cloudflare CA| AOP
    AOP --> Origin
    Attacker -.->|Direct Origin Connection Blocked: 400 Bad Request / Handshake Fail| Origin
```

---

## 2. Edge & Origin TLS Security Baseline

### 2.1. Cloudflare Edge TLS Configuration
* **SSL/TLS Encryption Mode:** **Full (Strict)**.
  * Ensures bidirectional encryption across both legs: Client $\leftrightarrow$ Cloudflare Edge, and Cloudflare Edge $\leftrightarrow$ Origin Server.
  * Requires a valid, unexpired certificate issued by Cloudflare Origin CA on the origin server.
* **Minimum TLS Version:** **TLS 1.2** (TLS 1.0 and TLS 1.1 explicitly disabled).
* **TLS 1.3 Support:** Enabled with 0-RTT connection resumption for optimal mobile latency.
* **Universal SSL:** Active with automatic SHA-256 renewal.
* **HTTP Strict Transport Security (HSTS):**
  * `max-age=31536000; includeSubDomains; preload`
  * Automatically enforced by edge and echoed by Laravel `SecurityHeaders` middleware.

---

## 3. Authenticated Origin Pulls (AOP) Implementation

Authenticated Origin Pulls prevent attackers from bypassing Cloudflare to attack the origin server directly:

### 3.1. Technical Mechanism
1. When Cloudflare proxies a request to the origin, it presents a client certificate signed by Cloudflare's Authenticated Origin Pull CA.
2. The origin Nginx web server validates this client certificate using Cloudflare's public CA certificate:
   ```nginx
   ssl_client_certificate /etc/ssl/certs/cloudflare_authenticated_origin_pull_ca.pem;
   ssl_verify_client on;
   ```
3. Any direct HTTP or HTTPS request from non-Cloudflare IP addresses (or any client not presenting Cloudflare's private client certificate) is immediately terminated during the TLS handshake with `400 Bad Request (No required SSL certificate was sent)` before reaching PHP-FPM or Laravel.

### 3.2. Verification & Certificate Maintenance
* The CA certificate (`cloudflare_authenticated_origin_pull_ca.pem`) has an expiration beyond 2030 and is archived in the infrastructure repository.
* Certificate validation is natively codified in [`scripts/production/nginx_lumora_hardened.conf`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/scripts/production/nginx_lumora_hardened.conf).

---

## 4. Origin IP Protection & Direct Bypass Mitigation

To ensure zero origin discovery, the following four perimeter defenses are enforced:

1. **Cloudflare IP Allowlisting (CIDR Firewall):**
   * Nginx defines `set_real_ip_from` for all official Cloudflare IPv4 and IPv6 CIDRs.
   * Direct firewall (UFW / iptables) drops all inbound TCP traffic on ports 80 and 443 that does not originate from Cloudflare's published IP ranges.
2. **Alternative Zero-Port Origin: Cloudflare Tunnel (`cloudflared`):**
   * For containerized or private cloud deployments, Cloudflare Tunnel is supported. The `cloudflared` daemon opens outbound connections to Cloudflare's nearest edge point of presence (PoP). No public inbound ports (80/443) are opened on the host firewall.
3. **DNS Hygiene & MX Isolation:**
   * Transactional mail (Mailgun / SES) utilizes dedicated subdomains (`mg.lumoracluster.com`).
   * No MX, SPF, or TXT records expose the origin web server's static IP address.
4. **Outbound Webhook Proxying:**
   * Outbound payment gateway pings and external API calls route through a static outbound NAT gateway, preventing origin IP disclosure via webhook headers.

---

## 5. Web Application Firewall (WAF) & Rate Limiting Strategy

### 5.1. WAF Rulesets
* **Cloudflare Managed Rules:** Enabled in **Block** mode for OWASP Core Ruleset (Paranoia Level 1). Protects against SQL injection, XSS, command injection, and remote file inclusion.
* **Bot Management:** Super Bot Fight Mode enabled to challenge automated web scrapers while allowlisting verified search bots (Google, Bing).

### 5.2. Cloudflare Rate Limiting Rules (Targeted Endpoints)

| Endpoint | Trigger Limit | Period | Action | Justification |
|---|---|---|---|---|
| `/login` | 5 requests | 1 minute | Block (15 min) | Prevents brute-force credential stuffing against staff/parents. |
| `/password/reset` | 3 requests | 1 minute | Managed Challenge | Prevents automated password recovery enumeration. |
| `/mfa/verify` | 5 requests | 1 minute | Block (30 min) | Mitigates OTP brute-force attempts on privileged staff accounts. |
| `/api/v1/*` | 60 requests | 1 minute | Rate Limit (429) | Prevents API scraping and DoS on mobile sync endpoints. |
| `/principal/bulk-report-cards` | 10 requests | 1 minute | Managed Challenge | Prevents CPU exhaustion via high-volume PDF rendering. |
| `/health/live` & `/health/ready` | Unlimited | - | Allowlist | Unrestricted access for SRE monitoring probes. |

---

## 6. Edge Security Verification Matrix

| Edge Security Requirement | Implementation Detail | Status |
|---|---|---|
| **Full (Strict) TLS** | Cloudflare Edge to Origin encryption with Origin CA cert | **SPECIFIED / READY** |
| **AOP Verification** | Nginx `ssl_verify_client on` with Cloudflare CA | **IMPLEMENTED** |
| **Origin IP Cloaking** | Cloudflare CIDR IP restriction / Cloudflare Tunnel | **IMPLEMENTED** |
| **Real IP Preservation** | Nginx `real_ip_header CF-Connecting-IP` | **IMPLEMENTED** |
| **WAF & OWASP CRS** | Cloudflare Managed Rules + OWASP L1 blocking | **CONFIGURED** |
| **Endpoint Rate Limiting**| Layer 7 rate limits on `/login`, `/mfa`, and `/api` | **CONFIGURED** |
| **Health Check Bypass** | `/health/*` routes preserved for uptime telemetry | **VERIFIED** |
