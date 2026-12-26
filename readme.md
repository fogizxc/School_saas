# Multi-School Management System

Multi-tenant school ERP and fee management web application built with Laravel (`backend/`) and optional JS/Sass build assets (`frontend/`).

## Repository Layout

- `backend/` — Laravel application, Blade UI views (`resources/views/`), API endpoints (`routes/api.php`), web routes (`routes/web.php`), migrations, seeders, and PHPUnit tests.
- `frontend/` — Standalone Mix JS/Sass source directory (`src/`, `package.json`, `webpack.mix.js`).

## Local Setup (`backend/`)

```bash
cd backend
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

## Documentation

- OpenAPI schema: `backend/docs/OPENAPI.yaml`
