<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RepairTicketStatus;
use App\Models\BulkPricingTier;
use App\Models\EnquiryCartItem;
use App\Models\InventoryUnit;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\RepairTicket;
use App\Models\Supplier;
use App\Models\User;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3And4RedBlueSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_red_team_full_admin_perimeter_blocks_guests_and_customers_across_phase3_and_phase4(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create();
        $tier = BulkPricingTier::create(['product_id' => $product->id, 'min_quantity' => 5, 'unit_price' => 1000]);
        $unit = InventoryUnit::create(['product_id' => $product->id, 'imei_number' => '359999000011111']);
        $ticket = new RepairTicket([
            'customer_name' => 'Test',
            'customer_phone' => '9876543210',
            'device_brand' => 'Apple',
            'device_model' => 'iPhone 13',
            'issue_category' => 'Battery Replacement',
            'problem_description' => 'Drain',
        ]);
        $ticket->ticket_number = 'DSE-REP-202612-8888';
        $ticket->status = RepairTicketStatus::Received;
        $ticket->save();

        $review = ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'title' => 'Ok',
            'comment' => 'Ok',
        ]);

        // Unauthenticated guests redirect to login
        $this->get(route('admin.analytics'))->assertRedirect(route('login'));
        $this->get(route('admin.repairs.index'))->assertRedirect(route('login'));
        $this->get(route('admin.inventory-units.index'))->assertRedirect(route('login'));
        $this->get(route('admin.suppliers.index'))->assertRedirect(route('login'));
        $this->get(route('admin.reviews.index'))->assertRedirect(route('login'));

        // Authenticated regular customer blocked with 403 across all Phase 3 & 4 admin endpoints
        $this->actingAs($customer)->get(route('admin.analytics'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.repairs.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.repairs.show', $ticket))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.repairs.update', $ticket), ['status' => RepairTicketStatus::Delivered->value])->assertForbidden();
        $this->actingAs($customer)->get(route('admin.inventory-units.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.inventory-units.store'), ['product_id' => $product->id, 'imei_number' => '359999000022222'])->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.inventory-units.status', $unit), ['status' => 'sold'])->assertForbidden();
        $this->actingAs($customer)->get(route('admin.suppliers.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.suppliers.store'), ['name' => 'Fake', 'phone' => '9876543210'])->assertForbidden();
        $this->actingAs($customer)->post(route('admin.suppliers.purchases.store'), ['supplier_id' => 1, 'product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 10])->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.reviews.toggle', $review))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.reviews.destroy', $review))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.products.bulk-tiers.store', $product), ['min_quantity' => 2, 'unit_price' => 100])->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.products.bulk-tiers.destroy', [$product, $tier]))->assertForbidden();
    }

    public function test_red_team_repair_xss_sqli_and_imei_masking_defenses(): void
    {
        $admin = User::factory()->admin()->create();
        $xssPayload = '<script>alert("repair-xss")</script>';

        $this->post(route('repairs.store'), [
            'customer_name' => 'Repair Victim '.$xssPayload,
            'customer_phone' => '9845001122',
            'device_brand' => 'Samsung',
            'device_model' => 'Galaxy S23',
            'imei_or_serial' => '358888777766665',
            'issue_category' => 'Broken Display / Touch',
            'problem_description' => 'Broken '.$xssPayload,
        ])->assertRedirect();

        $ticket = RepairTicket::firstOrFail();

        // Admin adds XSS-containing diagnosis note & opens detail page -> admin view escapes customer XSS
        $diagXss = '<script>alert("diag-xss")</script>';
        $this->actingAs($admin)->patch(route('admin.repairs.update', $ticket), [
            'status' => RepairTicketStatus::Diagnosing->value,
            'diagnosis_notes' => 'Checked board '.$diagXss,
        ])->assertRedirect();

        $adminView = $this->actingAs($admin)->get(route('admin.repairs.show', $ticket));
        $adminView->assertOk();
        $adminView->assertDontSee($xssPayload, false);
        $adminView->assertSee('&lt;script&gt;alert(&quot;repair-xss&quot;)&lt;/script&gt;', false);

        // Tracker escapes diagnosis XSS cleanly, hides customer name, and hides full IMEI
        $trackResp = $this->post(route('track-repair.lookup'), [
            'ticket_number' => $ticket->ticket_number,
            'customer_phone' => '9845001122',
        ]);
        $trackResp->assertOk();
        $trackResp->assertDontSee($xssPayload, false);
        $trackResp->assertDontSee($diagXss, false);
        $trackResp->assertSee('&lt;script&gt;alert(&quot;diag-xss&quot;)&lt;/script&gt;', false);
        $trackResp->assertDontSee('358888777766665');
        $trackResp->assertSee('6665');

        // Admin searches with SQLi payloads without error
        $this->actingAs($admin)->get(route('admin.repairs.index', [
            'search' => "' OR '1'='1'; DROP TABLE repair_tickets; --",
        ]))->assertOk();

        $this->actingAs($admin)->get(route('admin.inventory-units.index', [
            'search' => "' UNION SELECT password FROM users --",
        ]))->assertOk();
    }

    public function test_red_team_review_bypass_attempts_cancelled_order_guard_and_wishlist_inactive_product(): void
    {
        Storage::fake('local');
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 8000.00,
            'stock_quantity' => 3,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);
        $inactiveProduct = Product::factory()->create(['is_active' => false]);

        // Wishlist toggle on inactive product returns 404
        $this->actingAs($user)
            ->post(route('account.wishlist.toggle', $inactiveProduct))
            ->assertNotFound();

        // User creates and pays an order, then it gets refunded/cancelled -> cannot post verified review
        EnquiryCartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($user)->post(route('checkout.place-order'), [
            'customer_name' => $user->name,
            'customer_phone' => '9876543210',
            'address_line_1' => '1 MG Rd',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
        ]);
        $order = Order::firstOrFail();

        $rzp = app(RazorpayService::class);
        $rzp->markOrderPaid($order, 'order_RevCancel1', 'pay_RevCancel1', 'sig', 'upi');
        $rzp->markPaymentRefunded($order, 'pay_RevCancel1');

        $order->refresh();
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $order->order_status);

        $this->actingAs($user)
            ->post(route('products.reviews.store', $product), [
                'rating' => 5,
                'title' => 'Refunded Order Spoof',
                'comment' => 'Should be blocked.',
                'is_verified_purchase' => 1,
                'order_id' => $order->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('review_error');

        $this->assertDatabaseCount('product_reviews', 0);

        // Invalid rating bounds rejected
        $this->actingAs($user)
            ->post(route('products.reviews.store', $product), [
                'rating' => 9,
                'title' => 'Out of bounds',
                'comment' => 'Invalid stars',
            ])
            ->assertSessionHasErrors('rating');
    }

    public function test_red_team_cart_quantity_bounds_bulk_tier_cap_and_whatsapp_failure_isolation(): void
    {
        Storage::fake('local');
        Mail::fake();
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['error' => 'upstream_failure'], 500),
        ]);
        config()->set('services.whatsapp.token', 'SECRET_WA_TOKEN_NEVER_LEAK');
        config()->set('services.whatsapp.phone_number_id', '999888777');

        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['email' => 'safe@example.com']);
        $product = Product::factory()->create([
            'price' => 3000.00,
            'stock_quantity' => 5,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        // Bulk tier accidentally set higher than base price cannot overcharge buyer
        BulkPricingTier::create([
            'product_id' => $product->id,
            'min_quantity' => 3,
            'unit_price' => 4500.00,
        ]);
        $this->assertSame(3000.00, $product->effectiveUnitPriceForQuantity(3));

        // Negative / excessive quantities rejected
        $this->actingAs($user)->post(route('enquiry-cart.store'), [
            'product_id' => $product->id,
            'quantity' => -5,
        ])->assertSessionHasErrors('quantity');

        $this->actingAs($user)->post(route('enquiry-cart.store'), [
            'product_id' => $product->id,
            'quantity' => 500,
        ])->assertSessionHasErrors('quantity');

        // Negative supplier purchase quantity/cost rejected
        $supplier = Supplier::create(['name' => 'Trusted Vendor', 'phone' => '9876543210']);
        $this->actingAs($admin)->post(route('admin.suppliers.purchases.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $product->id,
            'quantity' => -2,
            'unit_cost' => -100,
        ])->assertSessionHasErrors(['quantity', 'unit_cost']);

        // Upstream WhatsApp failure NEVER crashes order payment capture and NEVER logs bearer secret
        EnquiryCartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($user)->post(route('checkout.place-order'), [
            'customer_name' => $user->name,
            'customer_phone' => '9876543210',
            'customer_email' => 'safe@example.com',
            'address_line_1' => '9 MG Rd',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
        ]);
        $order = Order::firstOrFail();

        $paid = app(RazorpayService::class)->markOrderPaid($order, 'order_WaFail1', 'pay_WaFail1', 'sig', 'upi');
        $this->assertSame(PaymentStatus::Paid, $paid->payment_status);

        $waLog = NotificationLog::where('channel', 'whatsapp')->latest('id')->firstOrFail();
        $this->assertSame('failed', $waLog->status);
        $this->assertStringNotContainsString('SECRET_WA_TOKEN_NEVER_LEAK', (string) $waLog->error_message);
    }

    public function test_blue_team_security_headers_and_robots_enforced_on_phase3_and_phase4_routes(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        foreach ([
            route('repairs.create'),
            route('track-repair.create'),
        ] as $publicRoute) {
            $resp = $this->get($publicRoute);
            $resp->assertOk();
            $resp->assertHeader('X-Frame-Options', 'SAMEORIGIN');
            $resp->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", (string) $resp->headers->get('Content-Security-Policy'));
        }

        $this->actingAs($user)->get(route('account.wishlist.index'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->actingAs($admin)->get(route('admin.analytics'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $robots = (string) file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /track-repair', $robots);
        $this->assertStringContainsString('Disallow: /repair-service/confirmation', $robots);
    }
}
