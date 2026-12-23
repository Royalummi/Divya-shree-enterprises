---
name: laravel-security-auditor
description: >-
  Performs security reviews and automated security verification on the Divya Shree Enterprises Laravel + MySQL application. Use before completing any milestone, when adding routes/forms/uploads, or when auditing for OWASP vulnerabilities (IDOR, XSS, SQLi, CSRF, mass assignment, rate limiting, and file upload safety).
---

# Laravel Security Auditor

Use this skill to audit existing code or verify new features against [AGENTS.md](../../../AGENTS.md) security requirements.

## Audit Checklist

1. **Authentication & RBAC**
   - Inspect `routes/admin.php` and `bootstrap/app.php`: confirm ALL admin routes require `['auth', 'admin']`.
   - Inspect registration and profile controllers/requests: confirm `role` and `is_active` cannot be mass-assigned or injected by users.
   - Confirm session regeneration on login (`$request->session()->regenerate()`) and invalidation on logout.
2. **IDOR & Data Exposure**
   - Search controllers under `app/Http/Controllers/Storefront/` for route model binding (`Enquiry $enquiry`): confirm `$this->authorize('view', $enquiry)` or policy middleware is called.
   - Inspect Blade views under `resources/views/storefront/` and `resources/views/account/`: confirm `internal_admin_note`, `ip_address`, and `imei_last_4` (if internal-only) are never rendered to unauthorized users.
3. **SQL Injection & Mass Assignment**
   - Search codebase for `DB::raw`, `whereRaw`, `orderByRaw`, `selectRaw`, `$guarded = []`, and `$request->all()`.
   - Replace any raw query interpolation with parameterized bindings or explicit `match` allowlists.
4. **XSS & Blade Escaping**
   - Search `resources/views/` for `{!!` and `v-html` / `x-html`. Every user/admin text field MUST use `{{ ... }}`.
5. **CSRF, Rate Limiting & Anti-Spam**
   - Confirm every `<form method="POST|PUT|PATCH|DELETE">` contains `@csrf`.
   - Confirm `throttle:` middleware is applied to login, register, password reset, enquiry submission, guest enquiry lookup, and search routes.
   - Verify guest enquiry forms include honeypot validation.
6. **File Upload Security**
   - Verify product image upload `FormRequest` restricts to `image|mimes:jpg,jpeg,png,webp|max:2048`.
   - Confirm `.svg` and executable MIME types are rejected and stored filenames use `$file->hashName()`.
7. **Environment & Headers**
   - Confirm `SecurityHeaders` middleware is registered globally.
   - Verify `.gitignore` excludes `.env`, `/vendor`, `/node_modules`, and `storage/*.key`.
   - Verify `APP_DEBUG=false` is documented for production.

## Verification Command

Run the security & feature test suite and verify zero failures:

```powershell
php artisan test
```

Report every finding by severity (`Critical`, `High`, `Medium`, `Low`) with exact file paths and line numbers, and fix all `Critical`/`High` issues before sign-off.
