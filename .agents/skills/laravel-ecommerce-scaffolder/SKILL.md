---
name: laravel-ecommerce-scaffolder
description: >-
  Guides scaffolding and configuring the Divya Shree Enterprises Laravel + MySQL + Blade + Tailwind CSS + Alpine.js e-commerce platform. Use when initializing the Laravel project, configuring MySQL and Vite/Tailwind, setting up auth and admin middleware, or verifying the local Windows toolchain.
---

# Laravel E-Commerce Scaffolder (Divya Shree Enterprises)

Use this skill when bootstrapping the Laravel application or setting up core infrastructure for **Divya Shree Enterprises**.

## Prerequisites Check

Verify the local toolchain before running any Artisan or Composer commands:

```powershell
php -v
composer -V
node -v
mysql --version
```

If any command is missing, direct the user to [ENVIRONMENT_SETUP.md](../../../docs/ENVIRONMENT_SETUP.md) and stop before scaffolding.

## Step-by-Step Bootstrap Sequence

1. **Create Laravel Project (into workspace root safely)**
   - Because `AGENTS.md`, `.agents/`, and `docs/` already exist in `d:\Ecommerce`, scaffold into a temporary subfolder (e.g., `composer create-project laravel/laravel _tmp_app`) and move files into `d:\Ecommerce` without overwriting `AGENTS.md`, `.agents/`, or `docs/`, then delete `_tmp_app`.
2. **Configure MySQL in `.env` and `.env.example`**
   - Set `APP_NAME="Divya Shree Enterprises"`
   - Set `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=divya_shree_ecommerce`.
   - Never commit `.env`; keep `.env.example` free of real passwords.
3. **Install Auth & Frontend Tooling (Blade + Tailwind + Alpine.js)**
   - Install Laravel Breeze (Blade stack):
     ```powershell
     composer require laravel/breeze --dev
     php artisan breeze:install blade
     npm install
     npm run build
     ```
   - Verify Tailwind CSS and Alpine.js are wired in `resources/js/app.js` and `resources/css/app.css`.
4. **Create Core Platform Skeleton**
   - Create namespaces & files per [AGENTS.md](../../../AGENTS.md):
     - `app/Enums/UserRole.php` (`customer`, `admin`)
     - `app/Http/Middleware/EnsureUserIsAdmin.php` (returns `403` unless `auth()->user()?->role === UserRole::Admin`)
     - `app/Http/Middleware/SecurityHeaders.php` (registers `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP)
     - `routes/admin.php` included in `bootstrap/app.php` (or `RouteServiceProvider`) with `['web', 'auth', 'admin']` middleware.
   - Create storage symlink: `php artisan storage:link`.
5. **Lock Public Registration to Customer Role**
   - Audit Breeze's `RegisteredUserController` to ensure `role` is hardcoded to `UserRole::Customer->value` and never read from `$request`.
6. **Admin Seeder**
   - Add an `AdminUserSeeder` reading initial admin credentials from `env('SEED_ADMIN_EMAIL')` / `env('SEED_ADMIN_PASSWORD')` with safe dev-only defaults (never hardcode production secrets).

## Verification

- Run `php artisan migrate --seed` against MySQL and confirm tables exist.
- Run `php artisan test` and verify all default Breeze auth tests pass.
- Verify `/admin` redirects guests to `/login` and returns `403` for a `customer` user.
