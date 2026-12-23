<?php

namespace Tests\Feature;

use App\Enums\InventoryUnitStatus;
use App\Enums\RepairTicketStatus;
use App\Models\EnquiryCartItem;
use App\Models\InventoryUnit;
use App\Models\Order;
use App\Models\Product;
use App\Models\RepairTicket;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryDepthService;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3RepairsAndInventoryDepthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_repair_booking_honeypot_session_isolation_and_rate_limited_masked_tracking(): void
    {
        // Honeypot rejects spam submissions
        $this->post(route('repairs.store'), [
            'customer_name' => 'Bot Repair',
            'customer_phone' => '9876543210',
            'device_brand' => 'Apple',
            'device_model' => 'iPhone 13',
            'issue_category' => 'Battery Replacement',
            'problem_description' => 'Spam bot message',
            'website' => 'https://bot.example.com',
        ])->assertSessionHasErrors('website');

        // Valid repair booking succeeds
        $this->post(route('repairs.store'), [
            'customer_name' => 'Kiran Joshi',
            'customer_phone' => '+91 98450 55566',
            'device_brand' => 'Apple',
            'device_model' => 'iPhone 13 Pro',
            'imei_or_serial' => '356789123456789',
            'issue_category' => 'Broken Display / Touch',
            'problem_description' => 'Cracked OLED glass, touch still responsive.',
        ])->assertRedirect();

        $ticket = RepairTicket::firstOrFail();
        $this->assertStringStartsWith('DSE-REP-', $ticket->ticket_number);
        $this->assertSame('9845055566', $ticket->customer_phone);
        $this->assertDatabaseHas('repair_ticket_logs', [
            'repair_ticket_id' => $ticket->id,
            'new_status' => RepairTicketStatus::Received->value,
        ]);

        // Guest session isolation on confirmation page
        $this->flushSession();
        $this->get(route('repairs.confirmation', $ticket->ticket_number))->assertForbidden();

        // Tracker rejects mismatched phone
        $this->post(route('track-repair.lookup'), [
            'ticket_number' => $ticket->ticket_number,
            'customer_phone' => '9999999999',
        ])->assertOk()->assertSee('No matching repair ticket found');

        // Tracker succeeds on exact match and masks full IMEI (exposing only last 4)
        $resp = $this->post(route('track-repair.lookup'), [
            'ticket_number' => $ticket->ticket_number,
            'customer_phone' => '9845055566',
        ]);
        $resp->assertOk();
        $resp->assertSee($ticket->ticket_number);
        $resp->assertSee('6789');
        $resp->assertDontSee('356789123456789');

        // Rate limit (throttle:5,1) triggers 429 on 6th attempt
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('track-repair.lookup'), [
                'ticket_number' => $ticket->ticket_number,
                'customer_phone' => '9845055566',
            ]);
        }

        $this->post(route('track-repair.lookup'), [
            'ticket_number' => $ticket->ticket_number,
            'customer_phone' => '9845055566',
        ])->assertStatus(429);
    }

    public function test_account_repair_policy_idor_and_private_admin_note_protection(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($owner)->post(route('repairs.store'), [
            'customer_name' => $owner->name,
            'customer_phone' => '9880011223',
            'device_brand' => 'OnePlus',
            'device_model' => 'OnePlus 11R',
            'issue_category' => 'Charging Port / IC',
            'problem_description' => 'Warp charge intermittent.',
        ])->assertRedirect();

        $ticket = RepairTicket::firstOrFail();

        // Non-admin cannot access admin repairs
        $this->actingAs($owner)->get(route('admin.repairs.index'))->assertForbidden();

        // Admin updates ticket with public diagnosis + secret internal note
        $this->actingAs($admin)->patch(route('admin.repairs.update', $ticket), [
            'status' => RepairTicketStatus::Repairing->value,
            'technician_name' => 'Ramesh Bench',
            'estimated_cost' => 1800.00,
            'final_cost' => 1750.00,
            'diagnosis_notes' => 'Sub-board flex oxidation cleaned and USB-C port replaced.',
            'internal_admin_note' => 'SECRET_TECH_MARGIN_950',
            'status_note' => 'Started USB-C port rework.',
        ])->assertRedirect(route('admin.repairs.show', $ticket));

        // Owner sees diagnosis & public timeline, NEVER sees private note or IP
        $ownerView = $this->actingAs($owner)->get(route('account.repairs.show', $ticket));
        $ownerView->assertOk();
        $ownerView->assertSee('Sub-board flex oxidation cleaned');
        $ownerView->assertDontSee('SECRET_TECH_MARGIN_950');

        // Another user receives 403 Forbidden (IDOR blocked)
        $this->actingAs($other)->get(route('account.repairs.show', $ticket))->assertForbidden();
    }

    public function test_imei_unit_reservation_sold_and_refund_release_lifecycle(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $phone = Product::factory()->create([
            'price' => 24000.00,
            'stock_quantity' => 2,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        // Admin registers two IMEI units; duplicate IMEI fails uniqueness check
        $this->actingAs($admin)->post(route('admin.inventory-units.store'), [
            'product_id' => $phone->id,
            'imei_number' => '351111222233331',
            'battery_health_percent' => 94,
            'purchase_cost' => 18500,
        ])->assertRedirect(route('admin.inventory-units.index'));

        $this->actingAs($admin)->post(route('admin.inventory-units.store'), [
            'product_id' => $phone->id,
            'imei_number' => '351111222233331',
        ])->assertSessionHasErrors('imei_number');

        $this->actingAs($admin)->post(route('admin.inventory-units.store'), [
            'product_id' => $phone->id,
            'imei_number' => '351111222233332',
            'battery_health_percent' => 91,
        ])->assertRedirect();

        $unit1 = InventoryUnit::where('imei_number', '351111222233331')->firstOrFail();

        // Checkout reserves unit1 for 15 minutes
        EnquiryCartItem::create(['user_id' => $customer->id, 'product_id' => $phone->id, 'quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.place-order'), [
            'customer_name' => 'Test Buyer',
            'customer_phone' => '9876543210',
            'address_line_1' => '10 Residency Rd',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560025',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $unit1->refresh();
        $this->assertNotNull($order->stock_reserved_until);
        $this->assertSame(InventoryUnitStatus::Reserved, $unit1->status);
        $this->assertSame($order->id, $unit1->order_id);

        // Payment capture converts reserved unit to Sold
        app(RazorpayService::class)->markOrderPaid($order, 'order_UnitTest1', 'pay_UnitTest1', 'sig', 'upi');
        $unit1->refresh();
        $this->assertSame(InventoryUnitStatus::Sold, $unit1->status);
        $this->assertNotNull($unit1->sold_at);

        // Refund webhook releases Sold unit back to Available
        app(RazorpayService::class)->markPaymentRefunded($order, 'pay_UnitTest1');
        $unit1->refresh();
        $this->assertSame(InventoryUnitStatus::Available, $unit1->status);
        $this->assertNull($unit1->order_id);
        $this->assertNull($unit1->sold_at);

        // Expired reservation auto-releases on sweep
        $unit1->update([
            'status' => InventoryUnitStatus::Reserved->value,
            'reserved_until' => now()->subMinutes(5),
        ]);
        app(InventoryDepthService::class)->releaseExpiredReservations();
        $unit1->refresh();
        $this->assertSame(InventoryUnitStatus::Available, $unit1->status);
    }

    public function test_suppliers_purchase_restock_and_low_stock_threshold_alerts(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $part = Product::factory()->create([
            'name' => 'OnePlus 11R OLED Assembly',
            'stock_quantity' => 3,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        // Non-admin blocked from suppliers desk
        $this->actingAs($customer)->get(route('admin.suppliers.index'))->assertForbidden();

        // Low stock dashboard & suppliers view flag product where stock (3) <= threshold (5)
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('OnePlus 11R OLED Assembly')
            ->assertSee('Low Stock Alerts');

        // Admin adds vendor and records restock purchase
        $this->actingAs($admin)->post(route('admin.suppliers.store'), [
            'name' => 'SP Road Spares Wholesale',
            'contact_person' => 'Mahesh',
            'phone' => '9845011122',
            'gstin' => '29ABCDE1234F1Z5',
        ])->assertRedirect(route('admin.suppliers.index'));

        $supplier = Supplier::firstOrFail();

        $this->actingAs($admin)->post(route('admin.suppliers.purchases.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $part->id,
            'reference_invoice_no' => 'SPR-2026-091',
            'quantity' => 5,
            'unit_cost' => 1200.00,
        ])->assertRedirect(route('admin.suppliers.index'));

        $part->refresh();
        $this->assertSame(8, $part->stock_quantity);
        $this->assertDatabaseHas('purchase_logs', [
            'supplier_id' => $supplier->id,
            'product_id' => $part->id,
            'quantity' => 5,
            'total_cost' => 6000.00,
        ]);
    }
}
