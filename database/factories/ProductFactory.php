<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucwords(fake()->words(3, true));
        $type = fake()->randomElement(ProductType::cases());

        return [
            'sku' => 'DSE-'.strtoupper(Str::random(6)),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 9999),
            'product_type' => $type,
            'brand_id' => Brand::factory(),
            'category_id' => Category::factory()->state(['product_type' => $type]),
            'price' => fake()->numberBetween(1500, 55000),
            'compare_at_price' => null,
            'stock_quantity' => fake()->numberBetween(1, 15),
            'warranty_days' => fake()->randomElement([0, 7, 30, 90]),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'is_featured' => false,
            'is_active' => true,
        ];
    }

    public function usedPhone(): static
    {
        return $this->state(fn () => [
            'product_type' => ProductType::UsedPhone,
            'category_id' => Category::factory()->state(['product_type' => ProductType::UsedPhone]),
        ]);
    }

    public function repairedPhone(): static
    {
        return $this->state(fn () => [
            'product_type' => ProductType::RepairedPhone,
            'category_id' => Category::factory()->state(['product_type' => ProductType::RepairedPhone]),
        ]);
    }

    public function component(): static
    {
        return $this->state(fn () => [
            'product_type' => ProductType::Component,
            'category_id' => Category::factory()->state(['product_type' => ProductType::Component]),
        ]);
    }
}
