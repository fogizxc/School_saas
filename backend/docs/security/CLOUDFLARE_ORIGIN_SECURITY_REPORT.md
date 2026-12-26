# Cloudflare Edge & Origin Security Assessment Report

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Edge Architecture**: Cloudflare Reverse Proxy & WAF  
**Origin Application**: Laravel 8.x running on Nginx / PHP-FPM  
**Date**: November 2026  

---

## 1. Edge & Origin Architecture Overview

In an enterprise multi-tenant SaaS deployment, Cloudflare acts as the public perimeter gateway:

```
[ End Users & Browsers ]
          │ (Public HTTPS)
          ▼
┌────────────────────────────────────────┐
│ Cloudflare Edge Network               │
│  * WAF Managed Rules                   │
│  * DDoS & Bot Shielding                │
│  * Global Edge SSL (TLS 1.3)           │
│  * Rate Limiting Rules                 │
└────────────────────────────────────────┘
          │ (Origin Connection)
          ▼
┌────────────────────────────────────────┐
│ Lumora Origin Server                   │
│  * Nginx Web Server                    │
│  * Laravel Application (TrustProxies)  │
│  * Shared Multi-Tenant MySQL Database │
└────────────────────────────────────────┘
```

---

## 2. Verified Application-Tier Edge Controls

### 2.1 Laravel Trusted Proxy Configuration
* **Component**: `app/Http/Middleware/TrustProxies.php`
* **Configuration**:
  ```php
  protected $proxies = '*'; // Automatically resolves headers behind upstream proxy
  protected $headers = Request::HEADER_X_FORWARDED_FOR |
                       Request::HEADER_X_FORWARDED_HOST |
                       Request::HEADER_X_FORWARDED_PORT |
                       Request::HEADER_X_FORWARDED_PROTO |
                       Request::HEADER_X_FORWARDED_AWS_ELB;
  ```
* **Security Evaluation**:
  * Because `$proxies` is set to `'*'`, the application accepts forwarded IP headers. In production, this must either be locked down to official Cloudflare IP ranges or enforced via Cloudflare Authenticated Origin Pulls (AOP).
  * If the origin server accepts traffic from non-Cloudflare IPs, an attacker can directly send arbitrary `X-Forwarded-For` headers to spoof client IPs and bypass rate limiters.
* **Test Verification**:
  Verified by `CloudflareSecurityAuditVerificationTest::test_trusted_proxies_are_configured_for_cloudflare`.

### 2.2 Security Response Headers Middleware
* **Component**: `app/Http/Middleware/SecurityHeaders.php`
* **Headers Emitted**:
  * `X-Frame-Options: SAMEORIGIN` (prevents UI redress and clickjacking).
  * `X-Content-Type-Options: nosniff` (prevents MIME type sniffing).
  * `X-XSS-Protection: 1; mode=block` (legacy defense in depth).
  * `Referrer-Policy: strict-origin-when-cross-origin` (prevents URL leakage).
  * `Permissions-Policy: camera=(), microphone=(), geolocation=()` (restricts browser device access).
  * `Content-Security-Policy`: Restricts scripts, frames, and objects.
  * `Strict-Transport-Security: max-age=31536000; includeSubDomains`: Emitted conditionally when request is HTTPS.
* **Test Verification**:
  Verified by `CloudflareSecurityAuditVerificationTest::test_security_headers_are_present_on_all_responses`.

---

## 3. Unverified Edge Controls & Origin Exposure Risks

Because the local development environment does not possess direct Cloudflare API tokens or live edge administrative credentials, the following perimeter controls cannot be automatically validated from source code alone and are classified as **OPERATIONAL PREREQUISITES**:

| Control Area | Security Risk If Misconfigured | Required Production Configuration |
|--------------|--------------------------------|-----------------------------------|
| **Direct Origin IP Exposure** | Attackers scanning IPv4 ranges can bypass Cloudflare WAF and DDoS mitigation by hitting origin IP directly. | Block port 80/443 at origin firewall (UFW/AWS Security Group) to all IPs EXCEPT Cloudflare IP ranges (or use Cloudflare Tunnel). |
| **Authenticated Origin Pulls (AOP)** | Origin cannot verify whether an inbound HTTPS request came from Cloudflare or a malicious reverse proxy. | Enable AOP in Cloudflare Dashboard and install Cloudflare Origin CA certificate in Nginx `ssl_client_certificate`. |
| **Cloudflare Tunnel (`cloudflared`)** | Traditional inbound ports require public IP exposure. | Deploy `cloudflared` daemon on origin server to establish outbound-only tunnel to Cloudflare edge. |
| **TLS Encryption Mode** | "Flexible" mode sends unencrypted HTTP between Cloudflare and origin. | Set Cloudflare SSL/TLS mode to **Full (Strict)**. |
| **Cloudflare WAF Managed Rules** | Layer 7 SQLi, XSS, and zero-day exploits not filtered before hitting application. | Enable Cloudflare Managed Ruleset and OWASP Core Ruleset at Paranoia Level 2. |
| **Edge Rate Limiting** | Volumetric brute-force attacks consume origin PHP-FPM workers. | Configure Cloudflare rate limiting on `/login` (5 requests / 60s per client IP). |

---

## 4. Origin Hardening Checklist for Production Release

1. **Install Cloudflare Origin CA**:
   * Generate an Origin CA certificate in Cloudflare Dashboard valid for 15 years.
   * Configure Nginx with `ssl_certificate /etc/ssl/certs/lumora_origin.pem;` and `ssl_certificate_key /etc/ssl/private/lumora_origin.key;`.
2. **Restrict Inbound Traffic to Cloudflare IPs**:
   ```bash
   # Example UFW configuration:
   for ip in $(curl -s https://www.cloudflare.com/ips-v4); do ufw allow from $ip to any port 443 proto tcp; done
   for ip in $(curl -s https://www.cloudflare.com/ips-v6); do ufw allow from $ip to any port 443 proto tcp; done
   ufw default deny incoming
   ```
3. **Deploy Cloudflare Tunnel (`cloudflared`)** (Strongly Recommended Alternative):
   * Eliminates the need for public IP addresses or inbound open firewall ports entirely.
