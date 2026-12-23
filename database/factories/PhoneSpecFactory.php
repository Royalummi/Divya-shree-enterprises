<?php

namespace Database\Factories;

use App\Enums\ConditionGrade;
use App\Models\PhoneSpec;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PhoneSpec>
 */
class PhoneSpecFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'model_name' => fake()->randomElement(['iPhone 13', 'Galaxy S23', 'OnePlus 11R', 'Redmi Note 12 Pro']),
            'storage_gb' => fake()->randomElement([64, 128, 256]),
            'ram_gb' => fake()->randomElement([4, 6, 8, 12]),
            'color' => fake()->randomElement(['Midnight Black', 'Starlight', 'Phantom Silver', 'Glacier Blue']),
            'battery_health_percent' => fake()->numberBetween(82, 99),
            'condition_grade' => fake()->randomElement(ConditionGrade::cases()),
            'network_type' => fake()->randomElement(['4G', '5G']),
            'imei_last_4' => fake()->numerify('####'),
            'repair_summary' => null,
            'included_accessories' => 'USB Cable & SIM Ejector',
        ];
    }
}
