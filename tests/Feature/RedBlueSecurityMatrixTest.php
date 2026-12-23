<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Enums\UserRole;
use App\Models\Enquiry;
use App\Models\EnquiryCartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RedBlueSecurityMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_blue_team_security_headers_and_strict_script_csp_are_enforced(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString('https://checkout.razorpay.com', $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $csp);
    }

    public function test_red_team_privilege_escalation_on_register_and_profile_update_is_blocked(): void
    {
        // Attempt mass-assignment role=admin during public registration
        $this->post('/register', [
            'name' => 'Attacker User',
            'email' => 'attacker@example.com',
            'phone' => '9876543210',
            'password' => 'StrongPass#2026',
            'password_confirmation' => 'StrongPass#2026',
            'role' => UserRole::Admin->value,
            'is_active' => 0,
        ])->assertRedirect();

        $attacker = User::where('email', 'attacker@example.com')->firstOrFail();
        $this->assertSame(UserRole::Customer, $attacker->role);
        $this->assertTrue((bool) $attacker->is_active);

        // Attempt mass-assignment role=admin on profile update
        $this->actingAs($attacker)->patch(route('profile.update'), [
            'name' => 'Attacker Updated',
            'email' => 'attacker@example.com',
            'role' => UserRole::Admin->value,
        ])->assertRedirect();

        $attacker->refresh();
        $this->assertSame(UserRole::Customer, $attacker->role);

        // Admin perimeter must reject customer across all admin surfaces
        $this->actingAs($attacker)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($attacker)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($attacker)->get(route('admin.enquiries.index'))->assertForbidden();
        $this->actingAs($attacker)->get(route('admin.products.index'))->assertForbidden();
    }

    public function test_red_team_cross_order_payment_hijack_replay_and_stock_race_are_blocked(): void
    {
        Storage::fake('local');
        config()->set('services.razorpay.key', 'rzp_test_key_sec');
        config()->set('services.razorpay.secret', 'rzp_test_secret_sec');

        $buyer1 = User::factory()->create();
        $buyer2 = User::factory()->create();

        $scarcePhone = Product::factory()->create([
            'price' => 15000.00,
            'stock_quantity' => 1,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);
        $cheapPart = Product::factory()->create([
            'price' => 500.00,
            'stock_quantity' => 5,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        // Buyer 1 creates an order for the scarce 1-of-1 phone
        EnquiryCartItem::create(['user_id' => $buyer1->id, 'product_id' => $scarcePhone->id, 'quantity' => 1]);
        $this->actingAs($buyer1)->post(route('checkout.place-order'), [
            'customer_name' => 'Buyer One',
            'customer_phone' => '9876500001',
            'address_line_1' => '1 MG Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
        ]);
        $orderPhone = Order::latest('id')->firstOrFail();

        // Buyer 2 ALSO initiates checkout for the same scarce phone before Buyer 1 pays
        EnquiryCartItem::create(['user_id' => $buyer2->id, 'product_id' => $scarcePhone->id, 'quantity' => 1]);
        $this->actingAs($buyer2)->post(route('checkout.place-order'), [
            'customer_name' => 'Buyer Two',
            'customer_phone' => '9876500002',
            'address_line_1' => '2 Church St',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
        ]);
        $orderPhone2 = Order::latest('id')->firstOrFail();

        // Buyer 2 also creates a cheap order with a genuine gateway_order_id
        EnquiryCartItem::where('user_id', $buyer2->id)->delete();
        EnquiryCartItem::create(['user_id' => $buyer2->id, 'product_id' => $cheapPart->id, 'quantity' => 1]);
        $this->actingAs($buyer2)->post(route('checkout.place-order'), [
            'customer_name' => 'Buyer Two',
            'customer_phone' => '9876500002',
            'address_line_1' => '2 Church St',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
        ]);
        $orderCheap = Order::latest('id')->firstOrFail();

        Payment::create([
            'order_id' => $orderCheap->id,
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_Cheap999',
            'amount' => $orderCheap->grand_total,
            'currency' => 'INR',
            'status' => 'created',
        ]);
        Payment::create([
            'order_id' => $orderPhone2->id,
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_PhoneTwo999',
            'amount' => $orderPhone2->grand_total,
            'currency' => 'INR',
            'status' => 'created',
        ]);

        // Cross-order hijack attempt: Buyer 2 tries applying cheap order's gateway_order_id to expensive order
        $sigCheap = hash_hmac('sha256', 'order_Cheap999|pay_Cheap999', 'rzp_test_secret_sec');
        $this->actingAs($buyer2)->post(route('checkout.razorpay.verify', $orderPhone2->order_number), [
            'razorpay_order_id' => 'order_Cheap999',
            'razorpay_payment_id' => 'pay_Cheap999',
            'razorpay_signature' => $sigCheap,
        ])->assertRedirect();

        $orderPhone2->refresh();
        $this->assertSame(PaymentStatus::Pending, $orderPhone2->payment_status);

        // Stock race: Buyer 1 pays first -> stock becomes 0
        $rzp = app(RazorpayService::class);
        $rzp->markOrderPaid($orderPhone, 'order_PhoneOne111', 'pay_PhoneOne111', 'sig1', 'upi');
        $scarcePhone->refresh();
        $this->assertSame(0, $scarcePhone->stock_quantity);

        // Buyer 2 now attempts to capture payment on the sold-out 1-of-1 phone -> fails safely, no negative stock
        $sigPhone2 = hash_hmac('sha256', 'order_PhoneTwo999|pay_PhoneTwo999', 'rzp_test_secret_sec');
        $this->actingAs($buyer2)->post(route('checkout.razorpay.verify', $orderPhone2->order_number), [
            'razorpay_order_id' => 'order_PhoneTwo999',
            'razorpay_payment_id' => 'pay_PhoneTwo999',
            'razorpay_signature' => $sigPhone2,
        ])->assertRedirect();

        $orderPhone2->refresh();
        $scarcePhone->refresh();
        $this->assertSame(PaymentStatus::Pending, $orderPhone2->payment_status);
        $this->assertSame(0, $scarcePhone->stock_quantity);

        // Refunded/cancelled order cannot be reactivated by replayed payment capture
        $rzp->markPaymentRefunded($orderPhone, 'pay_PhoneOne111');
        $orderPhone->refresh();
        $this->assertSame(OrderStatus::Cancelled, $orderPhone->order_status);

        $rzp->markOrderPaid($orderPhone, 'order_PhoneOne111', 'pay_ReplayAttempt', 'sig', 'upi');
        $orderPhone->refresh();
        $this->assertSame(PaymentStatus::Refunded, $orderPhone->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $orderPhone->order_status);
    }

    public function test_red_team_sqli_and_xss_payloads_are_neutralized_across_storefront_and_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $xssPayload = '<script>alert("xss")</script>';

        $product = Product::factory()->create([
            'name' => 'iPhone 13 '.$xssPayload,
            'is_active' => true,
            'stock_quantity' => 2,
            'allow_direct_checkout' => true,
        ]);

        // SQLi payloads in search & sort allowlist bypass attempts must be safely validated/parameterized
        $this->get(route('products.index', [
            'search' => "' OR '1'='1'; DROP TABLE products; --",
            'sort' => 'price_asc',
        ]))->assertOk();

        $this->get(route('products.index', [
            'sort' => 'price DESC; DROP TABLE orders; --',
        ]))->assertSessionHasErrors('sort');

        // Stored XSS payload in product name must be escaped in HTML output
        $catalogResponse = $this->get(route('products.index'));
        $catalogResponse->assertOk();
        $catalogResponse->assertDontSee($xssPayload, false);
        $catalogResponse->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);

        // SQLi payload in admin orders search must not fail
        $this->actingAs($admin)->get(route('admin.orders.index', [
            'search' => "DSE-ORD' UNION SELECT password FROM users --",
        ]))->assertOk();
    }

    public function test_red_team_honeypot_tampered_webhook_polyglot_upload_and_image_idor(): void
    {
        Storage::fake('public');
        config()->set('services.razorpay.webhook_secret', 'rzp_wh_sec_matrix');

        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $productA = Product::factory()->create(['stock_quantity' => 4, 'allow_direct_checkout' => true]);
        $productB = Product::factory()->create();
        $imgB = $productB->images()->create([
            'image_path' => 'products/seed/sample.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        EnquiryCartItem::create(['user_id' => $user->id, 'product_id' => $productA->id, 'quantity' => 1]);

        // Filled honeypot field triggers validation rejection
        $this->actingAs($user)->post(route('checkout.place-order'), [
            'customer_name' => 'Bot Tester',
            'customer_phone' => '9876543210',
            'address_line_1' => 'Bot St',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
            'website' => 'https://spam.example.com',
        ])->assertSessionHasErrors('website');

        // Tampered webhook payload after signing -> 401
        $originalBody = json_encode(['event' => 'payment.captured', 'amount' => 100], JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $originalBody, 'rzp_wh_sec_matrix');
        $tamperedBody = json_encode(['event' => 'payment.captured', 'amount' => 999999], JSON_THROW_ON_ERROR);

        $this->call(
            'POST',
            route('webhooks.razorpay'),
            [],
            [],
            [],
            ['HTTP_X-Razorpay-Signature' => $sig, 'CONTENT_TYPE' => 'application/json'],
            $tamperedBody
        )->assertUnauthorized();

        // PHP polyglot disguised as .jpg upload rejected by getimagesize() check
        $phpPolyglot = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo "owned"; ?>');
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'sku' => 'DSE-SEC-POLY-1',
            'name' => 'Evil Polyglot Upload',
            'product_type' => ProductType::UsedPhone->value,
            'brand_id' => $productA->brand_id,
            'category_id' => $productA->category_id,
            'price' => 10000,
            'stock_quantity' => 1,
            'warranty_days' => 30,
            'model_name' => 'iPhone 13',
            'condition_grade' => 'mint',
            'images' => [$phpPolyglot],
        ])->assertSessionHasErrors('images.0');

        // Cross-product image deletion attempt blocked (404)
        $this->actingAs($admin)
            ->delete(route('admin.products.images.destroy', [$productA, $imgB]))
            ->assertNotFound();
    }

    public function test_red_team_guest_session_isolation_invoice_cache_headers_and_internal_note_privacy(): void
    {
        Storage::fake('local');
        config()->set('services.razorpay.key', 'rzp_key_guest');
        config()->set('services.razorpay.secret', 'rzp_sec_guest');

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_GuestIso01', 'status' => 'created'], 200),
        ]);

        // Guest A adds to cart and initiates checkout
        $product = Product::factory()->create(['price' => 3000.00, 'stock_quantity' => 2, 'allow_direct_checkout' => true]);
        $this->post(route('enquiry-cart.store'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

        $this->post(route('checkout.place-order'), [
            'customer_name' => 'Guest Alpha',
            'customer_phone' => '9876543211',
            'address_line_1' => '10 Residency Rd',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560025',
        ])->assertRedirect();

        $guestOrder = Order::firstOrFail();
        app(RazorpayService::class)->markOrderPaid($guestOrder, 'order_GuestIso01', 'pay_GuestIso01', 'sig', 'upi');

        // Guest B (fresh session) cannot access Guest A's payment, confirmation, or invoice PDF
        $this->flushSession();
        $this->get(route('checkout.payment', $guestOrder->order_number))->assertForbidden();
        $this->get(route('checkout.confirmation', $guestOrder->order_number))->assertForbidden();
        $this->get(route('orders.invoice', $guestOrder))->assertForbidden();

        // Owner/Admin invoice download must include strict no-store Cache-Control header
        $admin = User::factory()->admin()->create();
        $pdfResp = $this->actingAs($admin)->get(route('orders.invoice', $guestOrder));
        $pdfResp->assertOk();
        $cacheControl = strtolower((string) $pdfResp->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);

        // Customer enquiry view must NEVER expose internal_admin_note or ip_address
        $customer = User::factory()->create();
        $enquiry = new Enquiry([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '9876543210',
            'preferred_contact' => 'whatsapp',
            'customer_message' => 'Visible customer note',
            'source' => 'single_product',
        ]);
        $enquiry->reference_number = 'DSE-202612-9999';
        $enquiry->status = 'quoted';
        $enquiry->quoted_total = 2500.00;
        $enquiry->internal_admin_note = 'SECRET_INTERNAL_MARGIN_NOTE_XYZ';
        $enquiry->ip_address = '203.0.113.77';
        $enquiry->save();

        $enqView = $this->actingAs($customer)->get(route('account.enquiries.show', $enquiry));
        $enqView->assertOk();
        $enqView->assertSee('Visible customer note');
        $enqView->assertDontSee('SECRET_INTERNAL_MARGIN_NOTE_XYZ');
        $enqView->assertDontSee('203.0.113.77');
    }
}
