# Cloudflare Production Origin Security & Hardening Checklist
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `CLOUDFLARE_ORIGIN_FINAL_CHECKLIST`  
**Date:** November 2026  
**Auditor:** Principal Cloud Security Architect  
**Scope:** Segregation of Application-Level Code Controls from Edge Infrastructure Configurations  

---

## 1. Executive Summary & Verification Boundaries

A rigorous security audit mandates distinguishing controls that can be verified inside the application repository from those requiring direct access to hosting infrastructure and Cloudflare Dashboard settings:

* **Application-Level Controls (VERIFIED in Codebase):**
  * Strict proxy trust configuration in [`app/Http/Middleware/TrustProxies.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/app/Http/Middleware/TrustProxies.php).
  * Client IP resolution via `CF-Connecting-IP` rather than unvalidated `X-Forwarded-For`.
  * Security response headers (HSTS, CSP, X-Frame-Options) in [`app/Http/Middleware/SecurityHeaders.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/app/Http/Middleware/SecurityHeaders.php).
  * Session cookie `Secure` and `SameSite` flags in [`config/session.php`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/config/session.php).
* **Edge & Infrastructure Controls (Awaiting Hosting Admin Configuration):**
  * Full (Strict) SSL/TLS encryption mode.
  * Authenticated Origin Pulls (AOP) with Cloudflare Origin CA certificate.
  * Origin server firewall IP restriction (`https://www.cloudflare.com/ips/`).
  * Cloudflare Tunnel (`cloudflared`) to eliminate public IP exposure entirely.

---

## 2. Infrastructure Operations Checklist for Hosting Administrator

### Step 1: Full (Strict) SSL/TLS Encryption
* [ ] Log in to Cloudflare Dashboard > **SSL/TLS** > **Overview**.
* [ ] Set encryption mode to **Full (strict)**.
* [ ] *Rationale:* Ensures complete end-to-end encryption between visitor, Cloudflare Edge, and origin web server with valid TLS certificate verification.

### Step 2: Authenticated Origin Pulls (AOP)
* [ ] Navigate to **SSL/TLS** > **Origin Server** > **Authenticated Origin Pulls**.
* [ ] Toggle **Authenticated Origin Pulls** to **ON**.
* [ ] Download the official Cloudflare Origin Pull CA certificate (`origin-pull-ca.pem`):
  ```bash
  curl -s https://developers.cloudflare.com/ssl/static/authenticated_origin_pull_ca.pem -o /etc/ssl/certs/cloudflare-aop.pem
  ```
* [ ] Configure Web Server (Nginx configuration snippet):
  ```nginx
  server {
      listen 443 ssl http2;
      server_name lumoracluster.com *.lumoracluster.com;

      ssl_certificate /etc/ssl/certs/lumora_origin.crt;
      ssl_certificate_key /etc/ssl/private/lumora_origin.key;

      # Authenticated Origin Pull configuration
      ssl_client_certificate /etc/ssl/certs/cloudflare-aop.pem;
      ssl_verify_client on;

      location / {
          proxy_pass http://127.0.0.1:8000;
          proxy_set_header Host $host;
          proxy_set_header X-Real-IP $http_cf_connecting_ip;
          proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
          proxy_set_header X-Forwarded-Proto https;
      }
  }
  ```
* [ ] *Verification Procedure:* Probe the origin IP directly via `curl -k https://<ORIGIN_IP>`. Expected result: **400 Bad Request (No required SSL certificate was sent)**.

### Step 3: Origin Firewall IP Allowlist or Cloudflare Tunnel
* **Option A (Cloudflare Tunnel — Recommended):**
  * [ ] Deploy `cloudflared` daemon on origin server.
  * [ ] Close ports 80 and 443 entirely on the origin firewall; route all HTTP traffic via secure outbound tunnel.
* **Option B (Firewall Allowlist):**
  * [ ] Restrict ingress ports 80 and 443 exclusively to Cloudflare IP ranges (`ufw` or AWS Security Groups):
    ```bash
    for ip in $(curl -s https://www.cloudflare.com/ips-v4); do ufw allow proto tcp from $ip to any port 80,443; done
    for ip in $(curl -s https://www.cloudflare.com/ips-v6); do ufw allow proto tcp from $ip to any port 80,443; done
    ufw reload
    ```

### Step 4: Web Application Firewall (WAF) & Rate Limiting
* [ ] Enable **Cloudflare Managed Ruleset** and **OWASP Core Ruleset** at Paranoia Level 2.
* [ ] Configure Edge Rate Limiting on authentication endpoints:
  * URL: `/login` | Threshold: 10 requests / 1 minute | Action: Managed Challenge.
  * URL: `/password/reset` | Threshold: 5 requests / 1 minute | Action: Block.

---

## 3. Verification Matrix

| Security Layer | Requirement | Verification Source | Current Status |
|---|---|---|---|
| Application | Proxy Trust & Client IP | Code inspection: `TrustProxies.php` | **VERIFIED IN CODE** |
| Application | Security Response Headers | Code inspection: `SecurityHeaders.php` | **VERIFIED IN CODE** |
| Edge Infrastructure | Full (Strict) TLS | Cloudflare SSL Dashboard | **PENDING HOSTING ACCESS** |
| Edge Infrastructure | Authenticated Origin Pulls | Web server `ssl_verify_client on` | **PENDING HOSTING ACCESS** |
| Edge Infrastructure | Origin IP Cloaking | Firewall allowlist / `cloudflared` | **PENDING HOSTING ACCESS** |
| Edge Infrastructure | WAF & Edge Rate Limiting | Cloudflare WAF Rules | **PENDING HOSTING ACCESS** |
