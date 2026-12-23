<?php

namespace Tests\Feature;

use App\Enums\GstType;
use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\EnquiryCartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Milestone11And12InvoicesAndAdminOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_gst_invoice_pdf_is_private_handles_interstate_igst_and_enforces_order_policy(): void
    {
        Storage::fake('local');
        config()->set('services.razorpay.key', 'rzp_test_key_inv');
        config()->set('services.razorpay.secret', 'rzp_test_secret_inv');

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpInv01',
                'amount' => 236000,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $product = Product::factory()->create([
            'price' => 2360.00,
            'gst_rate' => 18.00,
            'hsn_code' => '85171300',
            'stock_quantity' => 3,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        EnquiryCartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        // Inter-state shipping (Maharashtra != Karnataka) -> IGST
        $this->actingAs($owner)->post(route('checkout.place-order'), [
            'customer_name' => 'Aditi Kulkarni',
            'customer_phone' => '9820112233',
            'address_line_1' => '22 FC Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411004',
        ]);

        $order = Order::firstOrFail();

        app(RazorpayService::class)->markOrderPaid(
            order: $order,
            gatewayOrderId: 'order_RzpInv01',
            gatewayPaymentId: 'pay_InvCapture01',
            signature: 'sig',
            method: 'card',
        );

        $order->refresh();
        $invoice = $order->invoice;

        $this->assertNotNull($invoice);
        $this->assertSame(GstType::Igst, $invoice->gst_type);
        $this->assertSame(360.00, (float) $invoice->igst_amount);
        $this->assertSame(0.00, (float) $invoice->cgst_amount);
        Storage::disk('local')->assertExists($invoice->pdf_path);
        $this->assertFileDoesNotExist(public_path('storage/'.$invoice->pdf_path));

        // IDOR check on invoice download
        $this->actingAs($other)
            ->get(route('orders.invoice', $order))
            ->assertForbidden();

        // Owner download succeeds with PDF content-type
        $ownerDownload = $this->actingAs($owner)->get(route('orders.invoice', $order));
        $ownerDownload->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $ownerDownload->headers->get('content-type'));

        // Admin download also succeeds
        $this->actingAs($admin)
            ->get(route('orders.invoice', $order))
            ->assertOk();
    }

    public function test_admin_can_list_filter_and_update_order_fulfillment_while_customers_are_blocked(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['price' => 4000.00, 'stock_quantity' => 5, 'allow_direct_checkout' => true]);

        EnquiryCartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        // Guest redirect check before actingAs
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));

        $this->actingAs($customer)->post(route('checkout.place-order'), [
            'customer_name' => 'Prashant Verma',
            'customer_phone' => '9811223344',
            'address_line_1' => '15 Brigade Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pincode' => '560001',
        ]);

        $order = Order::firstOrFail();

        // RBAC check
        $this->actingAs($customer)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.orders.update', $order), [
            'order_status' => OrderStatus::Shipped->value,
        ])->assertForbidden();

        // Admin lists and views order
        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => $order->order_number]))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Prashant Verma');

        // Admin updates fulfillment to Shipped
        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), [
                'order_status' => OrderStatus::Shipped->value,
                'courier_name' => 'BlueDart Express',
                'tracking_number' => 'BD987654321IN',
                'status_note' => 'Dispatched with anti-static box.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->order_status);
        $this->assertSame('BlueDart Express', $order->courier_name);
        $this->assertSame('BD987654321IN', $order->tracking_number);
        $this->assertNotNull($order->shipped_at);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'new_status' => OrderStatus::Shipped->value,
            'note' => 'Dispatched with anti-static box.',
            'changed_by_user_id' => $admin->id,
        ]);
    }

    public function test_admin_product_persists_hsn_gst_direct_checkout_and_dashboard_shows_orders_kpis(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create();
        $category = Category::factory()->create(['product_type' => ProductType::Component->value]);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'sku' => 'DSE-COMP-TEST-01',
            'name' => 'iPhone 14 Pro OEM OLED',
            'product_type' => ProductType::Component->value,
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'price' => 8500.00,
            'stock_quantity' => 6,
            'warranty_days' => 90,
            'hsn_code' => '85177990',
            'gst_rate' => 18.00,
            'allow_direct_checkout' => '0',
            'is_active' => 1,
            'component_type' => 'display',
            'compatible_models' => 'iPhone 14 Pro',
            'quality_grade' => 'original_pull',
        ])->assertRedirect();

        $product = Product::where('sku', 'DSE-COMP-TEST-01')->firstOrFail();
        $this->assertSame('85177990', $product->hsn_code);
        $this->assertSame(18.00, (float) $product->gst_rate);
        $this->assertFalse($product->allow_direct_checkout);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Paid Revenue')
            ->assertSee('Recent Razorpay Orders');
    }
}
