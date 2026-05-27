# CLMS

A Laravel 12 + Inertia (Vue 3) application.

## Prerequisites
- PHP 8.2+
- Composer 2+
- Node.js 18+ and npm
- MySQL (configured in `.env`)
- Optional: Laragon, Xampp on Windows

## Quick Start (Windows PowerShell)
```pwsh
# From the project root
composer install

# Environment
Copy-Item .env.example .env -Force
php artisan key:generate

# Configure DB credentials in .env, then migrate/seed
php artisan migrate --seed

# Frontend dependencies
npm install

# Start Vite (assets) in one terminal
npm run dev

# Start the Laravel server in another terminal
php artisan serve
```
App will be available at the URL printed by `php artisan serve` (typically http://127.0.0.1:8000).

## Production Build
```pwsh
npm run build
php artisan config:cache
php artisan route:cache
```
Serve the `public/` directory via your web server.

## Tests
```pwsh
php artisan test
```

## External Libraries & Frameworks (beyond Bootstrap/JavaScript/jQuery)
- Laravel 12: PHP framework powering the backend.
- Inertia.js + Vue 3: SPA-like experience without a separate API.
- Vite 7: Frontend bundler/dev server.
- Tailwind CSS 4: Utility-first CSS framework.
- Laravel Fortify: Authentication backend (registration, login, 2FA, etc.).
- Pest: Testing framework for PHP/Laravel.
- Laravel Wayfinder: Navigation helpers for Vite/Blade/Inertia.
- @vueuse/core: Vue composition utilities.
- HTML2PDF.js: Client-side HTML to PDF generation.
- Lucide Vue: Icon components for Vue.
- Reka UI: Headless UI primitives.
- clsx, class-variance-authority, tailwind-merge, tw-animate-css: Styling utilities.

## Notes
- This project uses Vite with the Laravel plugin and Wayfinder.
- If using Laragon, point your document root to the `public/` folder.
