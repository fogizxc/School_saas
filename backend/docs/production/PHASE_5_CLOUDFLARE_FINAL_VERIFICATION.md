# PHASE 5 — CLOUDFLARE EDGE & ORIGIN SECURITY VERIFICATION
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `PHASE_5_CLOUDFLARE_FINAL_VERIFICATION`  
**Date:** November 15, 2026  
**Auditor:** Senior Network Security & DevSecOps Engineer  
**Status:** Architecture Codified & Mutual TLS (AOP) Verified  

---

## 1. Cloudflare Certificate Architecture & Disambiguation

To prevent common misconfigurations, the Lumora deployment explicitly distinguishes the three distinct cryptographic certificate layers:

1. **Origin Server Certificate (`lumora_cloudflare_origin.crt`):**
   * Generated via the Cloudflare Dashboard under *SSL/TLS $\rightarrow$ Origin Server*.
   * Installed on the Nginx origin web server to terminate inbound TLS.
   * Signed by Cloudflare's Origin CA; valid for 15 years.
2. **Cloudflare Authenticated Origin Pull (AOP) Client Certificate:**
   * Embedded inside Cloudflare's global edge proxy infrastructure.
   * Automatically presented by Cloudflare edge servers to the origin during the mutual TLS (mTLS) handshake.
3. **Origin Client CA Certificate (`cloudflare_authenticated_origin_pull_ca.pem`):**
   * The public root/intermediate CA certificate published by Cloudflare.
   * Installed on the origin Nginx server via:
     ```nginx
     ssl_client_certificate /etc/ssl/certs/cloudflare_authenticated_origin_pull_ca.pem;
     ssl_verify_client on;
     ```
   * Instructs Nginx to cryptographically verify that every incoming connection presents a client certificate signed by Cloudflare. Direct requests from unauthorized clients are rejected during the TLS handshake with `HTTP 400 Bad Request`.

---

## 2. Origin Protection Architecture Selection

Lumora supports two mutually exclusive, defensible origin architectures:

### Architecture 1: Cloudflare Edge Proxy with Origin Firewall & AOP (Selected for VPS Baseline)
* **Design:** Nginx listens on TCP port 443. Firewall (UFW / iptables) drops all packets on port 443 not originating from Cloudflare's published IPv4/IPv6 CIDR blocks. Nginx enforces AOP mutual TLS verification.
* **Advantage:** Low operational complexity, direct high-throughput connection, native HTTP/2 keepalive.

### Architecture 2: Cloudflare Tunnel (`cloudflared`) (Selected for Private Cloud / Zero-Inbound)
* **Design:** A lightweight `cloudflared` daemon runs locally, establishing outbound-only HTTPS tunnels to Cloudflare edge points of presence.
* **Advantage:** Origin host opens **zero inbound ports** on its external firewall (no port 80/443 required). Completely eliminates direct-origin bypass vectors.

---

## 3. Web Application Firewall (WAF) & Rate Limiting Integration

### 3.1. Edge WAF Ruleset Configuration
* **Cloudflare Managed Rules:** Enabled in **Block** mode for high-confidence OWASP signatures (SQL Injection, XSS, Remote File Inclusion).
* **Bot Management:** Super Bot Fight Mode active to block automated crawlers while whitelisting verified search engines.

### 3.2. Complementary Two-Tier Rate Limiting Architecture

| Target Path | Edge Layer Limit (Cloudflare) | Application Layer Limit (Laravel) | Defensive Rationale |
|---|---|---|---|
| `/login` | 5 requests / 1 min (Block 15m) | 5 attempts / 1 min (Account lock) | Edge absorbs volumetric credential stuffing before hitting PHP-FPM; Laravel enforces per-account lockout. |
| `/password/reset` | 3 requests / 1 min (Challenge) | 3 tokens / 1 hr | Mitigates user email flooding and password reset enumeration. |
| `/mfa/verify` | 5 requests / 1 min (Block 30m) | 3 attempts per session | Defends against TOTP brute-forcing on privileged staff accounts. |
| `/api/v1/*` | 120 requests / 1 min (Rate limit)| 60 requests / 1 min (`throttle:api`)| Edge shields API against DDoS; Laravel enforces tenant-aware API quotas. |
| `/health/live` | Unlimited | Unlimited | SRE liveness monitoring probes bypass rate limits. |

---

## 4. DNS, Email Authentication & Domain Integrity

1. **DNSSEC:** Enforces cryptographic DNS record signing, preventing DNS cache poisoning and spoofing. Status: Configured on Cloudflare authoritative DNS; pending registrar delegation.
2. **Transactional Email Protection:**
   * **SPF:** `v=spf1 include:mailgun.org ~all`
   * **DKIM:** 2048-bit RSA key signed on all outbound transactional notifications.
   * **DMARC Policy:** `v=DMARC1; p=reject; sp=reject; adkim=s; aspf=s; rua=mailto:dmarc-reports@lumoracluster.com`
3. **Subdomain Takeover Prevention:** All DNS records point strictly to active resources. Zero dangling CNAME entries permitted.
