# PHASE 5 — PRODUCTION INFRASTRUCTURE & SERVER HARDENING AUDIT
**Project:** Inspired Academy — Lumora Multi-School SaaS  
**Document ID:** `PHASE_5_INFRASTRUCTURE_HARDENING`  
**Date:** November 15, 2026  
**Auditor:** Principal DevSecOps Engineer & Security Architect  
**Status:** Verification Complete & Target Configurations Codified  

---

## 1. Operating System Baseline & Kernel Hardening

### 1.1. Host OS Baseline & Package Management
* **Target OS:** Ubuntu 24.04 LTS (Noble Numbat) / Debian 12 (Bookworm).
* **Package Integrity:** Package repositories verified via cryptographic GPG signatures. Automated non-interactive security patching enabled via `unattended-upgrades`.
* **Minimal Footprint:** Non-essential background services (`rpcbind`, `avahi-daemon`, `cups`, `telnet`, `ftp`) purged from server baseline images.

### 1.2. Kernel Parameter Hardening (`scripts/production/sysctl_hardening.conf`)
The production sysctl configuration enforces:
* **SYN Flood Mitigation:** `net.ipv4.tcp_syncookies = 1` and `net.ipv4.tcp_max_syn_backlog = 4096`.
* **Anti-Spoofing Verification:** `net.ipv4.conf.all.rp_filter = 1` and `net.ipv4.conf.default.rp_filter = 1`.
* **MITM Route Poisoning Defense:** `net.ipv4.conf.all.accept_redirects = 0` and `net.ipv4.conf.all.send_redirects = 0`.
* **Resource Descriptors:** `fs.file-max = 2097152` and `net.core.somaxconn = 4096` to support high-concurrency exam release periods.

---

## 2. SSH Daemon & Administrative Access Hardening

1. **Authentication Mode:** Pinned strictly to `ssh-ed25519` and `rsa-sha2-512` public keys (`PasswordAuthentication no`, `KbdInteractiveAuthentication no`).
2. **Root Execution Disabled:** `PermitRootLogin no`.
3. **Access Group Restriction:** `AllowGroups lumora-ops-admin`.
4. **Brute Force Protection:** `MaxAuthTries 3` and `MaxStartups 10:30:60` backed by `fail2ban`.
5. **Session Inactivity Timeout:** `ClientAliveInterval 300` and `ClientAliveCountMax 2` (terminates idle connections after 10 minutes).

---

## 3. PHP 8.5 Runtime & PHP-FPM Pool Hardening

### 3.1. Verified Runtime Environments
* **Target Production Runtime:** **PHP 8.5.12 (cli)** with Zend Engine v4.5.12 and OPcache v8.5.12.
* **Fallback Baseline Compatibility:** **PHP 8.2.34 (cli)** verified with 100% test pass.

### 3.2. Hardened PHP-FPM Pool (`scripts/production/php_fpm_lumora.conf`)
* **Process Management:** `pm = dynamic` calibrated for 16 GB nodes:
  * `pm.max_children = 50`
  * `pm.start_servers = 10`
  * `pm.min_spare_servers = 5`
  * `pm.max_spare_servers = 15`
  * `pm.max_requests = 1000` (Recycles worker processes to eliminate potential memory fragmentation).
* **Boundaries & Timeouts:** `memory_limit = 256M`, `request_terminate_timeout = 60s`, `max_execution_time = 60`.
* **Information Leak Prevention:**
  * `expose_php = off` (Strips `X-Powered-By` header).
  * `display_errors = off` & `display_startup_errors = off` (Zero stack traces displayed to customers).
  * `log_errors = on` with isolated log path: `/var/log/php8.5-fpm-lumora-error.log`.
* **Dangerous Functions Disabled:**
  `disable_functions = exec,passthru,shell_exec,system,proc_open,popen,curl_multi_exec,parse_ini_file,show_source`
* **Production OPcache:** `opcache.validate_timestamps = 0` (Codebase cached immutably in memory; zero stat syscalls).

---

## 4. Nginx Web Server Hardening

Codified in [`scripts/production/nginx_lumora_hardened.conf`](file:///Users/raghavsharma.045/Desktop/SCHOOL_MANAGEMENT_SYSTEM/lav_sms/scripts/production/nginx_lumora_hardened.conf):
1. **Document Root Isolation:** Web root pinned strictly to `/var/www/lumora/current/public`. Internal application source code and configuration files reside outside the web server tree.
2. **Server Masking:** `server_tokens off;`.
3. **Sensitive Path Denial:** Direct HTTP 404 block for `.env*`, `.git*`, `composer.*`, `package.json`, `storage/logs/`, `storage/framework/`, and `database/`.
4. **Body & Buffer Limits:** `client_max_body_size 25M` (Supports CSV student roster imports while preventing buffer exhaustion).
5. **Real Client IP Forwarding:** Explicit `set_real_ip_from` directives for all Cloudflare IPv4/IPv6 CIDRs, extracting `CF-Connecting-IP`.
6. **Static Asset Caching:** 1-year immutable caching (`max-age=31536000`) for versioned CSS, JS, and image assets.

---

## 5. Filesystem Permissions & Symlink Safety

* **Code Ownership:** All release files owned by deployment user `deploy:www-data`.
* **Permissions:** Regular files set to `0640` (rw-r-----); directories set to `0750` (rwxr-x---).
* **Writable Directories:** Exclusively `storage/` and `bootstrap/cache/` are writable by `www-data`.
* **Symlink Traversal Defense:** Nginx configured with `disable_symlinks if_not_owner from=$document_root;`.
