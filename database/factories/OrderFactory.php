<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory
 */
class OrderFactory extends Factory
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
            'user_id' => User::factory(),
            'status' => $this->faker->randomElement(['pending', 'completed', 'cancelled']), // Example: 0=Pending, 1=Completed, 2=Cancelled
            'total_price' => $this->faker->randomFloat(2, 50, 5000),
        ];
    }
}
