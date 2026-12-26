# Inspired Academy &mdash; Decoupled Frontend Application

Standalone web client application for Inspired Academy / Lumora Multi-School SaaS platform.

## Architecture

This frontend is decoupled from the Laravel backend. It interacts strictly via RESTful JSON APIs using HTTP bearer authentication and multi-tenant context headers.

### Features

- Multi-device authentication session handling.
- Unified API client (`src/js/api.js`) supporting all 9 user personas:
  - Software Owner
  - School Owner
  - Principal
  - Teacher
  - Student
  - Parent
  - Accountant
  - Librarian
  - Account Manager
- Built-in progressive web application (PWA) manifest and service worker.
- Isolated styling and asset pipelines.

## Development

```bash
# Install dependencies
npm install

# Compile development assets
npm run dev

# Compile production bundle
npm run prod

# Watch assets for changes
npm run watch
```

## Production Deployment

The `frontend/` directory can be deployed independently to modern static/CDN hosts (Cloudflare Pages, Vercel, Netlify, AWS S3 + CloudFront, or Nginx).

Ensure your deployment environment points API requests to the independent backend endpoint via reverse proxy or CORS-enabled backend URL.
