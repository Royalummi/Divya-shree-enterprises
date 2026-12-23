# Divya Shree Enterprises — Phase 4 Plan (Growth, Notifications & Analytics)

**Platform Name:** Divya Shree Enterprises  
**Prerequisite:** Phases 1–3 Complete (`88 passed`, `569 assertions`).

---

## 1. Phase 4 Scope & Deliverables

1. **Verified Customer Reviews & Ratings (`product_reviews`)**
   - Only authenticated buyers with a **Paid Order** containing the product (or a quoted/closed enquiry for quote-only items) can submit a 1–5 star review (`unique(product_id, user_id)` anti-spam guard).
   - Automatic SEO/GEO `AggregateRating` enrichment inside `SeoSchemaService::productSchemas()`, plus `/admin/reviews` moderation controls.

2. **Customer Wishlist (`/account/wishlist`)**
   - Persistent DB-backed `wishlists` table with `WishlistPolicy` (`403` IDOR denial), toggle button on Product Detail Pages, and Saved Items dashboard.

3. **Bulk B2B Component Pricing Tiers (`bulk_pricing_tiers`)**
   - Per-product quantity tier discounts (e.g. `5+` / `10+` units for spare displays/batteries) managed in Admin Product Edit (`/admin/products/{product}/edit`).
   - Strictly evaluated server-side inside `PricingAndTaxService` and `OrderService` (zero client-side price manipulation).

4. **Automated Notifications (`Mail` + WhatsApp Business API Adapter + `notification_logs`)**
   - Sends transactional emails (`OrderConfirmedMail`, `OrderStatusUpdatedMail`, `RepairStatusUpdatedMail`) when customer email is provided and dispatches WhatsApp Business Cloud API template alerts when `WHATSAPP_API_TOKEN` & `WHATSAPP_PHONE_NUMBER_ID` are configured (gracefully logging `skipped` in local dev + surfacing `wa.me` quick links in Admin).

5. **Sales & Enquiry Conversion Analytics (`/admin/analytics`)**
   - Paid Revenue (7d / 30d / All-Time), AOV, GST Split (`CGST+SGST` vs `IGST`), Order/Enquiry/Repair conversion funnel metrics, Top Products, and Notification delivery logs.
