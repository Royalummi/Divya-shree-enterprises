# Divya Shree Enterprises — Phase 2 Plan & Architecture (Quotations, Checkout & Payment Gateway)

**Platform Name:** Divya Shree Enterprises  
**Prerequisite:** Phase 1 Complete (Catalog, Enquiry System, Customer Tracking, Admin Operations, Security Baseline, 60 passing tests).  
**Locked Phase 2 Decisions:**
- **Payment Gateway:** **Razorpay** (UPI, Cards, NetBanking — **Prepaid Online Payment only**, no Cash on Delivery).
- **Checkout Model:** **Direct Cart Checkout** (upgrades the storefront Enquiry Cart into a full Shopping Cart + Razorpay Checkout flow; historical Phase 1 `enquiries` remain accessible for reference/tracking, and Single-Product Quick Questions remain optional).
- **Invoicing:** **GST-Compliant PDF Invoices** (CGST+SGST for intra-state vs. IGST for inter-state, HSN codes, optional buyer GSTIN).

---

## 1. Phase 2 Customer Purchase Flow

1. **Standard Shopping Cart & Checkout (`/cart`, `/checkout`)**
   - Replaces the Phase 1 Enquiry Cart checkout with a full **Shopping Cart** (`cart_items` / migrated from `enquiry_cart_items`) with real-time stock validation (`quantity <= stock_quantity`), guest-to-user merge on login, and direct **Proceed to Checkout**.
   - At `/checkout`, the buyer selects or adds a delivery `Address` (6-digit Indian pincode validation), optionally enters a `billing_gstin`, reviews server-computed subtotal + shipping + GST breakdown, and clicks **Pay Securely via Razorpay**.
2. **Razorpay Order, Checkout & Verification**
   - Backend creates a pending `Order` (`order_status = pending_payment`, `payment_status = pending`) and initializes a **Razorpay Order** (`rzp_order_...`) for the exact server-computed `grand_total` in paise (`grand_total * 100`).
   - Razorpay Checkout opens cleanly over the storefront; on completion, backend verifies `razorpay_order_id`, `razorpay_payment_id`, and `razorpay_signature` (`hash_hmac('sha256', ...)` + `hash_equals()`), atomically decrements `products.stock_quantity`, marks the order `confirmed` / `paid`, and generates the private **GST Tax Invoice PDF**.
   - Signed Razorpay webhook (`POST /webhooks/payments/razorpay`) acts as an idempotent fallback (`payment.captured`, `payment.failed`, `refund.processed`) so interrupted browser redirects still confirm orders reliably.

---

## 2. Proposed MySQL Schema Additions (Phase 2)

All new tables use `InnoDB`, `utf8mb4_unicode_ci`, `DECIMAL(10, 2)` for INR amounts, and explicit foreign keys.

1. **`addresses`**
   - `id`, `user_id` (FK cascade), `label` (`Home`, `Workshop`, `Office`), `full_name`, `phone` (10-digit), `address_line_1`, `address_line_2` (nullable), `landmark` (nullable), `city`, `state`, `pincode` (`CHAR(6)`), `is_default`, `timestamps`.
2. **`orders`**
   - `id`, `order_number` (unique, e.g. `DSE-ORD-202612-0001`), `user_id` (FK nullable `nullOnDelete`), `enquiry_id` (FK nullable `nullOnDelete`), `customer_name`, `customer_phone`, `customer_email` (nullable)
   - `shipping_address_snapshot` (`JSON`), `billing_gstin` (`VARCHAR(15)` nullable)
   - `subtotal` (`DECIMAL(10,2)`), `discount_total` (`DECIMAL(10,2)`), `shipping_total` (`DECIMAL(10,2)`), `gst_total` (`DECIMAL(10,2)`), `grand_total` (`DECIMAL(10,2)`)
   - `payment_method` (`razorpay`), `payment_status` (`pending` | `paid` | `failed` | `refunded`), `order_status` (`pending_payment` | `confirmed` | `packed` | `shipped` | `delivered` | `cancelled`)
   - `courier_name` (nullable), `tracking_number` (nullable), `shipped_at` (nullable), `delivered_at` (nullable), `ip_address` (nullable), `timestamps`.
3. **`order_items`**
   - `id`, `order_id` (FK cascade), `product_id` (FK nullable `nullOnDelete`)
   - `product_name_snapshot`, `product_sku_snapshot`, `product_type_snapshot`, `hsn_code_snapshot` (nullable, e.g. `8517` for phones), `gst_rate_snapshot` (`DECIMAL(5,2)`), `unit_price_snapshot` (`DECIMAL(10,2)`), `quantity`, `line_total` (`DECIMAL(10,2)`), `timestamps`.
4. **`payments`**
   - `id`, `order_id` (FK cascade), `gateway` (`razorpay`), `gateway_order_id` (indexed), `gateway_payment_id` (unique nullable for idempotency), `gateway_signature` (nullable), `amount` (`DECIMAL(10,2)`), `currency` (`CHAR(3)` default `INR`), `status` (`created` | `authorized` | `captured` | `failed` | `refunded`), `method` (`upi` | `card` | `netbanking` | `wallet`), `failure_reason` (nullable), `paid_at` (nullable), `timestamps`.
5. **`payment_webhook_events`**
   - `id`, `gateway`, `event_id` (unique), `event_type`, `signature_valid` (`BOOLEAN`), `processed_at` (nullable), `payload` (`JSON`), `timestamps`.
6. **`invoices`**
   - `id`, `invoice_number` (unique, e.g. `DSE-INV-2026-0001`), `order_id` (FK unique cascade), `gst_type` (`cgst_sgst` | `igst`), `taxable_amount` (`DECIMAL(10,2)`), `cgst_amount` (`DECIMAL(10,2)`), `sgst_amount` (`DECIMAL(10,2)`), `igst_amount` (`DECIMAL(10,2)`), `total_amount` (`DECIMAL(10,2)`), `pdf_path` (`VARCHAR(255)` stored on **private** disk), `issued_at`, `timestamps`.
7. **`order_status_logs`**
   - `id`, `order_id` (FK cascade), `changed_by_user_id` (FK nullable `nullOnDelete`), `old_status`, `new_status`, `note` (nullable), `timestamps`.
8. **Product & Enquiry Column Additions**
   - `products`: add `hsn_code` (nullable `VARCHAR(16)`), `gst_rate` (`DECIMAL(5,2)` default `18.00`), `allow_direct_checkout` (`BOOLEAN` default `true`).
   - `enquiries`: add `quote_expires_at` (`TIMESTAMP` nullable), `shipping_fee` (`DECIMAL(10,2)` nullable), `converted_order_id` (nullable FK -> `orders.id`).

---

## 3. Mandatory Phase 2 Security & Integrity Controls

1. **Zero Client-Side Price/Amount Trust:**
   - Totals, discounts, shipping charges, and GST are computed strictly server-side from database `products.price` or admin-verified `enquiries.quoted_total`. Never read `total` or `amount` from checkout POST requests.
2. **Cryptographic Signature & Webhook Verification:**
   - Verify payment callback signatures using `hash_hmac('sha256', ...)` + constant-time `hash_equals()`.
   - Verify gateway webhook HMAC headers before processing any event; reject invalid signatures with `401/403`.
3. **Idempotency & Concurrency Stock Locking:**
   - Enforce unique `gateway_payment_id` and `payment_webhook_events.event_id` so retried callbacks/webhooks never double-confirm orders or double-decrement inventory.
   - Wrap payment capture -> stock decrement inside `DB::transaction()` using `lockForUpdate()` and `where('stock_quantity', '>=', $qty)` guards so limited 1-of-1 used phones cannot be oversold.
4. **Private Invoice Storage & IDOR Protection:**
   - Store generated GST PDFs in `storage/app/private/invoices/` (never in `public/storage/`).
   - Serve PDFs exclusively through `InvoiceController::download` protected by `OrderPolicy::view` (`$order->user_id === $user->id` or Admin).
5. **CSP & Secret Hygiene:**
   - Keep `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, and `RAZORPAY_WEBHOOK_SECRET` (or Cashfree equivalents) strictly in `.env` (sanitized placeholders in `.env.example`).
   - Extend `SecurityHeaders` CSP strictly to the selected gateway's official checkout domain (`script-src`, `frame-src`, `connect-src`) without adding `'unsafe-eval'` or wildcards.
6. **Guest Order Lookup Hardening:**
   - Require `order_number` + normalized 10-digit `customer_phone` under `throttle:5,1` with generic error messages (same anti-enumeration pattern as Phase 1 `/track-enquiry`).

---

## 4. Phase 2 Build Milestones

| Milestone | Scope | Key Deliverables |
| :--- | :--- | :--- |
| **Milestone 8** | **Addresses, Cart Upgrade & Order Schema** | Update `AGENTS.md` for Phase 2 scope + Razorpay CSP/security rules, Phase 2 migrations, Enums (`OrderStatus`, `PaymentStatus`, `PaymentMethod`), `Address`/`Order`/`OrderItem`/`Payment`/`Invoice` models, Customer Address Book CRUD, Shipping & GST calculator service. |
| **Milestone 9** | **Shopping Cart & Direct Checkout** | Upgrade Enquiry Cart to Shopping Cart with live stock cap, Checkout page (`/checkout`) with address selection, optional buyer GSTIN, server-side GST/shipping calculation, and atomic stock check. |
| **Milestone 10** | **Razorpay Payment & Webhooks** | `RazorpayService` (server-side Razorpay order creation in paise, HMAC-SHA256 callback verification via `hash_equals`), CSRF-exempt signed webhook (`POST /webhooks/payments/razorpay`) with `event_id` idempotency, and `lockForUpdate()` stock deduction. |
| **Milestone 11** | **GST PDF Invoices & Order Tracking** | `barryvdh/laravel-dompdf` GST invoice template (CGST+SGST vs. IGST, HSN codes), private disk storage (`storage/app/private/invoices`), `OrderPolicy`-protected PDF download, Customer `/account/orders` + `/track-order`. |
| **Milestone 12** | **Admin Orders, Refunds & Security Audit** | Admin Orders list, courier tracking & status workflow (`confirmed -> packed -> shipped -> delivered`), Razorpay payment logs & refund status view, concurrency/webhook/IDOR/amount-tampering feature tests. |
