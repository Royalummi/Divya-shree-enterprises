# AGENTS.md — Divya Shree Enterprises E-Commerce Platform

This repository houses the **Divya Shree Enterprises** e-commerce platform for selling **used phones**, **repaired/refurbished phones**, and **mobile components/spare parts**.
All AI agents and developers working in this workspace MUST follow the structure, Phase 1 scope boundaries, and security rules defined below.

---

## 1. Platform Identity & Stack Rules

- **Brand Name:** `Divya Shree Enterprises` (never hardcode generic placeholder store names).
- **Currency & Locale:** INR (`₹`, `DECIMAL(10, 2)` in MySQL). Phone numbers follow 10-digit Indian mobile validation unless explicitly extended.
- **Tech Stack:**
  - **Backend & Frontend:** Laravel (PHP 8.2+) with Blade Templates (server-rendered).
  - **Database:** MySQL 8+ (`InnoDB`, `utf8mb4_unicode_ci`). Never switch to SQLite for production/dev configs unless running isolated automated tests (`phpunit.xml`).
  - **Styling & Interactivity:** Tailwind CSS + Alpine.js via Vite. Do NOT introduce React, Vue, Angular, or jQuery.
- **Phase 2 Scope (Direct Checkout & Razorpay Prepaid + GST Invoicing):**
  - Phase 2 upgrades the Shopping Cart into **Direct Cart Checkout** with **Razorpay** prepaid payments (UPI, Cards, NetBanking — no COD) and **GST-compliant PDF invoices**, while preserving historical Phase 1 enquiries and tracking routes.
  - **Payment Security Rules:** Always compute totals, shipping, and GST strictly server-side; verify Razorpay checkout callbacks and webhooks with `hash_hmac('sha256', ...)` + `hash_equals()`; enforce `event_id` / `gateway_payment_id` idempotency; decrement stock atomically inside `DB::transaction()` with `lockForUpdate()`; store GST PDFs in private storage (`storage/app/private/invoices/`) behind `OrderPolicy`.

---

## 2. Project & Code Structure Standards

Follow strict separation of concerns in the Laravel codebase:

- **Controllers (`app/Http/Controllers/`):**
  - Split cleanly into `Storefront/` and `Admin/` namespaces.
  - Controllers must stay thin: delegate validation to `FormRequest` classes and multi-step business logic (e.g., enquiry creation, cart merging, image storage) to `app/Services/`.
- **Requests (`app/Http/Requests/`):**
  - Every `POST`, `PUT`, `PATCH` route MUST use a dedicated `FormRequest` class. Never validate inline in production controllers or pass `$request->all()` directly to models.
- **Models & Enums (`app/Models/`, `app/Enums/`):**
  - Use PHP 8.1+ backed `Enum` classes for `ProductType` (`used_phone`, `repaired_phone`, `component`), `ConditionGrade` (`mint`, `good`, `fair`, `refurbished`), `EnquiryStatus` (`new`, `contacted`, `quoted`, `closed`, `cancelled`), and `UserRole` (`customer`, `admin`).
  - Every Eloquent model MUST explicitly declare `$fillable` (never use `$guarded = []`).
  - Use eager loading (`with(...)`) on list pages to prevent N+1 queries.
- **Views (`resources/views/`):**
  - Separate `layouts/app.blade.php` (Storefront) and `layouts/admin.blade.php` (Admin Panel).
  - Use reusable Blade components (`resources/views/components/`) for product cards, condition/type badges, spec tables, alerts, and enquiry modals.
- **Routes (`routes/`):**
  - Keep public storefront routes in `routes/web.php`, auth routes in `routes/auth.php`, and admin routes in `routes/admin.php` under `prefix('admin')->name('admin.')->middleware(['auth', 'admin'])`.
- **Database (`database/migrations/`, `database/seeders/`):**
  - Use foreign key constraints (`constrained()->cascadeOnDelete()` or `nullOnDelete()` as appropriate).
  - Add indexes on frequently filtered columns (`product_type`, `brand_id`, `category_id`, `is_active`, `status`, `reference_number`, `customer_phone`).
  - Store **snapshot fields** (`product_name_snapshot`, `product_sku_snapshot`, `unit_price_snapshot`) inside `enquiry_items` so historical enquiries remain accurate even if product prices/names change or products are deleted.

---

## 3. Mandatory Security Measures

Every feature and pull request MUST adhere to these security controls:

### 3.1 Authentication & Access Control (RBAC & IDOR Prevention)
- **Role Separation:** Enforce `EnsureUserIsAdmin` middleware on all `/admin/*` routes. Never rely solely on hiding Admin UI links in Blade.
- **Privilege Escalation Prevention:** Public registration MUST hardcode `role = UserRole::Customer` server-side. Never accept `role` or `is_active` from request input on registration or profile update forms.
- **Authorization Policies (IDOR Protection):**
  - Use Laravel `Policy` classes (`EnquiryPolicy`) so authenticated customers can ONLY view enquiries where `$enquiry->user_id === $user->id`.
  - Guest Enquiry Lookup (`/track-enquiry`) MUST require BOTH an exact `reference_number` AND matching `customer_phone` (normalized), and MUST be strictly rate-limited.
  - Never expose `internal_admin_note` or `ip_address` in customer-facing views, JSON responses, or Blade templates.
- **Session Hardening:** Regenerate session ID on login (`$request->session()->regenerate()`) and invalidate/regenerate token on logout. Set `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, and `SESSION_SECURE_COOKIE=true` in production.

### 3.2 Input Validation, SQL Injection & XSS Prevention
- **SQL Injection:** Use Eloquent ORM or parameterized Query Builder bindings exclusively. NEVER concatenate or interpolate user input into `DB::raw()`, `whereRaw()`, `orderByRaw()`, or `selectRaw()`. For sorting (`sort=price_asc|price_desc|latest`), always map against an explicit allowlist array.
- **XSS Prevention:** Always escape output in Blade with `{{ $value }}`. Do NOT use `{!! $value !!}` on user-supplied or admin-entered product descriptions/notes.
- **Mass Assignment:** Use `$request->validated()` + explicit `$fillable` arrays on all models.

### 3.3 CSRF, Rate Limiting & Anti-Spam
- **CSRF Protection:** Every state-changing `<form>` MUST include `@csrf`, and Alpine/fetch requests must send the `X-CSRF-TOKEN` header.
- **Rate Limiting:** Apply Laravel `throttle` middleware to:
  - Login, Registration, and Password Reset routes (e.g., `throttle:5,1` or `6,1`).
  - Single-product enquiry submission and Enquiry Cart checkout (`throttle:10,1`).
  - Guest Enquiry Lookup (`/track-enquiry`) (`throttle:5,1`) to prevent brute-force enumeration.
  - Public search endpoints (`throttle:60,1`).
- **Bot/Spam Defense:** Include a hidden honeypot field on guest enquiry forms (validated to be empty) alongside rate limiting.

### 3.4 Secure File Uploads (Product Images)
- Validate uploaded product images strictly using `FormRequest`: `['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']`.
- **Never allow `.svg`, `.html`, `.php`, or executable uploads.**
- Store images in `storage/app/public/products/...` with randomized UUID/hash filenames (`$file->hashName()`), never trusting `$file->getClientOriginalName()`.
- Verify `public/storage` serves only static assets and never executes PHP.

### 3.5 HTTP Security Headers, Secrets & Error Hygiene
- Register a global `SecurityHeaders` middleware setting:
  - `X-Frame-Options: SAMEORIGIN`
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
  - A practical Content-Security-Policy (allowing Vite/local assets and official Razorpay checkout origins without inline `eval`).
- **Secrets & Environment:** Never commit `.env`, database dumps, API keys, or private credentials. Keep `.env.example` sanitized. Ensure `APP_DEBUG=false` in staging/production so stack traces and DB credentials never leak.
- **Audit Logging:** Record every admin enquiry status change in `enquiry_status_logs` with `changed_by_user_id`, `old_status`, `new_status`, and timestamp.

---

## 4. Development & Verification Workflow

- Use the workspace skills in `.agents/skills/` whenever working on scaffolding, MySQL catalog design, enquiry workflows, frontend Blade UI design (`frontend-design`), or security audits.
- Every new feature MUST include automated **Laravel Feature Tests** covering:
  1. Happy path functionality.
  2. Validation failure / bad input rejection.
  3. Authorization & IDOR denial (guest/customer cannot access admin routes or other customers' enquiries).
- Run `php artisan test` (and check migrations/seeders) before marking any milestone complete.
