<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RepairTicketStatus;
use App\Mail\OrderConfirmedMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\RepairStatusUpdatedMail;
use App\Models\BulkPricingTier;
use App\Models\EnquiryCartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\RepairTicket;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4GrowthNotificationsAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_reviews_block_unverified_buyers_escape_xss_and_enrich_json_ld(): void
    {
        Storage::fake('local');
        Mail::fake();

        $verifiedBuyer = User::factory()->create();
        $randomUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $product = Product::factory()->create([
            'price' => 15000.00,
            'stock_quantity' => 5,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        // Unverified user cannot post review
        $this->actingAs($randomUser)
            ->post(route('products.reviews.store', $product), [
                'rating' => 5,
                'title' => 'Fake Bot Review',
                'comment' => 'Never bought this.',
            ])
            ->assertRedirect()
            ->assertSessionHas('review_error');

        $this->assertDatabaseCount('product_reviews', 0);

        // Verified buyer places and pays for an order containing $product
        EnquiryCartItem::create(['user_id' => $verifiedBuyer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($verifiedBuyer)->post(route('checkout.place-order'), [
            'customer_name' => $verifiedBuyer->name,
            'customer_phone' => '9876543210',
            'customer_email' => 'buyer@example.com',
            'address_line_1' => '12 MG Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        app(RazorpayService::class)->markOrderPaid($order, 'order_Rev1', 'pay_Rev1', 'sig', 'upi');

        // Verified buyer posts review with XSS attempt -> stored & escaped on PDP + AggregateRating schema
        $xssAttempt = '<script>alert("rev")</script>';
        $this->actingAs($verifiedBuyer)
            ->post(route('products.reviews.store', $product), [
                'rating' => 5,
                'title' => 'Mint condition '.$xssAttempt,
                'comment' => 'Battery health matches listing cleanly.',
            ])
            ->assertRedirect()
            ->assertSessionHas('review_status');

        $review = ProductReview::firstOrFail();
        $this->assertTrue($review->is_verified_purchase);
        $this->assertSame($order->id, $review->order_id);

        $pdp = $this->get(route('products.show', $product));
        $pdp->assertOk();
        $pdp->assertDontSee($xssAttempt, false);
        $pdp->assertSee('&lt;script&gt;alert(&quot;rev&quot;)&lt;/script&gt;', false);
        $pdp->assertSee('"aggregateRating"', false);

        // Non-admin blocked from review moderation; Admin hides review cleanly
        $this->actingAs($randomUser)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.reviews.toggle', $review))->assertRedirect();
        $this->assertFalse($review->fresh()->is_approved);
    }

    public function test_customer_wishlist_toggle_and_idor_protection(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($owner)
            ->post(route('account.wishlist.toggle', $product))
            ->assertRedirect()
            ->assertSessionHas('wishlist_status');

        $wish = Wishlist::firstOrFail();

        $this->actingAs($owner)
            ->get(route('account.wishlist.index'))
            ->assertOk()
            ->assertSee($product->name);

        // Cross-customer IDOR delete rejected (403)
        $this->actingAs($attacker)
            ->delete(route('account.wishlist.destroy', $wish))
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('account.wishlist.destroy', $wish))
            ->assertRedirect();

        $this->assertDatabaseCount('wishlists', 0);
    }

    public function test_bulk_b2b_pricing_tiers_apply_server_side_during_checkout(): void
    {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->create();

        $oled = Product::factory()->create([
            'price' => 7000.00,
            'gst_rate' => 18.00,
            'stock_quantity' => 10,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);
        $otherProduct = Product::factory()->create();

        // Admin saves 5+ bulk pricing tier
        $this->actingAs($admin)->post(route('admin.products.bulk-tiers.store', $oled), [
            'min_quantity' => 5,
            'unit_price' => 5800.00,
        ])->assertRedirect();

        $tier = BulkPricingTier::firstOrFail();

        // Cross-product tier deletion blocked (404)
        $this->actingAs($admin)
            ->delete(route('admin.products.bulk-tiers.destroy', [$otherProduct, $tier]))
            ->assertNotFound();

        // Buyer adds 5 units -> PDP displays tier & checkout calculates 5 * 5800 = 29000 strictly server-side
        $this->get(route('products.show', $oled))
            ->assertOk()
            ->assertSee('5+ Units')
            ->assertSee('5,800.00');

        EnquiryCartItem::create(['user_id' => $buyer->id, 'product_id' => $oled->id, 'quantity' => 5]);
        $this->actingAs($buyer)->post(route('checkout.place-order'), [
            'customer_name' => 'Bulk Partner',
            'customer_phone' => '9876543210',
            'address_line_1' => '45 SP Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560002',
            'grand_total' => 100.00, // client tamper ignored
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(29000.00, (float) $order->subtotal);
        $this->assertSame(29000.00, (float) $order->grand_total);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'unit_price_snapshot' => 5800.00,
            'quantity' => 5,
            'line_total' => 29000.00,
        ]);
    }

    public function test_notifications_dispatch_on_order_and_repair_updates_and_analytics_dashboard_renders(): void
    {
        Storage::fake('local');
        Mail::fake();
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test123']]], 200),
        ]);
        config()->set('services.whatsapp.token', 'wa_test_token');
        config()->set('services.whatsapp.phone_number_id', '1234567890');

        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->create(['email' => 'vipbuyer@example.com']);
        $product = Product::factory()->create(['price' => 5000.00, 'stock_quantity' => 4, 'allow_direct_checkout' => true]);

        EnquiryCartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.place-order'), [
            'customer_name' => $buyer->name,
            'customer_phone' => '9876543210',
            'customer_email' => 'vipbuyer@example.com',
            'address_line_1' => '88 Jayanagar',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560011',
        ]);

        $order = Order::firstOrFail();
        app(RazorpayService::class)->markOrderPaid($order, 'order_Notif1', 'pay_Notif1', 'sig', 'upi');

        Mail::assertSent(OrderConfirmedMail::class, fn ($m) => $m->hasTo('vipbuyer@example.com'));

        // Admin ships order -> triggers OrderStatusUpdatedMail + WhatsApp API log
        $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
            'order_status' => OrderStatus::Shipped->value,
            'courier_name' => 'Delhivery',
            'tracking_number' => 'DL12345678',
        ])->assertRedirect();

        Mail::assertSent(OrderStatusUpdatedMail::class);

        // Admin updates repair ticket -> triggers RepairStatusUpdatedMail
        $ticket = new RepairTicket([
            'customer_name' => 'Repair Customer',
            'customer_phone' => '9876511122',
            'customer_email' => 'rep@example.com',
            'device_brand' => 'Samsung',
            'device_model' => 'Galaxy S23',
            'issue_category' => 'Battery Replacement',
            'problem_description' => 'Swollen battery.',
        ]);
        $ticket->ticket_number = 'DSE-REP-202612-0077';
        $ticket->status = RepairTicketStatus::Received;
        $ticket->save();

        $this->actingAs($admin)->patch(route('admin.repairs.update', $ticket), [
            'status' => RepairTicketStatus::ReadyForPickup->value,
            'final_cost' => 2200.00,
        ])->assertRedirect();

        Mail::assertSent(RepairStatusUpdatedMail::class, fn ($m) => $m->hasTo('rep@example.com'));
        $this->assertDatabaseHas('notification_logs', ['channel' => 'whatsapp', 'status' => 'sent']);

        // RBAC check on Analytics; Admin sees aggregated revenue & notifications
        $this->actingAs($buyer)->get(route('admin.analytics'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee('All-Time Paid Revenue')
            ->assertSee($product->name)
            ->assertSee('order_confirmed');
    }
}
