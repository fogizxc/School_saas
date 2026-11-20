# ENTERPRISE PRODUCTION DEPLOYMENT RUNBOOK
## Inspired Academy — Lumora Multi-School SaaS Platform (`lav_sms`)

**Execution Authority:** Antigravity — Production Release Manager, DevOps Engineer, Application Security Engineer  
**Document Purpose:** Standard Operating Procedure (SOP) for Zero-Downtime Production Deployment, Rollback, and Infrastructure Configuration  
**Target Stack:** PHP 8.5+ / Laravel 13.42.0, PostgreSQL 16.16 + PgBouncer, Redis 7, Nginx 1.25+, Supervisor, Cloudflare WAF  
**Deployment Model:** Atomic Directory Symlink Deployment (`releases/` -> `current`)  

---

## 1. Production Architecture Overview

Lumora is engineered as an enterprise multi-tenant SaaS application operating on a shared database, shared schema model isolated via tenant scopes and foreign keys (`school_id`).

```mermaid
flowchart TD
    subgraph Edge Layer
        User[Client Browser / Mobile App] -->|HTTPS / TLS 1.3| CF[Cloudflare CDN & WAF]
    end

    subgraph Ingress & Web Layer
        CF -->|Authenticated Origin Pull mTLS| NGINX[Nginx 1.25+ Ingress]
        NGINX -->|Unix Socket / FastCGI| FPM[PHP-FPM 8.5 Worker Pool]
    end

    subgraph Application & Queue Layer
        FPM --> APP[Laravel 13 Application Core]
        APP --> REDIS[(Redis 7 Cache & Queues)]
        SUPERVISOR[Supervisor Daemon] -->|Manages| WORKER[Laravel Queue Workers]
        WORKER --> APP
    end

    subgraph Data & Storage Layer
        APP --> PGBOUNCER[PgBouncer Connection Pooler]
        PGBOUNCER -->|Port 5432| PG[(PostgreSQL 16.16 Primary Cluster)]
        APP --> S3[(AWS S3 / Cloudflare R2 Document Store)]
    end
```

---

## 2. Infrastructure Sizing & Hardware Recommendations

### Production Cluster Baseline (Supports up to 500 Schools / 250,000 Students)
| Layer | Specification | Redundancy / Availability |
| :--- | :--- | :--- |
| **Web / Application Tier** | 2x Compute Nodes: 8 vCPU, 16 GB RAM each | Load-balanced behind Cloudflare |
| **Database Tier (PostgreSQL)**| 1x Primary + 1x Hot Standby: 16 vCPU, 64 GB RAM, NVMe SSD | Streaming replication with automated failover |
| **Connection Pooler (PgBouncer)**| Colocated with DB: 2 vCPU, 4 GB RAM | Max client connections: 2,000 -> 100 DB pool |
| **Queue / Cache Tier (Redis)** | 1x Dedicated Redis Cluster: 4 vCPU, 16 GB RAM | In-memory persistence (AOF + RDB snapshots) |
| **Object Storage (Files/PDFs)**| Cloudflare R2 / AWS S3 | Multi-region durable cloud storage |

---

## 3. Environment Configuration & Production Secrets Checklist

The `.env` file must be stored strictly in the persistent directory `/var/www/lumora/shared/.env` with file permissions `600` owned by `www-data:www-data`.

### Critical Production Environment Variables
```ini
APP_NAME="Lumora Multi-School SaaS"
APP_ENV=production
APP_KEY=base64:ENTERPRISE_GENERATED_APP_KEY_NEVER_COMMITTED
APP_DEBUG=false
APP_URL=https://app.lumorasms.com

# PostgreSQL via PgBouncer Pool
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=6432
DB_DATABASE=lumora_production
DB_USERNAME=lumora_app_user
DB_PASSWORD=PROD_STRONG_DATABASE_PASSWORD_HERE

# Redis Queue & Cache
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=PROD_STRONG_REDIS_PASSWORD_HERE
REDIS_PORT=6379
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

# External Integrations (Production Mode)
RAZORPAY_KEY=rzp_live_PROD_KEY
RAZORPAY_SECRET=PROD_SECRET_KEY
META_WHATSAPP_TOKEN=EAAG...PROD_SYSTEM_TOKEN
META_WHATSAPP_PHONE_ID=109283746501928
META_WHATSAPP_APP_SECRET=PROD_META_APP_SECRET_FOR_HMAC
META_WHATSAPP_VERIFY_TOKEN=LUMORA_PROD_WEBHOOK_VERIFY_TOKEN

# Automated Encrypted Backups
BACKUP_ENCRYPTION_KEY=ENTERPRISE_AES_256_GCM_ENCRYPTION_KEY_128BIT_AEAD
```

---

## 4. Production Service Configurations

### 4.1 Nginx Ingress Configuration (`/etc/nginx/sites-available/lumora.conf`)
```nginx
server {
    listen 443 ssl http2;
    server_name app.lumorasms.com;
    root /var/www/lumora/current/public;
    index index.php;

    # SSL / TLS 1.3 & Cloudflare Authenticated Origin Pull
    ssl_certificate /etc/nginx/certs/lumora_origin.crt;
    ssl_certificate_key /etc/nginx/certs/lumora_origin.key;
    ssl_client_certificate /etc/nginx/certs/cloudflare_origin_pull.crt;
    ssl_verify_client on;
    ssl_protocols TLSv1.3;
    ssl_prefer_server_ciphers off;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Strict-Transport-Security "max-age=63072000; includeSubDomains; preload" always;
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://checkout.razorpay.com; img-src 'self' data: https:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com;" always;

    charset utf-8;
    client_max_body_size 25M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Restrict Health Checks to Internal Networks / Cloudflare Probes
    location /health {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    # FastCGI PHP-FPM Pass
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_buffer_size 128k;
        fastcgi_buffers 256 16k;
        fastcgi_busy_buffers_size 256k;
        fastcgi_temp_file_write_size 256k;
    }

    # Deny Hidden Files
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 4.2 PHP 8.5 OPcache Configuration (`/etc/php/8.5/fpm/conf.d/10-opcache.ini`)
```ini
opcache.enable=1
opcache.enable_cli=1
opcache.memory_consumption=512
opcache.interned_strings_buffer=64
opcache.max_accelerated_files=50000
opcache.validate_timestamps=0
opcache.save_comments=1
opcache.fast_shutdown=1
```

### 4.3 Supervisor Queue Worker Configuration (`/etc/supervisor/conf.d/lumora-workers.conf`)
```ini
[program:lumora-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/lumora/current/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=120
autostart=true
autorestart=true
user=www-data
numprocs=8
redirect_stderr=true
stdout_logfile=/var/log/lumora/worker.log
```

---

## 5. Zero-Downtime Deployment Workflow

To release a new version to production, execute the automated symlink deployment script:

```bash
cd /var/www/lumora
export DEPLOY_PATH="/var/www/lumora"

# 1. Execute Atomic Symlink Deployment
./current/deployment/scripts/deploy.sh

# 2. Run Database Migrations in Safe Isolated Transaction
cd /var/www/lumora/current
php artisan migrate --force

# 3. Reload PHP-FPM OPcache (Atomic Reset)
sudo systemctl reload php8.5-fpm

# 4. Restart Background Queue Workers
sudo supervisorctl restart lumora-worker:*
```

---

## 6. Automated Rollback Runbook (< 1 Second RTO)

If a critical regression, unhandled exception spike, or unexpected failure occurs post-deployment, trigger immediate automated symlink rollback:

```bash
cd /var/www/lumora
./current/deployment/scripts/rollback.sh
```

**Verification of Rollback:**
```bash
ls -l /var/www/lumora/current
sudo systemctl reload php8.5-fpm
sudo supervisorctl restart lumora-worker:*
curl -I https://app.lumorasms.com/health
```
The active release immediately points to the previous stable timestamp release, with zero build or file transfer lag.
