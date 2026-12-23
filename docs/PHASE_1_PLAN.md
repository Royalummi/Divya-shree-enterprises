# Divya Shree Enterprises — E-Commerce Platform Plan & Scope

**Platform Name:** Divya Shree Enterprises  
**Tech Stack:** Laravel (PHP 8.2+), MySQL 8+, Blade Templates, Tailwind CSS, Alpine.js  
**Business Domain:** Used Phones, Repaired/Refurbished Phones, and Mobile Components / Spare Parts  
**Phase 1 Ordering Model:** Enquiry System (Single-Product Quick Enquiry + Multi-Item Enquiry Cart), with optional Customer Accounts for enquiry tracking and a full Admin Panel. Online payment gateway & checkout are deferred to Phase 2+.

---

## 1. Multi-Phase Roadmap Overview

| Phase | Goal | Key Capabilities |
| :--- | :--- | :--- |
| **Phase 1 (Current)** | **Complete Enquiry-Based Storefront & Admin Operations** | Product catalog (Used Phones, Repaired Phones, Mobile Components), search & filters, product detail specs, single-product enquiry, multi-item Enquiry Cart, optional Customer Auth + Enquiry Tracking, Admin Panel (CRUD, image uploads, enquiry status & quote notes), security hardening, automated feature tests. |
| **Phase 2** | **Quotations, Checkout & Payment Gateway** | Convert enquiries into formal price quotes, customer checkout flow, shipping address & delivery charge calculation, Razorpay/Cashfree/PayU payment gateway integration with webhook signature verification, order & invoice generation (GST-ready PDF). |
| **Phase 3** | **Repair Service Tracking & Inventory Depth** | Customer repair booking & live repair ticket status tracking, IMEI/serial-level unit tracking for phones, stock reservation on checkout, low-stock alerts for components, supplier/purchase logs. |
| **Phase 4** | **Growth, Notifications & Analytics** | WhatsApp Business API & automated email/SMS notifications, customer reviews/ratings (verified enquiries/orders), wishlist, bulk B2B component pricing tiers, sales & enquiry conversion analytics. |

---

## 2. Phase 1 Detailed Functional Scope

### 2.1 Storefront (Customer-Facing — Blade + Tailwind + Alpine.js)
1. **Home Page**
   - Brand header for **Divya Shree Enterprises**, search bar, category quick links (**Used Phones**, **Repaired Phones**, **Mobile Components**), Enquiry Cart badge counter.
   - Featured / newly added listings across all three product types.
   - Trust highlights (tested devices, quality-checked repairs, genuine spare parts, warranty info).
2. **Catalog & Filtering (`/products`, `/category/{slug}`)**
   - Filter by:
     - **Product Type:** `used_phone`, `repaired_phone`, `component`
     - **Brand** (Apple, Samsung, Xiaomi, OnePlus, Vivo, Realme, etc.)
     - **Condition Grade** (for phones: `Mint`, `Good`, `Fair`, `Refurbished`)
     - **Price Range** (indicative price in INR ₹)
     - **Availability** (`In Stock` / `Out of Stock`)
     - **Component Compatibility** (search by phone model, e.g., "iPhone 13 Display", "Redmi Note 11 Battery")
   - Sorting: Latest, Price Low-to-High, Price High-to-Low.
   - Pagination (server-side Laravel pagination).
3. **Product Detail Page (`/products/{slug}`)**
   - Multi-image gallery (Alpine.js thumbnail switcher).
   - Clear badge for Product Type (`Used Phone`, `Repaired Phone`, `Component`), Condition Grade, Stock status, Indicative Price, and Warranty duration (e.g., 7 days / 1 month / 3 months / No warranty).
   - Structured specification table:
     - **Phones (Used / Repaired):** Brand, Model, Storage, RAM, Color, Battery Health %, Network/5G, Physical Condition Notes, Accessories Included, and for **Repaired Phones**: *Repairs Performed / Parts Replaced* summary.
     - **Components:** Component Type (Display, Battery, Charging Port, Camera, Back Glass, Motherboard IC, etc.), Compatible Phone Models, Quality Grade (OEM / Original Pull / High-Copy), Warranty.
   - Dual CTAs:
     - **"Enquire Now"** (opens quick enquiry modal / form pre-filled with this product).
     - **"Add to Enquiry Cart"** (adds item + quantity to Enquiry Cart via Alpine/fetch or form POST).
4. **Enquiry Cart & Submission (`/enquiry-cart`)**
   - Persistent Enquiry Cart (session-backed for guests, database-backed & merged on login for authenticated customers).
   - Update quantities, remove items, add per-item notes (optional).
   - Checkout-style **Submit Enquiry** form:
     - Customer Name, Phone Number (10-digit validated), Email (optional or required), City/Location, Preferred Contact Method (Phone Call / WhatsApp / Email), General Message/Requirements.
     - Generates unique **Enquiry Reference Number** (e.g. `DSE-202612-0042`).
5. **Customer Accounts & Enquiry Tracking (Optional Login)**
   - Guests can submit enquiries without registering.
   - Customers can **Register / Login** (`/register`, `/login`) to:
     - View all their submitted enquiries in a **My Enquiries** dashboard (`/account/enquiries`).
     - See real-time enquiry status (`New`, `In Review`, `Quoted`, `Closed`, `Cancelled`) and public admin remarks/quoted price.
   - **Guest Enquiry Lookup** (`/track-enquiry`): lookup by `Enquiry Reference` + `Phone Number` (rate-limited, exact match required to prevent enumeration).
6. **Static & Trust Pages**
   - About Divya Shree Enterprises, Warranty & Grading Policy, Contact Us (general enquiry form).

### 2.2 Admin Panel (`/admin/...` — Protected by Auth + `admin` Role Middleware)
1. **Admin Dashboard**
   - KPI summary cards: Total Active Products (by type), Total Enquiries, Pending (`New`) Enquiries, Enquiries This Week.
   - Recent enquiries table with quick status jump.
2. **Category & Brand Management**
   - CRUD for Categories (hierarchical or flat under the 3 core product types) and Brands.
3. **Product Management (Unified + Type-Specific Specs)**
   - Create / Edit / Soft-Delete products.
   - Product Type selector dynamically shows relevant spec fields (Phone specs vs. Repair specs vs. Component compatibility fields) using Alpine.js.
   - Multi-image upload with primary image selection & image deletion.
   - Toggle `is_active` / `is_featured` and update `stock_quantity`.
4. **Enquiry Management**
   - Filterable list by Status, Date, Search (by reference code, customer name, phone).
   - Enquiry detail view: customer contact info, requested items with snapshot prices & quantities, customer message.
   - Update status (`new` -> `contacted` -> `quoted` -> `closed` / `cancelled`), record `quoted_total`, add `customer_visible_note` and `internal_admin_note` (never exposed to customers).
   - Audit log of who changed the status and when.
5. **Customer List (Read-Only / Basic Management)**
   - View registered customers and their enquiry history.

---

## 3. Proposed Application Structure (Laravel 11/12 Standard + Modular Domain Organization)

```text
d:\Ecommerce\
├── AGENTS.md                         # Project structure, coding & security rules for agents
├── .agents/
│   └── skills/                       # Specialized Antigravity development skills
│       ├── laravel-ecommerce-scaffolder/
│       ├── catalog-mysql-architect/
│       ├── enquiry-workflow-builder/
│       └── laravel-security-auditor/
├── docs/
│   ├── PHASE_1_PLAN.md               # This plan & architecture specification
│   └── ENVIRONMENT_SETUP.md          # Windows PHP / Composer / MySQL / Node setup guide
└── (Laravel application root once initialized)
    ├── app/
    │   ├── Enums/                    # ProductType, ConditionGrade, EnquiryStatus, UserRole
    │   ├── Http/
    │   │   ├── Controllers/
    │   │   │   ├── Storefront/       # HomeController, ProductController, EnquiryCartController, EnquiryController, AccountEnquiryController
    │   │   │   └── Admin/            # DashboardController, ProductController, CategoryController, BrandController, EnquiryController
    │   │   ├── Middleware/           # EnsureUserIsAdmin, SecurityHeaders
    │   │   └── Requests/             # Strict FormRequest classes per action
    │   ├── Models/                   # User, Brand, Category, Product, ProductImage, PhoneSpec, ComponentSpec, EnquiryCartItem, Enquiry, EnquiryItem, EnquiryStatusLog
    │   ├── Policies/                 # EnquiryPolicy, ProductPolicy
    │   └── Services/                 # EnquiryService, EnquiryCartService, ProductImageService
    ├── database/
    │   ├── migrations/
    │   ├── factories/
    │   └── seeders/
    ├── resources/
    │   ├── views/
    │   │   ├── layouts/              # app.blade.php (storefront), admin.blade.php
    │   │   ├── components/           # product-card, badge, alert, modal, spec-table
    │   │   ├── storefront/
    │   │   ├── account/
    │   │   └── admin/
    │   ├── css/app.css
    │   └── js/app.js
    ├── routes/
    │   ├── web.php
    │   ├── auth.php
    │   └── admin.php
    └── tests/
        └── Feature/                  # Catalog, EnquiryCart, EnquirySubmission, IDOR/Security, AdminCRUD
```

---

## 4. Core MySQL Database Design (Phase 1)

All tables use `InnoDB`, `utf8mb4_unicode_ci`, explicit foreign keys, and `DECIMAL(10, 2)` for monetary amounts.

1. **`users`**: `id`, `name`, `email` (unique), `phone` (nullable, indexed), `password`, `role` (`customer` | `admin`), `is_active`, `email_verified_at`, `timestamps`.
2. **`brands`**: `id`, `name`, `slug` (unique), `is_active`, `timestamps`.
3. **`categories`**: `id`, `name`, `slug` (unique), `product_type` (`used_phone` | `repaired_phone` | `component`), `description`, `is_active`, `timestamps`.
4. **`products`**:
   - `id`, `sku` (unique), `name`, `slug` (unique), `product_type` (`used_phone` | `repaired_phone` | `component`), `brand_id` (FK), `category_id` (FK)
   - `price` (`DECIMAL(10,2)`), `compare_at_price` (`DECIMAL(10,2)` nullable), `stock_quantity` (`INT UNSIGNED`)
   - `warranty_days` (`SMALLINT UNSIGNED DEFAULT 0`), `short_description`, `description`
   - `is_featured`, `is_active`, `softDeletes()`, `timestamps`.
5. **`product_images`**: `id`, `product_id` (FK cascade), `image_path`, `alt_text`, `is_primary`, `sort_order`, `timestamps`.
6. **`phone_specs`** (1:1 with `products` when `product_type` is `used_phone` or `repaired_phone`):
   - `id`, `product_id` (FK unique), `model_name`, `storage_gb`, `ram_gb`, `color`, `battery_health_percent` (nullable), `condition_grade` (`mint` | `good` | `fair` | `refurbished`), `network_type` (`4G` | `5G`), `imei_last_4` (nullable, internal/reference), `repair_summary` (nullable text — what was repaired/replaced), `included_accessories` (nullable string), `timestamps`.
7. **`component_specs`** (1:1 with `products` when `product_type` is `component`):
   - `id`, `product_id` (FK unique), `component_type` (e.g., `display`, `battery`, `charging_port`, `camera`, `housing`, `ic_chip`, `other`), `compatible_models` (`TEXT` / indexed for search), `quality_grade` (`oem` | `original_pull` | `aftermarket_a` | `standard`), `part_number` (nullable), `timestamps`.
8. **`enquiry_cart_items`**:
   - `id`, `session_id` (indexed, nullable), `user_id` (FK nullable), `product_id` (FK cascade), `quantity`, `notes` (nullable), `timestamps`.
9. **`enquiries`**:
   - `id`, `reference_number` (unique, e.g. `DSE-202612-0001`), `user_id` (FK nullable), `customer_name`, `customer_phone`, `customer_email` (nullable), `city` (nullable), `preferred_contact` (`phone` | `whatsapp` | `email`), `customer_message` (nullable)
   - `status` (`new` | `contacted` | `quoted` | `closed` | `cancelled`), `quoted_total` (`DECIMAL(10,2)` nullable), `customer_visible_note` (nullable), `internal_admin_note` (nullable)
   - `source` (`single_product` | `enquiry_cart` | `general`), `ip_address` (nullable), `timestamps`.
10. **`enquiry_items`**:
    - `id`, `enquiry_id` (FK cascade), `product_id` (FK nullOnDelete), `product_name_snapshot`, `product_sku_snapshot`, `product_type_snapshot`, `unit_price_snapshot` (`DECIMAL(10,2)`), `quantity`, `item_note` (nullable), `timestamps`.
11. **`enquiry_status_logs`**:
    - `id`, `enquiry_id` (FK cascade), `changed_by_user_id` (FK nullable), `old_status`, `new_status`, `note` (nullable), `timestamps`.

---

## 5. Phase 1 Build Sequence (Step-by-Step Execution Order)

1. **Milestone 1 — Environment & Laravel Bootstrap:** Install PHP 8.2+, Composer, MySQL 8+, Node.js; scaffold Laravel project; configure MySQL `.env`; install Tailwind CSS + Alpine.js + Breeze (auth scaffolding) + Security Headers middleware.
2. **Milestone 2 — Database & Models:** Create enums, migrations, Eloquent models with strict `$fillable` and relationships, factories, and realistic seeders (sample used phones, repaired phones, and components for Divya Shree Enterprises).
3. **Milestone 3 — Storefront Catalog & Search:** Home page, category/type filtering, spec tables, multi-image gallery, pagination, and secure query filters.
4. **Milestone 4 — Enquiry Cart & Submission Flow:** Single-product quick enquiry, Enquiry Cart add/update/remove/merge-on-login, rate-limited submission generating `DSE-*` reference numbers, confirmation page.
5. **Milestone 5 — Customer Portal & Guest Lookup:** Customer registration/login, "My Enquiries" history with Policy checks, and rate-limited Guest Enquiry Lookup (`reference_number` + `customer_phone`).
6. **Milestone 6 — Admin Panel:** Admin role middleware, Dashboard KPIs, Brand/Category CRUD, Product + Phone/Component Spec CRUD with secure image upload, Enquiry status/quote management + audit logs.
7. **Milestone 7 — Security Audit & Test Suite:** Run PHPUnit/Pest feature tests covering auth, IDOR prevention, mass assignment, file upload validation, rate limiting, and XSS/SQLi safety.
