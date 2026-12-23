<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use App\Services\EnquiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Milestone5TrackingAndAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_customer_enquiries_routes(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $enquiry = app(EnquiryService::class)->createSingleProductEnquiry($product, [
            'customer_name' => 'Guest Buyer',
            'customer_phone' => '9876543210',
            'preferred_contact' => 'phone',
            'quantity' => 1,
        ], null);

        $this->get(route('account.enquiries.index'))->assertRedirect('/login');
        $this->get(route('account.enquiries.show', $enquiry))->assertRedirect('/login');
    }

    public function test_customer_can_view_own_enquiry_but_gets_403_for_another_customers_enquiry(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Galaxy S23 5G', 'is_active' => true]);

        $enquiry = app(EnquiryService::class)->createSingleProductEnquiry($product, [
            'customer_name' => $owner->name,
            'customer_phone' => '9876543210',
            'preferred_contact' => 'whatsapp',
            'quantity' => 1,
        ], $owner, '203.0.113.55');

        $enquiry->status = EnquiryStatus::Quoted;
        $enquiry->quoted_total = 35000.00;
        $enquiry->customer_visible_note = 'Available for immediate pickup at store.';
        $enquiry->internal_admin_note = 'SECRET_INTERNAL_MARGIN_5000';
        $enquiry->save();

        $enquiry->statusLogs()->create([
            'old_status' => EnquiryStatus::New->value,
            'new_status' => EnquiryStatus::Quoted->value,
            'note' => 'SECRET_LOG_NOTE_DO_NOT_SHOW',
        ]);

        $this->actingAs($owner)
            ->get(route('account.enquiries.index', ['status' => 'quoted']))
            ->assertOk()
            ->assertSee($enquiry->reference_number)
            ->assertSee('35,000');

        $this->actingAs($owner)
            ->get(route('account.enquiries.show', $enquiry))
            ->assertOk()
            ->assertSee($enquiry->reference_number)
            ->assertSee('Available for immediate pickup at store.')
            ->assertSee('35,000')
            ->assertDontSee('SECRET_INTERNAL_MARGIN_5000')
            ->assertDontSee('SECRET_LOG_NOTE_DO_NOT_SHOW')
            ->assertDontSee('203.0.113.55');

        $this->actingAs($other)
            ->get(route('account.enquiries.show', $enquiry))
            ->assertForbidden();
    }

    public function test_guest_lookup_requires_exact_reference_and_matching_phone_without_enumeration(): void
    {
        $product = Product::factory()->create(['name' => 'iPhone 13 Display', 'is_active' => true]);

        $enquiry = app(EnquiryService::class)->createSingleProductEnquiry($product, [
            'customer_name' => 'Rohan',
            'customer_phone' => '9876543210',
            'preferred_contact' => 'phone',
            'quantity' => 2,
        ], null, '198.51.100.22');

        $enquiry->customer_visible_note = 'Ready in stock';
        $enquiry->internal_admin_note = 'HIDDEN_COST_PRICE';
        $enquiry->save();

        // Wrong phone with valid reference returns generic error
        $this->post(route('track-enquiry.lookup'), [
            'reference_number' => $enquiry->reference_number,
            'customer_phone' => '9111111111',
        ])
            ->assertOk()
            ->assertSee('No matching enquiry was found.')
            ->assertDontSee('iPhone 13 Display');

        // Wrong reference returns exact same generic error
        $this->post(route('track-enquiry.lookup'), [
            'reference_number' => 'DSE-202612-9999',
            'customer_phone' => '9876543210',
        ])
            ->assertOk()
            ->assertSee('No matching enquiry was found.');

        // Matching reference (lowercase trimmed) + normalized +91 phone succeeds without leaking internal notes
        $this->post(route('track-enquiry.lookup'), [
            'reference_number' => strtolower($enquiry->reference_number),
            'customer_phone' => '+91 98765 43210',
        ])
            ->assertOk()
            ->assertSee($enquiry->reference_number)
            ->assertSee('iPhone 13 Display')
            ->assertSee('Ready in stock')
            ->assertDontSee('HIDDEN_COST_PRICE')
            ->assertDontSee('198.51.100.22');
    }

    public function test_guest_lookup_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('track-enquiry.lookup'), [
                'reference_number' => 'DSE-202612-0001',
                'customer_phone' => '9876543210',
            ])->assertOk();
        }

        $this->post(route('track-enquiry.lookup'), [
            'reference_number' => 'DSE-202612-0001',
            'customer_phone' => '9876543210',
        ])->assertStatus(429);
    }
}
