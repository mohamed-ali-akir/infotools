<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '0612345678',
            'company' => fake()->company(),
            'address' => fake()->streetAddress(),
            'status' => fake()->randomElement(['prospect', 'client']),
        ];
    }
}
