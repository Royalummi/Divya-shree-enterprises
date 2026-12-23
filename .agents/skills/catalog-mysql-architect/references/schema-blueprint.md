# MySQL Schema Blueprint — Divya Shree Enterprises (Phase 1)

All tables use `InnoDB` and `utf8mb4_unicode_ci`.

## 1. `brands`
- `id`: BIGINT UNSIGNED PK
- `name`: VARCHAR(100)
- `slug`: VARCHAR(120) UNIQUE
- `is_active`: BOOLEAN DEFAULT true
- `timestamps`

## 2. `categories`
- `id`: BIGINT UNSIGNED PK
- `name`: VARCHAR(120)
- `slug`: VARCHAR(140) UNIQUE
- `product_type`: VARCHAR(30) INDEX (`used_phone`, `repaired_phone`, `component`)
- `description`: TEXT NULLABLE
- `is_active`: BOOLEAN DEFAULT true
- `timestamps`

## 3. `products`
- `id`: BIGINT UNSIGNED PK
- `sku`: VARCHAR(64) UNIQUE
- `name`: VARCHAR(200)
- `slug`: VARCHAR(220) UNIQUE
- `product_type`: VARCHAR(30) INDEX (`used_phone`, `repaired_phone`, `component`)
- `brand_id`: FK -> `brands.id` (`restrictOnDelete`)
- `category_id`: FK -> `categories.id` (`restrictOnDelete`)
- `price`: DECIMAL(10, 2) UNSIGNED
- `compare_at_price`: DECIMAL(10, 2) UNSIGNED NULLABLE
- `stock_quantity`: INT UNSIGNED DEFAULT 0
- `warranty_days`: SMALLINT UNSIGNED DEFAULT 0
- `short_description`: VARCHAR(300) NULLABLE
- `description`: TEXT NULLABLE
- `is_featured`: BOOLEAN DEFAULT false INDEX
- `is_active`: BOOLEAN DEFAULT true INDEX
- `softDeletes`, `timestamps`

## 4. `product_images`
- `id`: BIGINT UNSIGNED PK
- `product_id`: FK -> `products.id` (`cascadeOnDelete`)
- `image_path`: VARCHAR(255)
- `alt_text`: VARCHAR(200) NULLABLE
- `is_primary`: BOOLEAN DEFAULT false
- `sort_order`: TINYINT UNSIGNED DEFAULT 0
- `timestamps`

## 5. `phone_specs`
- `id`: BIGINT UNSIGNED PK
- `product_id`: FK -> `products.id` UNIQUE (`cascadeOnDelete`)
- `model_name`: VARCHAR(120) INDEX
- `storage_gb`: SMALLINT UNSIGNED NULLABLE
- `ram_gb`: TINYINT UNSIGNED NULLABLE
- `color`: VARCHAR(60) NULLABLE
- `battery_health_percent`: TINYINT UNSIGNED NULLABLE
- `condition_grade`: VARCHAR(30) INDEX (`mint`, `good`, `fair`, `refurbished`)
- `network_type`: VARCHAR(20) NULLABLE (`4G`, `5G`)
- `imei_last_4`: CHAR(4) NULLABLE
- `repair_summary`: TEXT NULLABLE
- `included_accessories`: VARCHAR(255) NULLABLE
- `timestamps`

## 6. `component_specs`
- `id`: BIGINT UNSIGNED PK
- `product_id`: FK -> `products.id` UNIQUE (`cascadeOnDelete`)
- `component_type`: VARCHAR(60) INDEX (`display`, `battery`, `charging_port`, `camera`, `housing`, `ic_chip`, `other`)
- `compatible_models`: TEXT
- `quality_grade`: VARCHAR(40) (`oem`, `original_pull`, `aftermarket_a`, `standard`)
- `part_number`: VARCHAR(100) NULLABLE
- `timestamps`

## 7. `enquiry_cart_items`
- `id`: BIGINT UNSIGNED PK
- `session_id`: VARCHAR(120) NULLABLE INDEX
- `user_id`: FK -> `users.id` NULLABLE (`cascadeOnDelete`)
- `product_id`: FK -> `products.id` (`cascadeOnDelete`)
- `quantity`: SMALLINT UNSIGNED DEFAULT 1
- `notes`: VARCHAR(300) NULLABLE
- `timestamps`

## 8. `enquiries`
- `id`: BIGINT UNSIGNED PK
- `reference_number`: VARCHAR(32) UNIQUE (e.g. `DSE-202612-0001`)
- `user_id`: FK -> `users.id` NULLABLE (`nullOnDelete`)
- `customer_name`: VARCHAR(120)
- `customer_phone`: VARCHAR(20) INDEX
- `customer_email`: VARCHAR(160) NULLABLE
- `city`: VARCHAR(100) NULLABLE
- `preferred_contact`: VARCHAR(20) DEFAULT 'phone' (`phone`, `whatsapp`, `email`)
- `customer_message`: TEXT NULLABLE
- `status`: VARCHAR(30) DEFAULT 'new' INDEX (`new`, `contacted`, `quoted`, `closed`, `cancelled`)
- `quoted_total`: DECIMAL(10, 2) UNSIGNED NULLABLE
- `customer_visible_note`: TEXT NULLABLE
- `internal_admin_note`: TEXT NULLABLE
- `source`: VARCHAR(30) DEFAULT 'enquiry_cart' (`single_product`, `enquiry_cart`, `general`)
- `ip_address`: VARCHAR(45) NULLABLE
- `timestamps`

## 9. `enquiry_items`
- `id`: BIGINT UNSIGNED PK
- `enquiry_id`: FK -> `enquiries.id` (`cascadeOnDelete`)
- `product_id`: FK -> `products.id` NULLABLE (`nullOnDelete`)
- `product_name_snapshot`: VARCHAR(200)
- `product_sku_snapshot`: VARCHAR(64)
- `product_type_snapshot`: VARCHAR(30)
- `unit_price_snapshot`: DECIMAL(10, 2) UNSIGNED
- `quantity`: SMALLINT UNSIGNED DEFAULT 1
- `item_note`: VARCHAR(300) NULLABLE
- `timestamps`

## 10. `enquiry_status_logs`
- `id`: BIGINT UNSIGNED PK
- `enquiry_id`: FK -> `enquiries.id` (`cascadeOnDelete`)
- `changed_by_user_id`: FK -> `users.id` NULLABLE (`nullOnDelete`)
- `old_status`: VARCHAR(30) NULLABLE
- `new_status`: VARCHAR(30)
- `note`: TEXT NULLABLE
- `timestamps`
