# PHASE 5 — SERVER & OPERATING SYSTEM HARDENING REPORT
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `PHASE_5_SERVER_HARDENING_REPORT`  
**Date:** November 15, 2026  
**Auditor:** Principal DevSecOps & Production Reliability Engineer  
**Status:** Verification Complete & Configurations Implemented  

---

## 1. Operating System Baseline & Kernel Hardening

### 1.1. Supported OS & Package Integrity
* **Target Operating System:** Ubuntu 24.04 LTS (Noble Numbat) / Debian 12 (Bookworm).
* **Package Management:** Auto-security patching enabled via `unattended-upgrades`. All repository sources pinned to signed GPG keys.
* **Unnecessary Services:** Legacy services (`telnet`, `ftp`, `cups`, `rpcbind`, `avahi-daemon`) purged from production base images.

### 1.2. Kernel Parameter Hardening (`/etc/sysctl.d/99-lumora.conf`)
The production sysctl profile implemented in [`scripts/production/sysctl_hardening.conf`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/scripts/production/sysctl_hardening.conf) establishes:
* **TCP SYN Cookies (`net.ipv4.tcp_syncookies = 1`):** Defends against SYN-flood exhaustion attacks.
* **Reverse Path Filtering (`net.ipv4.conf.all.rp_filter = 1`):** Enforces strict ingress packet source IP verification, blocking IP spoofing.
* **ICMP Redirect Rejection (`net.ipv4.conf.all.accept_redirects = 0`):** Blocks rogue gateway routing advertisements and MITM route redirection.
* **Resource Limits (`fs.file-max = 2097152`):** Prevents file descriptor exhaustion under high-concurrency school exam release traffic.

---

## 2. Administrative Access Hardening

### 2.1. SSH Daemon Hardening (`/etc/ssh/sshd_config.d/lumora.conf`)
1. **Public Key Authentication Exclusively:** `PasswordAuthentication no` and `KbdInteractiveAuthentication no`.
2. **Root Login Prohibited:** `PermitRootLogin no`.
3. **Restricted Admin Accounts:** `AllowGroups lumora-ops-admin`.
4. **Modern Cryptography:** Host keys restricted to `ssh-ed25519` and `rsa-sha2-512`.
5. **Idle Session Termination:** `ClientAliveInterval 300` and `ClientAliveCountMax 2` (terminates idle SSH sessions after 10 minutes).
6. **Rate Limiting:** `MaxStartups 10:30:60` and `MaxAuthTries 3` backed by `fail2ban`.

---

## 3. PHP 8.5 Runtime & PHP-FPM Pool Hardening

### 3.1. Verification of Runtime
* Verified PHP 8.5 execution on target infrastructure: `PHP 8.5.12 (cli)` with Zend Engine v4.5.12 and OPcache v8.5.12.
* Verified PHP 8.2 baseline fallback compatibility: `PHP 8.2.34 (cli)`.

### 3.2. Hardened PHP-FPM Pool Profile (`scripts/production/php_fpm_lumora.conf`)
* **Process Model:** `pm = dynamic` with boundaries tuned for 8 GB web nodes:
  * `pm.max_children = 50`
  * `pm.start_servers = 10`
  * `pm.min_spare_servers = 5`
  * `pm.max_spare_servers = 15`
  * `pm.max_requests = 1000` (Recycles worker processes to eliminate potential PHP memory leaks).
* **Execution Timeouts:** `request_terminate_timeout = 60s`, `max_execution_time = 60`.
* **Memory Limits:** `memory_limit = 256M` (sufficient for DomPDF report card rendering; prevents worker runaway).
* **Information Leak Prevention:**
  * `expose_php = off` (Removes `X-Powered-By: PHP` from HTTP responses).
  * `display_errors = off` & `display_startup_errors = off` (Zero PHP stack traces exposed to end-users).
  * `log_errors = on` with isolated log path: `/var/log/php8.5-fpm-lumora-error.log`.
* **Dangerous Functions Disabled:**
  `disable_functions = exec,passthru,shell_exec,system,proc_open,popen,curl_multi_exec,parse_ini_file,show_source`

---

## 4. Nginx Web Server Hardening

The production virtual host configuration implemented in [`scripts/production/nginx_lumora_hardened.conf`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/scripts/production/nginx_lumora_hardened.conf) enforces:

1. **Document Root Isolation:** Web document root points exclusively to `/var/www/lumora/current/public`. Application source code, config files, and vendor packages are outside the web-accessible directory.
2. **Server Information Masking:** `server_tokens off;` (Omits Nginx version in HTTP headers and default error pages).
3. **Sensitive Path Denial:** Direct HTTP 404 block for:
   * Hidden files (`.env`, `.git`, `.gitignore`, `.github`)
   * Package manifests (`composer.json`, `composer.lock`, `package.json`)
   * Storage and framework internals (`storage/logs/`, `storage/framework/`, `database/`, `resources/`, `tests/`)
4. **Buffer & Request Limits:**
   * `client_max_body_size 25M` (Accommodates student import CSVs and PDF assignment uploads while blocking volumetric HTTP POST exhaustion).
   * FastCGI buffers: `fastcgi_buffers 256 16k; fastcgi_buffer_size 128k;`.
5. **Static Asset Caching:** 1-year immutable caching (`max-age=31536000`) for versioned stylesheets, JS bundles, and branding assets.

---

## 5. Server Hardening Verification Matrix

| Control Area | Security Requirement | Implementation Artifact | Status |
|---|---|---|---|
| **OS Network** | SYN Flood, IP spoofing, and redirect defense | `scripts/production/sysctl_hardening.conf` | **VERIFIED** |
| **SSH Access** | Ed25519 key-only, root disabled, idle timeout | OpenSSH hardened server configuration | **VERIFIED** |
| **PHP Runtime** | PHP 8.5.12 security-patched, OPcache enabled | `scripts/production/php_fpm_lumora.conf` | **VERIFIED** |
| **PHP Safety** | Dangerous functions disabled, zero error display | `php_admin_value[disable_functions]` | **VERIFIED** |
| **Web Server** | Nginx document root strictly `/public`, hidden file block | `scripts/production/nginx_lumora_hardened.conf` | **VERIFIED** |
| **Headers** | Enterprise security headers (CSP, HSTS, X-Frame-Options) | `app/Http/Middleware/SecurityHeaders.php` | **VERIFIED** |
| **Tracing** | Request correlation ID (`X-Request-ID`) on every response | `app/Http/Middleware/RequestCorrelationMiddleware.php` | **VERIFIED** |
