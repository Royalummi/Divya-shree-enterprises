<?php

namespace Tests\Feature;

use App\Enums\EnquirySource;
use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\EnquiryCartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Milestone4EnquiryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_update_and_remove_enquiry_cart_items(): void
    {
        $activeProduct = Product::factory()->create(['price' => 15000, 'is_active' => true]);
        $inactiveProduct = Product::factory()->create(['is_active' => false]);

        $this->post(route('enquiry-cart.store'), [
            'product_id' => $inactiveProduct->id,
            'quantity' => 1,
        ])->assertNotFound();

        $this->withSession(['enquiry_cart_token' => 'guest-cart-a'])
            ->post(route('enquiry-cart.store'), [
                'product_id' => $activeProduct->id,
                'quantity' => 2,
                'notes' => 'Check battery health',
            ])->assertRedirect();

        $item = EnquiryCartItem::firstOrFail();
        $this->assertSame(2, $item->quantity);

        $this->withSession(['enquiry_cart_token' => 'guest-cart-a'])
            ->patch(route('enquiry-cart.update', $item), [
                'quantity' => 4,
                'notes' => 'Bulk quote please',
            ])->assertRedirect(route('enquiry-cart.index'));

        $this->assertSame(4, $item->fresh()->quantity);
        $this->assertSame('Bulk quote please', $item->fresh()->notes);

        $this->withSession(['enquiry_cart_token' => 'guest-cart-a'])
            ->get(route('enquiry-cart.index'))
            ->assertOk()
            ->assertSee($activeProduct->name)
            ->assertSee('60,000');

        $this->withSession(['enquiry_cart_token' => 'guest-cart-a'])
            ->delete(route('enquiry-cart.destroy', $item))
            ->assertRedirect(route('enquiry-cart.index'));

        $this->assertDatabaseCount('enquiry_cart_items', 0);
    }

    public function test_user_cannot_modify_another_users_enquiry_cart_item(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);

        $item = EnquiryCartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($attacker)
            ->patch(route('enquiry-cart.update', $item), ['quantity' => 5])
            ->assertForbidden();

        $this->actingAs($attacker)
            ->delete(route('enquiry-cart.destroy', $item))
            ->assertForbidden();
    }

    public function test_guest_cart_items_merge_into_user_cart_on_login(): void
    {
        $sharedProduct = Product::factory()->create(['is_active' => true]);
        $guestOnlyProduct = Product::factory()->create(['is_active' => true]);

        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => bcrypt('Secret@123'),
        ]);

        EnquiryCartItem::create([
            'user_id' => $customer->id,
            'product_id' => $sharedProduct->id,
            'quantity' => 2,
        ]);

        // Guest adds both sharedProduct (+3) and guestOnlyProduct (+1)
        $this->withSession(['enquiry_cart_token' => 'guest-merge-token'])
            ->post(route('enquiry-cart.store'), [
                'product_id' => $sharedProduct->id,
                'quantity' => 3,
            ])->assertRedirect();

        $this->withSession(['enquiry_cart_token' => 'guest-merge-token'])
            ->post(route('enquiry-cart.store'), [
                'product_id' => $guestOnlyProduct->id,
                'quantity' => 1,
            ])->assertRedirect();

        $this->withSession(['enquiry_cart_token' => 'guest-merge-token'])
            ->post('/login', [
                'email' => 'customer@example.com',
                'password' => 'Secret@123',
            ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('enquiry_cart_items', [
            'user_id' => $customer->id,
            'product_id' => $sharedProduct->id,
            'quantity' => 5,
        ]);

        $this->assertDatabaseHas('enquiry_cart_items', [
            'user_id' => $customer->id,
            'product_id' => $guestOnlyProduct->id,
            'quantity' => 1,
        ]);

        $this->assertSame(0, EnquiryCartItem::whereNull('user_id')->count());
    }

    public function test_single_product_enquiry_creates_snapshots_and_status_log(): void
    {
        $product = Product::factory()->create([
            'name' => 'iPhone 13 Mint',
            'sku' => 'DSE-TEST-IP13',
            'price' => 36500,
            'is_active' => true,
        ]);

        $response = $this->post(route('enquiries.store-single', $product), [
            'customer_name' => 'Aarav Sharma',
            'customer_phone' => '+91 98765 43210',
            'customer_email' => 'aarav@example.com',
            'city' => 'Bengaluru',
            'preferred_contact' => 'whatsapp',
            'quantity' => 2,
            'customer_message' => 'Please share battery cycle count.',
            'website' => '',
        ]);

        $enquiry = Enquiry::with('items', 'statusLogs')->firstOrFail();
        $response->assertRedirect(route('enquiries.confirmation', $enquiry->reference_number));

        $this->assertMatchesRegularExpression('/^DSE-\d{6}-\d{4}$/', $enquiry->reference_number);
        $this->assertSame('9876543210', $enquiry->customer_phone);
        $this->assertSame(EnquiryStatus::New, $enquiry->status);
        $this->assertSame(EnquirySource::SingleProduct, $enquiry->source);
        $this->assertCount(1, $enquiry->items);
        $this->assertSame('iPhone 13 Mint', $enquiry->items->first()->product_name_snapshot);
        $this->assertSame('DSE-TEST-IP13', $enquiry->items->first()->product_sku_snapshot);
        $this->assertSame('36500.00', $enquiry->items->first()->unit_price_snapshot);
        $this->assertCount(1, $enquiry->statusLogs);

        // Mutate product price later: snapshot in enquiry_items remains unchanged
        $product->update(['price' => 41000, 'name' => 'Changed Name']);
        $this->assertSame('36500.00', $enquiry->items->first()->fresh()->unit_price_snapshot);
        $this->assertSame('iPhone 13 Mint', $enquiry->items->first()->fresh()->product_name_snapshot);

        // Confirmation page works for submitting session
        $this->get(route('enquiries.confirmation', $enquiry->reference_number))
            ->assertOk()
            ->assertSee($enquiry->reference_number)
            ->assertSee('iPhone 13 Mint');
    }

    public function test_cart_enquiry_submission_clears_cart_and_enforces_confirmation_idor(): void
    {
        $customer = User::factory()->create();
        $p1 = Product::factory()->create(['price' => 10000, 'is_active' => true]);
        $p2 = Product::factory()->create(['price' => 2500, 'is_active' => true]);

        $this->actingAs($customer)->post(route('enquiry-cart.store'), ['product_id' => $p1->id, 'quantity' => 1]);
        $this->actingAs($customer)->post(route('enquiry-cart.store'), ['product_id' => $p2->id, 'quantity' => 2]);

        $response = $this->actingAs($customer)->post(route('enquiries.store-cart'), [
            'customer_name' => $customer->name,
            'customer_phone' => '9123456789',
            'preferred_contact' => 'phone',
            'website' => '',
        ]);

        $enquiry = Enquiry::with('items')->firstOrFail();
        $enquiry->internal_admin_note = 'CONFIDENTIAL_MARGIN_NOTE';
        $enquiry->save();

        $response->assertRedirect(route('enquiries.confirmation', $enquiry->reference_number));
        $this->assertDatabaseCount('enquiry_cart_items', 0);
        $this->assertCount(2, $enquiry->items);
        $this->assertSame(EnquirySource::EnquiryCart, $enquiry->source);

        // Owning customer can view confirmation, internal admin note is never exposed
        $this->actingAs($customer)
            ->get(route('enquiries.confirmation', $enquiry->reference_number))
            ->assertOk()
            ->assertDontSee('CONFIDENTIAL_MARGIN_NOTE');

        // Different user gets 403 IDOR denial
        $this->flushSession();
        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->get(route('enquiries.confirmation', $enquiry->reference_number))
            ->assertForbidden();
    }

    public function test_honeypot_and_invalid_phone_are_rejected_and_empty_cart_cannot_submit(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->post(route('enquiries.store-single', $product), [
            'customer_name' => 'Bot User',
            'customer_phone' => '12345',
            'preferred_contact' => 'phone',
            'quantity' => 1,
            'website' => 'https://spam.example',
        ])->assertSessionHasErrors(['customer_phone', 'website']);

        $this->post(route('enquiries.store-cart'), [
            'customer_name' => 'Aarav',
            'customer_phone' => '9876543210',
            'preferred_contact' => 'phone',
            'website' => '',
        ])->assertSessionHasErrors(['cart']);

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_enquiry_submission_is_rate_limited(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('enquiries.store-single', $product), [
                'customer_name' => 'Buyer '.$i,
                'customer_phone' => '9876543210',
                'preferred_contact' => 'phone',
                'quantity' => 1,
                'website' => '',
            ])->assertRedirect();
        }

        $this->post(route('enquiries.store-single', $product), [
            'customer_name' => 'Buyer 11',
            'customer_phone' => '9876543210',
            'preferred_contact' => 'phone',
            'quantity' => 1,
            'website' => '',
        ])->assertStatus(429);
    }
}
