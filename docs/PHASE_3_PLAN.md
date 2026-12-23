# Divya Shree Enterprises — Phase 3 Plan (Repair Service Tracking & Inventory Depth)

**Platform Name:** Divya Shree Enterprises  
**Prerequisite:** Phase 1 & Phase 2 Complete (`84 passed`, `522 assertions`), SEO/AIO/GEO/AEO/SXO & Red/Blue Matrix verified.

---

## 1. Phase 3 Scope & Deliverables

1. **Repair Service Booking & Live Ticket Tracking**
   - **Customer Repair Desk (`/repair-service`):** Public + authenticated repair booking form (device brand, model, optional IMEI/serial, issue category, problem description) with honeypot + `throttle:10,1` protection and unique `DSE-REP-YYYYMM-XXXX` ticket IDs.
   - **Customer Portal (`/account/repairs`, `/account/repairs/{repairTicket}`):** Protected by `RepairTicketPolicy` (`403` IDOR denial), hiding `internal_admin_note` and `ip_address`.
   - **Guest Repair Lookup (`/track-repair`):** Requires both `ticket_number` + normalized 10-digit `customer_phone` under `throttle:5,1`, masking full IMEI down to last 4 digits.
   - **Admin Repair Desk (`/admin/repairs`):** Filterable ticket queue, technician assignment, diagnosis notes, estimated/final INR repair cost, and audited `repair_ticket_logs`.

2. **IMEI / Serial-Level Inventory & Checkout Stock Reservation**
   - **`inventory_units` table & Admin `/admin/inventory-units`:** Tracks individual handsets by `imei_number`, `serial_number`, `battery_health_percent`, `cosmetic_grade`, `purchase_cost`, `status` (`available` | `reserved` | `sold` | `defective` | `returned`), and linked `order_id`.
   - **Reservation Lifecycle (`orders.stock_reserved_until` + `inventory_units.reserved_until`):** Pending Razorpay checkouts record a 15-minute reservation window; paid captures mark allocated `InventoryUnit` rows `sold`, and Razorpay webhook refunds release units back to `available`.

3. **Suppliers, Restock Purchase Logs & Low-Stock Alerts**
   - **`suppliers` & `purchase_logs` tables (`/admin/suppliers`):** Manage vendor contacts & GSTINs and log incoming spare-part/phone purchases inside `DB::transaction()` (atomically incrementing `products.stock_quantity`).
   - **Per-Product Low-Stock Threshold (`products.low_stock_threshold`):** Admin Dashboard surfaces component & device restock alerts whenever `stock_quantity <= low_stock_threshold`.
