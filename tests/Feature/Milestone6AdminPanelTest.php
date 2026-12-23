<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\EnquiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Milestone6AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_crud_or_enquiry_routes(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('admin.brands.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.enquiries.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.customers.index'))->assertForbidden();
    }

    public function test_admin_can_manage_brands_and_categories_with_relation_guard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.brands.store'), ['name' => 'Nothing', 'is_active' => 1])
            ->assertRedirect(route('admin.brands.index'));

        $brand = Brand::where('name', 'Nothing')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Nothing Used',
                'product_type' => ProductType::UsedPhone->value,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'Nothing Used')->firstOrFail();

        Product::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'product_type' => ProductType::UsedPhone,
        ]);

        // Guard prevents deleting linked brand or category
        $this->actingAs($admin)->delete(route('admin.brands.destroy', $brand))->assertRedirect();
        $this->assertDatabaseHas('brands', ['id' => $brand->id]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_admin_can_create_phone_with_images_and_rejects_svg_uploads(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create(['name' => 'Apple']);
        $category = Category::factory()->create(['product_type' => ProductType::RepairedPhone]);

        // Reject SVG upload
        $svg = UploadedFile::fake()->create('malicious.svg', 10, 'image/svg+xml');
        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'sku' => 'DSE-SVG-01',
                'name' => 'Bad Upload Phone',
                'product_type' => ProductType::RepairedPhone->value,
                'brand_id' => $brand->id,
                'category_id' => $category->id,
                'price' => 25000,
                'stock_quantity' => 1,
                'warranty_days' => 60,
                'model_name' => 'iPhone 12',
                'condition_grade' => 'refurbished',
                'images' => [$svg],
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('products', 0);

        // Valid PNG upload succeeds
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $validImg = UploadedFile::fake()->createWithContent('phone.png', $tinyPng);

        $response = $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'sku' => 'DSE-RP-TEST-01',
                'name' => 'iPhone 12 128GB Repaired',
                'product_type' => ProductType::RepairedPhone->value,
                'brand_id' => $brand->id,
                'category_id' => $category->id,
                'price' => 25500,
                'stock_quantity' => 2,
                'warranty_days' => 60,
                'is_active' => 1,
                'model_name' => 'iPhone 12',
                'storage_gb' => 128,
                'battery_health_percent' => 100,
                'condition_grade' => 'refurbished',
                'repair_summary' => 'Installed brand-new OEM battery.',
                'images' => [$validImg],
            ]);

        $product = Product::where('sku', 'DSE-RP-TEST-01')->with('phoneSpec', 'images')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertNotNull($product->phoneSpec);
        $this->assertSame('Installed brand-new OEM battery.', $product->phoneSpec->repair_summary);
        $this->assertCount(1, $product->images);
        Storage::disk('public')->assertExists($product->images->first()->image_path);

        // Update product into a Component and confirm specs switch cleanly
        $compCat = Category::factory()->create(['product_type' => ProductType::Component]);
        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'sku' => 'DSE-CMP-TEST-01',
                'name' => 'iPhone 12 OLED Screen',
                'product_type' => ProductType::Component->value,
                'brand_id' => $brand->id,
                'category_id' => $compCat->id,
                'price' => 6200,
                'stock_quantity' => 4,
                'warranty_days' => 30,
                'is_active' => 1,
                'component_type' => 'display',
                'compatible_models' => 'iPhone 12, iPhone 12 Pro',
                'quality_grade' => 'oem',
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $product->refresh();
        $this->assertNull($product->phoneSpec);
        $this->assertNotNull($product->componentSpec);
        $this->assertSame('iPhone 12, iPhone 12 Pro', $product->componentSpec->compatible_models);
    }

    public function test_admin_enquiry_status_update_logs_audit_entry_and_protects_internal_note(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);

        $enquiry = app(EnquiryService::class)->createSingleProductEnquiry($product, [
            'customer_name' => $customer->name,
            'customer_phone' => '9876543210',
            'preferred_contact' => 'whatsapp',
            'quantity' => 1,
        ], $customer);

        $this->actingAs($admin)
            ->patch(route('admin.enquiries.update', $enquiry), [
                'status' => EnquiryStatus::Quoted->value,
                'quoted_total' => 24000,
                'customer_visible_note' => 'Unit reserved for 24 hours.',
                'internal_admin_note' => 'ADMIN_ONLY_MARGIN_CHECK',
                'status_note' => 'Sent WhatsApp quote to buyer.',
            ])
            ->assertRedirect(route('admin.enquiries.show', $enquiry));

        $enquiry->refresh();
        $this->assertSame(EnquiryStatus::Quoted, $enquiry->status);
        $this->assertSame('24000.00', $enquiry->quoted_total);

        $this->assertDatabaseHas('enquiry_status_logs', [
            'enquiry_id' => $enquiry->id,
            'changed_by_user_id' => $admin->id,
            'old_status' => EnquiryStatus::New->value,
            'new_status' => EnquiryStatus::Quoted->value,
            'note' => 'Sent WhatsApp quote to buyer.',
        ]);

        // Admin sees internal note, customer does NOT
        $this->actingAs($admin)
            ->get(route('admin.enquiries.show', $enquiry))
            ->assertOk()
            ->assertSee('ADMIN_ONLY_MARGIN_CHECK');

        $this->actingAs($customer)
            ->get(route('account.enquiries.show', $enquiry))
            ->assertOk()
            ->assertSee('Unit reserved for 24 hours.')
            ->assertDontSee('ADMIN_ONLY_MARGIN_CHECK');
    }

    public function test_admin_can_view_customers_directory_only_for_customer_role(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['name' => 'Priya Nair']);

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Priya Nair');

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Priya Nair');

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $admin))
            ->assertNotFound();
    }
}
