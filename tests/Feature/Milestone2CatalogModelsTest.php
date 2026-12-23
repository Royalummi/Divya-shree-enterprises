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
use App\Services\ProductImageService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Milestone2CatalogModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_seeder_populates_all_product_types_idempotently(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(CatalogSeeder::class);

        $this->assertGreaterThanOrEqual(3, Product::where('product_type', ProductType::UsedPhone)->count());
        $this->assertGreaterThanOrEqual(2, Product::where('product_type', ProductType::RepairedPhone)->count());
        $this->assertGreaterThanOrEqual(4, Product::where('product_type', ProductType::Component)->count());

        $repaired = Product::where('sku', 'DSE-RP-OP11R-256')->with('phoneSpec', 'brand', 'category')->firstOrFail();
        $this->assertNotNull($repaired->phoneSpec);
        $this->assertSame(ConditionGrade::Refurbished, $repaired->phoneSpec->condition_grade);
        $this->assertSame('OnePlus', $repaired->brand->name);

        $component = Product::where('sku', 'DSE-CMP-IP13-OLED')->with('componentSpec')->firstOrFail();
        $this->assertNotNull($component->componentSpec);
        $this->assertSame(ComponentType::Display, $component->componentSpec->component_type);
    }

    public function test_product_filter_and_allowlisted_sorting_work_safely(): void
    {
        $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
        $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);
        $phoneCat = Category::factory()->create(['product_type' => ProductType::UsedPhone]);
        $partCat = Category::factory()->create(['product_type' => ProductType::Component]);

        $cheapPhone = Product::factory()->create([
            'name' => 'iPhone 11',
            'product_type' => ProductType::UsedPhone,
            'brand_id' => $apple->id,
            'category_id' => $phoneCat->id,
            'price' => 18000,
            'stock_quantity' => 2,
        ]);
        PhoneSpec::factory()->create([
            'product_id' => $cheapPhone->id,
            'model_name' => 'iPhone 11',
            'condition_grade' => ConditionGrade::Good,
        ]);

        $expensivePhone = Product::factory()->create([
            'name' => 'Galaxy S23 Ultra',
            'product_type' => ProductType::UsedPhone,
            'brand_id' => $samsung->id,
            'category_id' => $phoneCat->id,
            'price' => 54000,
            'stock_quantity' => 0,
        ]);
        PhoneSpec::factory()->create([
            'product_id' => $expensivePhone->id,
            'model_name' => 'Galaxy S23 Ultra',
            'condition_grade' => ConditionGrade::Mint,
        ]);

        $displayPart = Product::factory()->create([
            'name' => 'Display Assembly',
            'product_type' => ProductType::Component,
            'brand_id' => $apple->id,
            'category_id' => $partCat->id,
            'price' => 6500,
            'stock_quantity' => 5,
        ]);
        ComponentSpec::factory()->create([
            'product_id' => $displayPart->id,
            'component_type' => ComponentType::Display,
            'compatible_models' => 'iPhone 13 Pro Max',
        ]);

        $mintPhones = Product::active()->filter([
            'product_type' => 'used_phone',
            'condition_grade' => 'mint',
        ])->get();
        $this->assertCount(1, $mintPhones);
        $this->assertTrue($mintPhones->first()->is($expensivePhone));

        $partSearch = Product::active()->filter([
            'search' => '13 Pro Max',
        ])->get();
        $this->assertCount(1, $partSearch);
        $this->assertTrue($partSearch->first()->is($displayPart));

        $inStockAsc = Product::active()
            ->filter(['in_stock' => true])
            ->sorted('price_asc')
            ->pluck('id')
            ->all();
        $this->assertSame([$displayPart->id, $cheapPhone->id], $inStockAsc);

        // Malicious sort input should fall back safely to latest without SQL error
        $safeFallback = Product::active()
            ->sorted('price; DROP TABLE products;--')
            ->pluck('id')
            ->all();
        $this->assertSame([$displayPart->id, $expensivePhone->id, $cheapPhone->id], $safeFallback);
    }

    public function test_product_image_service_stores_hashed_files_and_promotes_replacement_on_delete(): void
    {
        Storage::fake('public');

        $product = Product::factory()->create();
        $service = app(ProductImageService::class);

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $first = UploadedFile::fake()->createWithContent('front-view.png', $tinyPng);
        $second = UploadedFile::fake()->createWithContent('back-view.png', $tinyPng);

        $service->storeImages($product, [$first, $second]);

        $images = $product->images()->orderBy('sort_order')->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        $this->assertStringNotContainsString('front-view', $images[0]->image_path);

        Storage::disk('public')->assertExists($images[0]->image_path);
        Storage::disk('public')->assertExists($images[1]->image_path);

        $service->deleteImage($images[0]);

        Storage::disk('public')->assertMissing($images[0]->image_path);
        $this->assertCount(1, $product->fresh()->images);
        $this->assertTrue($images[1]->fresh()->is_primary);
    }
}
