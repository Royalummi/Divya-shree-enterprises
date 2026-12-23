<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\EnquiryCartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Milestone9CheckoutAndOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_redirects_when_cart_is_empty_and_renders_when_populated(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'));

        $product = Product::factory()->create([
            'price' => 1500.00,
            'stock_quantity' => 5,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        EnquiryCartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_place_order_computes_server_side_totals_and_ignores_client_tampering(): void
    {
        config()->set('services.razorpay.key', 'rzp_test_key123');
        config()->set('services.razorpay.secret', 'rzp_test_secret123');

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 1180.00,
            'gst_rate' => 18.00,
            'stock_quantity' => 4,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        EnquiryCartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        // Attempt to tamper subtotal, grand_total, and shipping_total
        $response = $this->actingAs($user)->post(route('checkout.place-order'), [
            'customer_name' => 'Rohan Shetty',
            'customer_phone' => '9876543210',
            'customer_email' => 'rohan@example.com',
            'address_line_1' => '45 Residency Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560025',
            'billing_gstin' => '29ABCDE1234F1Z5',
            'subtotal' => 1.00,
            'shipping_total' => 0.00,
            'grand_total' => 1.00,
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('checkout.payment', $order->order_number));

        $this->assertSame(1180.00, (float) $order->subtotal);
        $this->assertSame(99.00, (float) $order->shipping_total);
        $this->assertSame(1279.00, (float) $order->grand_total);
        $this->assertSame(180.00, (float) $order->gst_total);
        $this->assertSame(OrderStatus::PendingPayment, $order->order_status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'new_status' => OrderStatus::PendingPayment->value,
        ]);
    }

    public function test_checkout_rejects_excess_quantity_or_disabled_direct_checkout(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 2500.00,
            'stock_quantity' => 1,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        EnquiryCartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('checkout.place-order'), [
                'customer_name' => 'Meera Nair',
                'customer_phone' => '9876501234',
                'address_line_1' => '11 Indiranagar',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560038',
            ])
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);

        $product->update(['stock_quantity' => 5, 'allow_direct_checkout' => false]);

        $this->actingAs($user)
            ->post(route('checkout.place-order'), [
                'customer_name' => 'Meera Nair',
                'customer_phone' => '9876501234',
                'address_line_1' => '11 Indiranagar',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560038',
            ])
            ->assertSessionHasErrors('cart');
    }

    public function test_customer_cannot_use_another_users_saved_address_during_checkout(): void
    {
        $victim = User::factory()->create();
        $attacker = User::factory()->create();

        $victimAddress = Address::create([
            'user_id' => $victim->id,
            'label' => 'Home',
            'full_name' => 'Victim User',
            'phone' => '9876543210',
            'address_line_1' => '99 Secret Lane',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
        ]);

        $product = Product::factory()->create(['stock_quantity' => 3, 'allow_direct_checkout' => true]);
        EnquiryCartItem::create([
            'user_id' => $attacker->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($attacker)
            ->post(route('checkout.place-order'), [
                'address_id' => $victimAddress->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_account_orders_and_public_track_order_enforce_idor_and_rate_limit(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $product = Product::factory()->create(['price' => 3000.00, 'stock_quantity' => 3, 'allow_direct_checkout' => true]);
        EnquiryCartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($owner)->post(route('checkout.place-order'), [
            'customer_name' => 'Owner User',
            'customer_phone' => '9123456789',
            'address_line_1' => '100 Koramangala',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560034',
        ]);

        $order = Order::firstOrFail();

        // IDOR check on /account/orders/{order}
        $this->actingAs($owner)->get(route('account.orders.show', $order))->assertOk()->assertSee($order->order_number);
        $this->actingAs($other)->get(route('account.orders.show', $order))->assertForbidden();

        // Guest tracker requires BOTH exact order_number and customer_phone
        $this->post(route('track-order.lookup'), [
            'order_number' => $order->order_number,
            'customer_phone' => '9999999999',
        ])->assertOk()->assertSee('No matching order was found');

        $this->post(route('track-order.lookup'), [
            'order_number' => $order->order_number,
            'customer_phone' => '9123456789',
        ])->assertOk()->assertSee($order->order_number);

        // Rate limiting (throttle:5,1) triggers 429 on excess attempts
        for ($i = 0; $i < 4; $i++) {
            $this->post(route('track-order.lookup'), [
                'order_number' => $order->order_number,
                'customer_phone' => '9123456789',
            ]);
        }

        $this->post(route('track-order.lookup'), [
            'order_number' => $order->order_number,
            'customer_phone' => '9123456789',
        ])->assertStatus(429);
    }
}
