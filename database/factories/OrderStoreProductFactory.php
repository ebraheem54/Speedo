<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\StoreProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory
 */
class OrderStoreProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'store_product_id' => StoreProduct::factory(),
            'quantity' => $this->faker->numberBetween(1, 20),
        ];
    }
}
