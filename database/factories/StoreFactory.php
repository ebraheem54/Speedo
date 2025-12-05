<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory
 */
class StoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'category_id' => Category::factory(),
            'name' => $this->faker->company,
            'vendor_id' => 1,
            'photos' => ['https://via.placeholder.com/100x100.png', 'https://via.placeholder.com/100x100.png'],
        ];
    }
}
