<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_id' => Order::factory(),
            'payment_method' => $this->faker->randomElement(['credit_card', 'paypal', 'cash_on_delivery']), // 1=Credit Card, 2=PayPal, 3=Cash
            //  'status' => $this->faker->randomElement(['pending', 'completed', 'failed']), // 0=Pending, 1=Paid
            'transaction_id' => $this->faker->uuid,
            'amount' => $this->faker->randomFloat(2, 50, 5000),
        ];
    }
}
