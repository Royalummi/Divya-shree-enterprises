<?php

namespace Tests\Feature;

use App\Enums\GstType;
use App\Models\Address;
use App\Models\EnquiryCartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\PricingAndTaxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Milestone8Phase2SchemaAndTaxTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_manage_own_addresses_and_cannot_mutate_others(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('account.addresses.store'), [
                'label' => 'Workshop',
                'full_name' => 'Aarav Rao',
                'phone' => '+91 98765 43210',
                'address_line_1' => '12 MG Road',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560001',
                'is_default' => 1,
            ])
            ->assertRedirect();

        $address = Address::firstOrFail();
        $this->assertSame('9876543210', $address->phone);
        $this->assertTrue($address->is_default);

        $this->actingAs($other)
            ->delete(route('account.addresses.destroy', $address))
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('account.addresses.destroy', $address))
            ->assertRedirect();

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_pricing_and_tax_service_splits_cgst_sgst_for_intra_state_and_igst_for_inter_state(): void
    {
        $product = Product::factory()->create([
            'price' => 1180.00,
            'gst_rate' => 18.00,
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $item = EnquiryCartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ])->load('product');

        $service = app(PricingAndTaxService::class);

        // Intra-state (Karnataka): ₹1,180 inclusive = ₹1,000 taxable + ₹90 CGST + ₹90 SGST + ₹99 shipping (< 2000)
        $intra = $service->calculateCartTotals(collect([$item]), 'Karnataka');
        $this->assertSame(GstType::CgstSgst, $intra['gst_type']);
        $this->assertSame(1000.0, $intra['taxable_amount']);
        $this->assertSame(90.0, $intra['cgst_amount']);
        $this->assertSame(90.0, $intra['sgst_amount']);
        $this->assertSame(0.0, $intra['igst_amount']);
        $this->assertSame(99.0, $intra['shipping_total']);
        $this->assertSame(1279.0, $intra['grand_total']);

        // Inter-state (Maharashtra) with quantity 2 (₹2,360 >= 2000 free shipping)
        $item->quantity = 2;
        $inter = $service->calculateCartTotals(collect([$item]), 'Maharashtra');
        $this->assertSame(GstType::Igst, $inter['gst_type']);
        $this->assertSame(2000.0, $inter['taxable_amount']);
        $this->assertSame(0.0, $inter['cgst_amount']);
        $this->assertSame(0.0, $inter['sgst_amount']);
        $this->assertSame(360.0, $inter['igst_amount']);
        $this->assertSame(0.0, $inter['shipping_total']);
        $this->assertSame(2360.0, $inter['grand_total']);
    }
}
