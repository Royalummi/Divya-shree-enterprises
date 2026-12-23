<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\EnquiryCartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Milestone10RazorpayAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config()->set('services.razorpay.key', 'rzp_test_key_dse');
        config()->set('services.razorpay.secret', 'rzp_test_secret_dse');
        config()->set('services.razorpay.webhook_secret', 'rzp_webhook_secret_dse');
    }

    public function test_razorpay_order_creation_and_valid_signature_verification_completes_order(): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpTest001',
                'amount' => 250000,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 2500.00,
            'gst_rate' => 18.00,
            'stock_quantity' => 3,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        EnquiryCartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)->post(route('checkout.place-order'), [
            'customer_name' => 'Vikram Bhat',
            'customer_phone' => '9845012345',
            'customer_email' => 'vikram@example.com',
            'address_line_1' => '18 Jayanagar 4th Block',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560011',
        ]);

        $order = Order::firstOrFail();

        $this->actingAs($user)
            ->get(route('checkout.payment', $order->order_number))
            ->assertOk()
            ->assertSee('order_RzpTest001')
            ->assertSee('https://checkout.razorpay.com/v1/checkout.js');

        $rzpPaymentId = 'pay_RzpCapture001';
        $signature = hash_hmac('sha256', 'order_RzpTest001|'.$rzpPaymentId, 'rzp_test_secret_dse');

        $this->actingAs($user)
            ->post(route('checkout.razorpay.verify', $order->order_number), [
                'razorpay_order_id' => 'order_RzpTest001',
                'razorpay_payment_id' => $rzpPaymentId,
                'razorpay_signature' => $signature,
            ])
            ->assertRedirect(route('checkout.confirmation', $order->order_number));

        $order->refresh();
        $product->refresh();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->order_status);
        $this->assertSame(1, $product->stock_quantity);
        $this->assertDatabaseCount('enquiry_cart_items', 0);
        $this->assertNotNull($order->invoice);
        Storage::disk('local')->assertExists($order->invoice->pdf_path);
    }

    public function test_invalid_razorpay_signature_fails_verification_and_preserves_stock(): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpInvalidSig',
                'amount' => 250000,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 2500.00,
            'stock_quantity' => 5,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        EnquiryCartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)->post(route('checkout.place-order'), [
            'customer_name' => 'Sneha Patel',
            'customer_phone' => '9845098765',
            'address_line_1' => '7 Malleswaram',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560003',
        ]);

        $order = Order::firstOrFail();
        $this->actingAs($user)->get(route('checkout.payment', $order->order_number))->assertOk();

        $this->actingAs($user)
            ->post(route('checkout.razorpay.verify', $order->order_number), [
                'razorpay_order_id' => 'order_RzpInvalidSig',
                'razorpay_payment_id' => 'pay_Fake999',
                'razorpay_signature' => 'deadbeef_invalid_signature',
            ])
            ->assertRedirect();

        $order->refresh();
        $product->refresh();

        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
        $this->assertSame(OrderStatus::PendingPayment, $order->order_status);
        $this->assertSame(5, $product->stock_quantity);
        $this->assertNull($order->invoice);
    }

    public function test_webhook_rejects_bad_signature_and_is_idempotent_on_duplicate_capture(): void
    {
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpWebhook01',
                'amount' => 300000,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 3000.00,
            'stock_quantity' => 4,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        EnquiryCartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)->post(route('checkout.place-order'), [
            'customer_name' => 'Karthik Rao',
            'customer_phone' => '9880112233',
            'address_line_1' => '12 HSR Layout',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560102',
        ]);

        $order = Order::firstOrFail();
        $this->actingAs($user)->get(route('checkout.payment', $order->order_number))->assertOk();

        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_WebhookCaptured01',
                        'order_id' => 'order_RzpWebhook01',
                        'method' => 'upi',
                        'status' => 'captured',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        // 1. Invalid signature must be rejected with 401
        $this->postJson(route('webhooks.razorpay'), [], [])
            ->assertUnauthorized();

        $this->call(
            'POST',
            route('webhooks.razorpay'),
            [],
            [],
            [],
            ['HTTP_X-Razorpay-Signature' => 'invalid_hmac', 'HTTP_X-Razorpay-Event-Id' => 'evt_001', 'CONTENT_TYPE' => 'application/json'],
            $payload
        )->assertUnauthorized();

        // 2. Valid webhook capture processes order once
        $validSig = hash_hmac('sha256', $payload, 'rzp_webhook_secret_dse');

        $this->call(
            'POST',
            route('webhooks.razorpay'),
            [],
            [],
            [],
            ['HTTP_X-Razorpay-Signature' => $validSig, 'HTTP_X-Razorpay-Event-Id' => 'evt_001', 'CONTENT_TYPE' => 'application/json'],
            $payload
        )->assertOk()->assertJson(['status' => 'processed']);

        $order->refresh();
        $product->refresh();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->order_status);
        $this->assertSame(2, $product->stock_quantity);

        // 3. Duplicate webhook with same event ID must NOT double-decrement stock
        $this->call(
            'POST',
            route('webhooks.razorpay'),
            [],
            [],
            [],
            ['HTTP_X-Razorpay-Signature' => $validSig, 'HTTP_X-Razorpay-Event-Id' => 'evt_001', 'CONTENT_TYPE' => 'application/json'],
            $payload
        )->assertOk()->assertJson(['status' => 'already_processed']);

        $product->refresh();
        $this->assertSame(2, $product->stock_quantity);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gateway_payment_id' => 'pay_WebhookCaptured01',
            'status' => 'captured',
        ]);
    }

    public function test_refund_processed_webhook_marks_order_refunded_cancelled_and_restores_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 3000.00,
            'stock_quantity' => 3,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        EnquiryCartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)->post(route('checkout.place-order'), [
            'customer_name' => 'Devika Rao',
            'customer_phone' => '9880112244',
            'address_line_1' => '8 Indiranagar',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560038',
        ]);

        $order = Order::firstOrFail();

        app(\App\Services\RazorpayService::class)->markOrderPaid(
            order: $order,
            gatewayOrderId: 'order_RzpToRefund',
            gatewayPaymentId: 'pay_ToRefund01',
            signature: 'sig',
            method: 'upi',
        );

        $product->refresh();
        $this->assertSame(1, $product->stock_quantity);

        $refundPayload = json_encode([
            'event' => 'refund.processed',
            'payload' => [
                'refund' => [
                    'entity' => [
                        'id' => 'rfnd_001',
                        'payment_id' => 'pay_ToRefund01',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $sig = hash_hmac('sha256', $refundPayload, 'rzp_webhook_secret_dse');

        $this->call(
            'POST',
            route('webhooks.razorpay'),
            [],
            [],
            [],
            ['HTTP_X-Razorpay-Signature' => $sig, 'HTTP_X-Razorpay-Event-Id' => 'evt_rfnd_001', 'CONTENT_TYPE' => 'application/json'],
            $refundPayload
        )->assertOk()->assertJson(['status' => 'processed']);

        $order->refresh();
        $product->refresh();

        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $order->order_status);
        $this->assertSame(3, $product->stock_quantity);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gateway_payment_id' => 'pay_ToRefund01',
            'status' => 'refunded',
        ]);
    }
}
