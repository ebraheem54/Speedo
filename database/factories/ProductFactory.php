<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->word,
            'photos' => ['https://via.placeholder.com/100x100.png', 'https://via.placeholder.com/100x100.png'],
            'description' => $this->faker->sentence,
            'barcode' => $this->faker->numerify('##########'),
            'category_id' => Category::factory(),

        ];
    }
}
