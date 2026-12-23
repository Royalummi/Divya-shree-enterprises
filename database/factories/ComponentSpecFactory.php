<?php

namespace Database\Factories;

use App\Enums\ComponentQualityGrade;
use App\Enums\ComponentType;
use App\Models\ComponentSpec;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComponentSpec>
 */
class ComponentSpecFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'component_type' => fake()->randomElement(ComponentType::cases()),
            'compatible_models' => 'iPhone 13, iPhone 13 Pro',
            'quality_grade' => fake()->randomElement(ComponentQualityGrade::cases()),
            'part_number' => 'DSE-PART-'.fake()->numerify('####'),
        ];
    }
}
