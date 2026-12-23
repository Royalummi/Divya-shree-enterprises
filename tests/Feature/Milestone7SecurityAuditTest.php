<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\EnquiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Milestone7SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_update_cannot_escalate_role_or_deactivate_account(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer, 'is_active' => true]);

        $this->actingAs($customer)
            ->patch('/profile', [
                'name' => 'Updated Name',
                'email' => $customer->email,
                'role' => 'admin',
                'is_active' => 0,
            ])
            ->assertRedirect('/profile');

        $customer->refresh();
        $this->assertSame('Updated Name', $customer->name);
        $this->assertSame(UserRole::Customer, $customer->role);
        $this->assertTrue($customer->is_active);
    }

    public function test_customer_cannot_mutate_any_admin_write_endpoints(): void
    {
        $customer = User::factory()->create();
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['brand_id' => $brand->id, 'category_id' => $category->id]);
        $enquiry = app(EnquiryService::class)->createSingleProductEnquiry($product, [
            'customer_name' => 'Test',
            'customer_phone' => '9876543210',
            'preferred_contact' => 'phone',
            'quantity' => 1,
        ], $customer);

        $this->actingAs($customer)->post(route('admin.brands.store'), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($customer)->post(route('admin.categories.store'), ['name' => 'Hack', 'product_type' => 'used_phone'])->assertForbidden();
        $this->actingAs($customer)->post(route('admin.products.store'), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.products.destroy', $product))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.enquiries.update', $enquiry), ['status' => 'closed'])->assertForbidden();
    }

    public function test_admin_cannot_manipulate_image_belonging_to_different_product(): void
    {
        $admin = User::factory()->admin()->create();
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $imageB = ProductImage::factory()->create(['product_id' => $productB->id, 'is_primary' => false]);

        $this->actingAs($admin)
            ->patch(route('admin.products.images.primary', [$productA, $imageB]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete(route('admin.products.images.destroy', [$productA, $imageB]))
            ->assertNotFound();

        $this->assertDatabaseHas('product_images', ['id' => $imageB->id]);
    }

    public function test_php_and_spoofed_executable_uploads_are_rejected(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $brand = Brand::factory()->create();
        $category = Category::factory()->create(['product_type' => ProductType::Component]);

        $phpPayload = UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]); ?>');
        $spoofedJpg = UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo "not an image"; ?>');

        foreach ([$phpPayload, $spoofedJpg] as $maliciousFile) {
            $this->actingAs($admin)
                ->post(route('admin.products.store'), [
                    'sku' => 'DSE-MAL-01',
                    'name' => 'Component Test',
                    'product_type' => ProductType::Component->value,
                    'brand_id' => $brand->id,
                    'category_id' => $category->id,
                    'price' => 500,
                    'stock_quantity' => 1,
                    'warranty_days' => 7,
                    'component_type' => 'battery',
                    'compatible_models' => 'iPhone 13',
                    'quality_grade' => 'oem',
                    'images' => [$maliciousFile],
                ])
                ->assertSessionHasErrors('images.0');
        }

        $this->assertDatabaseCount('products', 0);
    }

    public function test_xss_payloads_in_enquiries_are_escaped_across_all_views(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);
        $xss = '<script>alert("xss")</script>';

        $this->actingAs($customer)
            ->post(route('enquiries.store-single', $product), [
                'customer_name' => $xss,
                'customer_phone' => '9876543210',
                'preferred_contact' => 'phone',
                'quantity' => 1,
                'customer_message' => $xss,
                'website' => '',
            ])
            ->assertRedirect();

        $enquiry = Enquiry::firstOrFail();

        $this->actingAs($customer)
            ->get(route('enquiries.confirmation', $enquiry->reference_number))
            ->assertOk()
            ->assertDontSee($xss, false);

        $this->actingAs($customer)
            ->get(route('account.enquiries.show', $enquiry))
            ->assertOk()
            ->assertDontSee($xss, false);

        $this->actingAs($admin)
            ->get(route('admin.enquiries.show', $enquiry))
            ->assertOk()
            ->assertDontSee($xss, false);
    }
}
