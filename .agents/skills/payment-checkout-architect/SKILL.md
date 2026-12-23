---
name: payment-checkout-architect
description: >-
  Guides implementing Phase 2 Direct Cart Checkout, Razorpay prepaid payment verification, idempotent webhooks, atomic stock locking, and private GST PDF invoices for Divya Shree Enterprises. Use when modifying orders, checkout, Razorpay integration, webhooks, or invoices.
---

# Payment & Checkout Architect (Divya Shree Enterprises — Phase 2)

Use this skill whenever working on Cart Checkout, Orders, Razorpay payments, Webhooks, or GST PDF Invoices.

## Non-Negotiable Security & Integrity Rules

1. **Server-Side Amount Authority:**
   - Compute `subtotal`, `shipping_total`, `gst_total`, and `grand_total` strictly server-side in `PricingAndTaxService` / `OrderService`. Never read amounts from request input.
2. **Atomic Stock Reservation & Deduction:**
   - Verify stock (`quantity <= stock_quantity`) on cart/checkout, and decrement `products.stock_quantity` ONLY inside `DB::transaction()` with `lockForUpdate()` when payment is confirmed, guarding against overselling 1-unit used/repaired phones.
3. **Cryptographic Razorpay Verification:**
   - Checkout callback signature: `hash_hmac('sha256', $razorpayOrderId.'|'.$razorpayPaymentId, config('services.razorpay.secret'))` compared using `hash_equals()`.
   - Webhook (`POST /webhooks/payments/razorpay`): verify `X-Razorpay-Signature` over raw request body (`$request->getContent()`) using `hash_equals()` before parsing or modifying any DB state.
4. **Idempotency:**
   - Persist `payment_webhook_events.event_id` (unique) and `payments.gateway_payment_id` (unique) so duplicate callbacks or webhook retries never double-confirm orders or double-decrement stock.
5. **Private GST Invoices & IDOR Protection:**
   - Store generated PDFs on `local` private disk (`storage/app/private/invoices/...`). Serve downloads exclusively via `OrderPolicy::view` (owning user or admin).
6. **Guest Order Tracking Hardening:**
   - `/track-order` MUST require both exact `order_number` and normalized 10-digit `customer_phone` under `throttle:5,1`, returning a generic error on mismatch.
