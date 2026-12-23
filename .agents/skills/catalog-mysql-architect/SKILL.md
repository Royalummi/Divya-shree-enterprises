---
name: catalog-mysql-architect
description: >-
  Guides designing and implementing the MySQL schema, Eloquent models, type-specific specs, image uploads, and catalog filters for used phones, repaired phones, and mobile components. Use when creating or modifying product migrations, models, seeders, or catalog search/admin CRUD.
---

# Catalog & MySQL Architect

Use this skill when building or updating the product catalog for **Divya Shree Enterprises** across its three core product categories:
1. `used_phone` (Used Phones)
2. `repaired_phone` (Repaired / Refurbished Phones)
3. `component` (Mobile Components & Spare Parts)

Consult [schema-blueprint.md](./references/schema-blueprint.md) for the exact table columns, types, and indexes before writing migrations.

## Implementation Rules

1. **Unified `products` Table + 1:1 Spec Tables**
   - Keep shared commercial/inventory columns (`sku`, `name`, `slug`, `product_type`, `brand_id`, `category_id`, `price`, `compare_at_price`, `stock_quantity`, `warranty_days`, `is_featured`, `is_active`, `softDeletes`) in `products`.
   - Store phone attributes (`model_name`, `storage_gb`, `ram_gb`, `color`, `battery_health_percent`, `condition_grade`, `network_type`, `imei_last_4`, `repair_summary`, `included_accessories`) in `phone_specs`.
   - Store component attributes (`component_type`, `compatible_models`, `quality_grade`, `part_number`) in `component_specs`.
2. **Enums & Strict Casts**
   - Create `ProductType`, `ConditionGrade`, and `ComponentQualityGrade` backed string enums in `app/Enums/`.
   - Cast `price` and `compare_at_price` as `decimal:2`, booleans as `boolean`, and enum columns to their PHP Enum class.
3. **Safe Search & Filtering (No SQLi)**
   - Build catalog filters using Eloquent query scopes (`Product::query()->active()->filter($validated)`).
   - Map sort keys strictly via a PHP `match` allowlist (`latest`, `price_asc`, `price_desc`). Never pass user input to `orderByRaw`.
   - Eager load `['brand', 'category', 'primaryImage', 'phoneSpec', 'componentSpec']` on listings to avoid N+1 queries.
4. **Secure Multi-Image Uploads**
   - Delegate image uploads to `app/Services/ProductImageService.php`.
   - Validate in `FormRequest`: `image`, `mimes:jpg,jpeg,png,webp`, `max:2048`.
   - Store under `storage/app/public/products/{product_id}/` using `$file->hashName()`. Delete physical files cleanly when an image is removed.
5. **Privacy on Phone Units**
   - Never display full 15-digit IMEI numbers publicly on the storefront; store only `imei_last_4` for customer assurance or internal reference if needed.

## Verification

- Run `php artisan migrate:fresh --seed` and verify sample data exists for all 3 product types.
- Test storefront filters (`product_type`, `brand`, `condition_grade`, `price_min`, `price_max`, `search`) and confirm invalid sort parameters fall back safely to `latest`.
- Write Feature tests verifying Admin product creation/update for both Phone and Component specs, plus rejection of non-image / `.svg` uploads.
