<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'client_id' => Client::factory(),
            'starts_at' => now()->addDays(fake()->numberBetween(1, 30)),
            'subject' => fake()->sentence(3),
            'notes' => null,
        ];
    }
}
