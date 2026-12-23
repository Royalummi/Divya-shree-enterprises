<?php

namespace Tests\Feature;

use App\Enums\ComponentType;
use App\Enums\ConditionGrade;
use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ComponentSpec;
use App\Models\PhoneSpec;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Milestone3StorefrontCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_divya_shree_enterprises_and_only_active_products(): void
    {
        $this->seed(CatalogSeeder::class);

        $inactive = Product::factory()->create([
            'name' => 'Hidden Inactive Phone',
            'is_featured' => true,
            'is_active' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Divya Shree Enterprises');
        $response->assertSee('Shop by Category');
        $response->assertSee('OLED & LCD Displays');
        $response->assertSee('Motherboard ICs & Audio');
        $response->assertSee('Apple iPhone 13 128GB (Mint)');
        $response->assertSee('products/seed/iphone-13.jpg');
        $response->assertDontSee($inactive->name);

        $seededSlugs = [
            'used-flagship-phones',
            'used-budget-midrange-phones',
            'certified-repaired-phones',
            'displays-touch-screens',
            'batteries-charging-parts',
            'charging-cables-flex',
            'cameras-housing-parts',
            'motherboard-ics-audio',
        ];
        $seededCategories = Category::whereIn('slug', $seededSlugs)
            ->withCount(['products' => fn ($q) => $q->active()])
            ->get();
        $this->assertCount(8, $seededCategories);
        foreach ($seededCategories as $category) {
            $this->assertGreaterThanOrEqual(2, $category->products_count, "Category {$category->slug} should have at least 2 active products.");
        }
    }

    public function test_catalog_filters_search_and_safe_sort_work_correctly(): void
    {
        $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
        $cat = Category::factory()->create(['product_type' => ProductType::Component, 'is_active' => true]);

        $part = Product::factory()->create([
            'name' => 'iPhone 13 OLED Screen',
            'product_type' => ProductType::Component,
            'brand_id' => $apple->id,
            'category_id' => $cat->id,
            'price' => 6800,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);
        ComponentSpec::factory()->create([
            'product_id' => $part->id,
            'component_type' => ComponentType::Display,
            'compatible_models' => 'iPhone 13 A2633',
        ]);

        $other = Product::factory()->create([
            'name' => 'Used Galaxy A54',
            'product_type' => ProductType::UsedPhone,
            'price' => 19000,
            'is_active' => true,
        ]);
        PhoneSpec::factory()->create([
            'product_id' => $other->id,
            'condition_grade' => ConditionGrade::Good,
        ]);

        $response = $this->get('/products?product_type=component&search=A2633&sort=price_asc');
        $response->assertOk();
        $response->assertSee('iPhone 13 OLED Screen');
        $response->assertDontSee('Used Galaxy A54');

        // Malicious sort and XSS search strings are escaped and handled safely
        $xssResponse = $this->get('/products?search=<script>alert(1)</script>&sort=invalid_column');
        $xssResponse->assertOk();
        $xssResponse->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_category_page_returns_404_when_inactive_and_lists_active_items(): void
    {
        $activeCat = Category::factory()->create(['slug' => 'used-phones-test', 'is_active' => true]);
        $inactiveCat = Category::factory()->create(['slug' => 'hidden-cat', 'is_active' => false]);

        $product = Product::factory()->create([
            'name' => 'Pixel 7 Tested',
            'category_id' => $activeCat->id,
            'product_type' => $activeCat->product_type,
            'is_active' => true,
        ]);

        $this->get('/category/used-phones-test')
            ->assertOk()
            ->assertSee($product->name);

        $this->get('/category/'.$inactiveCat->slug)->assertNotFound();
    }

    public function test_product_detail_page_renders_specs_and_blocks_inactive_products(): void
    {
        $this->seed(CatalogSeeder::class);

        $repaired = Product::where('sku', 'DSE-RP-OP11R-256')->firstOrFail();

        $this->get(route('products.show', $repaired))
            ->assertOk()
            ->assertSee($repaired->name)
            ->assertSee('Technician Repair Summary')
            ->assertSee('IMEI ending •••• 6650');

        $inactive = Product::factory()->create(['is_active' => false]);
        $this->get(route('products.show', $inactive))->assertNotFound();
    }

    public function test_static_trust_pages_render_cleanly(): void
    {
        $this->get('/about')->assertOk()->assertSee('Divya Shree Enterprises');
        $this->get('/warranty-policy')->assertOk()->assertSee('Condition Grading');
        $this->get('/contact')->assertOk()->assertSee('Contact Divya Shree Enterprises');
    }
}
