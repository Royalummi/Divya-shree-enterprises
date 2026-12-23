---
name: enquiry-workflow-builder
description: >-
  Guides implementing the Phase 1 Enquiry System for Divya Shree Enterprises: single-product quick enquiries, session/DB-backed Enquiry Cart with login merge, customer enquiry tracking, guest lookup, and admin quotation/status management. Use when building or modifying cart, enquiry submission, tracking, or admin enquiry routes.
---

# Enquiry Workflow Builder

Use this skill when building or maintaining the Phase 1 Enquiry System (no payment gateway in Phase 1).

## Core Flows to Implement

1. **Enquiry Cart (`app/Services/EnquiryCartService.php`)**
   - Supports both guests (keyed by `session()->getId()`) and authenticated customers (keyed by `user_id`).
   - On user login (`Login` event listener), merge any guest `session_id` cart items into the user's `user_id` cart items cleanly without duplicating products (sum quantities safely within reasonable max bounds, e.g., `1..99`).
   - Only allow adding `is_active = true` products.
2. **Single-Product Quick Enquiry & Cart Submission (`app/Services/EnquiryService.php`)**
   - Wrap creation in `DB::transaction(...)`.
   - Generate collision-safe `reference_number` (format: `DSE-YYYYMM-XXXX`, retrying or locking on uniqueness).
   - Copy **snapshot fields** (`product_name_snapshot`, `product_sku_snapshot`, `product_type_snapshot`, `unit_price_snapshot`) into `enquiry_items` so historical enquiries stay accurate if catalog items change later.
   - Record an initial `enquiry_status_logs` entry (`old_status = null`, `new_status = 'new'`).
   - Clear the Enquiry Cart only when `source === 'enquiry_cart'`.
3. **Customer Tracking & Guest Lookup (IDOR-Safe)**
   - **Logged-in Customers (`/account/enquiries`, `/account/enquiries/{enquiry}`):**
     - Enforce `EnquiryPolicy::view` (`$enquiry->user_id === $user->id`).
     - Render only customer-safe fields (`reference_number`, `status`, `quoted_total`, `customer_visible_note`, `items`, `created_at`). NEVER render `internal_admin_note` or `ip_address`.
   - **Guest Lookup (`/track-enquiry`):**
     - Require BOTH exact `reference_number` AND normalized 10-digit `customer_phone`.
     - Protect with `throttle:5,1` middleware to block brute-force enumeration.
     - Return a generic "No matching enquiry found" message on mismatch so attackers cannot tell whether a reference number exists.
4. **Admin Enquiry Management (`/admin/enquiries`)**
   - Allow filtering by `status`, `source`, and search (`reference_number`, `customer_name`, `customer_phone`).
   - Status transitions (`new`, `contacted`, `quoted`, `closed`, `cancelled`) MUST insert a row in `enquiry_status_logs` with `auth()->id()`.
   - Separate `customer_visible_note` (shown to customer) from `internal_admin_note` (admin-only).

## Phase 2 Readiness Rule

- Keep `enquiries.quoted_total` and `enquiry_items.unit_price_snapshot` intact so Phase 2 can add a `quotes` / `orders` conversion service (`convertEnquiryToOrder(Enquiry $enquiry)`) without breaking Phase 1 data.

## Verification

- Feature tests must verify:
  - Guest can add to Enquiry Cart, log in, and keep cart items merged.
  - Submitting single-product and cart enquiries creates `DSE-*` records with accurate item snapshots.
  - Customer A receives `403` when requesting Customer B's `/account/enquiries/{id}`.
  - Guest lookup rejects mismatched phone/reference and enforces rate limiting.
  - Admin status updates create `enquiry_status_logs` entries.
