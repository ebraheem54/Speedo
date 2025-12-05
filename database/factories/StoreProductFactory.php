<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory
 */
class StoreProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Generate a category_id
        $categoryId = Category::factory()->create()->id;

        // Create a product and store with the same category_id
        $product = Product::factory()->create(['category_id' => $categoryId]);
        $store = Store::factory()->create(['category_id' => $categoryId]);

        return [
            'product_id' => $product->id,
            'store_id' => $store->id,
            'price' => $this->faker->randomFloat(2, 10, 1000),
            'stock' => $this->faker->numberBetween(1, 500),
        ];
    }
}
