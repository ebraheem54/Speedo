<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;


    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $r = rand(0, 100000000);
        $phoneNumber = 900000000 + $r;
        return [
            'first_name' => $this->faker->firstName,
            'last_name' => $this->faker->lastName,
            'profile_photo' => 'https://via.placeholder.com/100x100.png',
            'phone_number' => 0 . $phoneNumber,
       //     'email' => $this->faker->unique()->safeEmail,
            'password' => bcrypt('password'),
            'gender' => $this->faker->randomElement([1, 2]), // Assuming 1 = Male, 2 = Female
            'birthdate' => $this->faker->date,
            'primary_location_id' => null, // Will be assigned later

        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
