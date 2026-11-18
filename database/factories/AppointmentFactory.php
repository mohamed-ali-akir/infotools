<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * FACTORY = un « générateur de fausses données » pour un modèle, utilisé par les tests
 * et le seeder : Appointment::factory()->create() insère une ligne réaliste en base.
 * fake() fournit des valeurs aléatoires (noms, emails...) grâce à la bibliothèque Faker.
 * On peut forcer des valeurs : Appointment::factory()->create(['subject' => 'Démo']).
 */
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
