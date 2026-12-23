# Local Development Environment Setup (Windows)

Before scaffolding the **Divya Shree Enterprises** Laravel + MySQL application, install the local toolchain on Windows and verify all commands are available in your terminal `PATH`.

## Recommended Option A: Laragon (Fastest All-in-One on Windows)
1. Download and install **Laragon Full** (includes PHP 8.2+, Apache/Nginx, MySQL 8, Composer, and Node.js).
2. Add Laragon's `php`, `composer`, `mysql`, and `nodejs` `bin` directories to your Windows `PATH` (Laragon has a built-in **"Tools -> Path -> Add Laragon to Path"** option).
3. Start MySQL from Laragon and create an empty database named `divya_shree_ecommerce` (charset `utf8mb4`, collation `utf8mb4_unicode_ci`).

## Recommended Option B: Laravel Herd + MySQL + Node.js
1. Install **Laravel Herd** for Windows (bundles PHP + Composer + `laravel` CLI cleanly).
2. Install **MySQL 8 Community Server** (or use **DBngin** / **Docker Desktop** for MySQL).
3. Install **Node.js LTS** (for Vite, Tailwind CSS, and Alpine.js asset bundling).

## Verification Checklist
Open a fresh PowerShell terminal and verify each tool responds without errors:

```powershell
php -v          # Expect PHP 8.2 or 8.3+
composer -V     # Expect Composer 2.x
node -v         # Expect Node 18+ or 20+
npm -v
mysql --version # Expect MySQL 8.0+ (or MariaDB 10.6+)
```

## Required PHP Extensions for Laravel
Ensure these extensions are enabled in `php.ini`:
- `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `fileinfo`, `gd` (or `imagick` for product image processing), `curl`, `zip`, `bcmath`, `tokenizer`, `xml`, `ctype`.
