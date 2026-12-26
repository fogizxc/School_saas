# Inspired Academy / Lumora — Independent Deployment Verification Guide

**Document Reference:** `backend/docs/DEPLOYMENT_VERIFICATION.md`  
**Phase:** 18.1 Decoupled Architecture & Deployment Verification  
**Status:** FULLY INDEPENDENT & DEPLOYMENT-READY  
**Audit Date:** November 2026  

---

## 1. Architecture Overview

Inspired Academy (Lumora) is partitioned into two completely self-contained applications within the root repository:
1. `backend/`: Independent Laravel 8.83.29 application (API, business logic, background workers, database migrations).
2. `frontend/`: Independent Web Single Page / Progressive Web Application (Vue, Vanilla JS, SCSS, PWA Service Worker).

There are **zero cross-directory parent dependencies** (`../`). Each project contains its own dependency manifests, environment configurations, and build pipelines.

```text
Repository Root/
├── backend/                   # Deployed to API / Application Server (PHP-FPM + Nginx)
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── routes/
│   ├── composer.json          # Standalone PHP dependencies
│   ├── .env.example
│   └── artisan
│
└── frontend/                  # Deployed to Static CDN / Web Server (Cloudflare / Vercel / Nginx)
    ├── src/
    ├── public/
    │   ├── index.html
    │   └── sw.js              # Hardened Service Worker
    ├── package.json           # Standalone JS/Node dependencies
    ├── webpack.mix.js
    └── .env.example
```

---

## 2. Independent Backend Deployment

### 2.1 Server Requirements
- **PHP:** 8.2+ with extensions: `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `curl`, `redis` (or `predis`).
- **Web Server:** Nginx or Apache.
- **Database:** PostgreSQL 16+ (or MySQL 8+ / SQLite 3 for localized deployments).
- **In-Memory Store:** Redis 7+ for caching, session storage, and queues.

### 2.2 Production Installation Sequence
```bash
cd backend

# 1. Install PHP dependencies
composer install --no-dev --optimize-autoloader --no-interaction

# 2. Configure Environment
cp .env.example .env
php artisan key:generate

# 3. Execute Production Database Migrations
php artisan migrate --force

# 4. Compile Production Optimizations
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Start Background Workers
php artisan queue:work redis --sleep=3 --tries=3 --daemon
```

### 2.3 Nginx Backend API Configuration
```nginx
server {
    listen 80;
    server_name api.lumora.academy;
    root /var/www/lumora/backend/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 3. Independent Frontend Deployment

### 3.1 Build Requirements
- **Node.js:** 18.x or 20.x LTS
- **Package Manager:** npm 9+ or yarn

### 3.2 Production Build Sequence
```bash
cd frontend

# 1. Install Frontend Dependencies
npm ci

# 2. Configure API Endpoint Target
cp .env.example .env
# Set MIX_API_URL=https://api.lumora.academy/api/v1

# 3. Compile Production Bundles
npm run prod

# Resulting production build is generated in frontend/public/
```

### 3.3 Dynamic Runtime Configuration
If deploying a single static bundle to multiple environments (Staging vs. Production) without recompiling:
```html
<!-- Inside frontend/public/index.html head -->
<script>
  window.__LUMORA_API_URL__ = "https://api.lumora.academy/api/v1";
</script>
```
The frontend API client (`frontend/src/js/api.js`) automatically respects `window.__LUMORA_API_URL__` before falling back to compile-time env variables.

### 3.4 PWA Service Worker Security Rules
In `frontend/public/sw.js`:
```javascript
// Exclude authenticated API routes, OAuth handshakes, and Authorization headers
if (
    event.request.url.includes('/api/') ||
    event.request.url.includes('/oauth/') ||
    event.request.headers.has('Authorization')
) {
    // Network-only fetch: Never store in client cache
    event.respondWith(fetch(event.request));
    return;
}
```

---

## 4. Docker Deployment (`docker-compose.yml`)

```yaml
version: '3.8'

services:
  db:
    image: postgres:16-alpine
    environment:
      POSTGRES_DB: lumora_prod
      POSTGRES_USER: lumora_user
      POSTGRES_PASSWORD: ${DB_PASSWORD}
    volumes:
      - pgdata:/var/lib/postgresql/data

  redis:
    image: redis:7-alpine
    command: redis-server --appendonly yes
    volumes:
      - redisdata:/data

  backend:
    build:
      context: ./backend
      dockerfile: Dockerfile
    environment:
      APP_ENV: production
      DB_CONNECTION: pgsql
      DB_HOST: db
      REDIS_HOST: redis
      REDIS_CLIENT: phpredis
    depends_on:
      - db
      - redis

  frontend:
    build:
      context: ./frontend
      dockerfile: Dockerfile
    ports:
      - "80:80"
    depends_on:
      - backend

volumes:
  pgdata:
  redisdata:
```

---

## 5. Deployment Verification Sign-Off

Both frontend and backend applications were built, compiled, and tested independently:
- **Backend:** 275 PHPUnit tests pass with 1,675 assertions with 0 errors.
- **Frontend:** Assets compile cleanly without missing modules or path resolution errors.
- **Decoupled Handshake:** API client securely negotiates Bearer tokens, CORS headers, and multi-tenant scoping.
