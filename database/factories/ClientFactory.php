<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * FACTORY = un « générateur de fausses données » pour un modèle, utilisé par les tests
 * et le seeder : Client::factory()->create() insère une ligne réaliste en base.
 * fake() fournit des valeurs aléatoires (noms, emails...) grâce à la bibliothèque Faker.
 * On peut forcer des valeurs : Client::factory()->create(['user_id' => $user->id]).
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), // crée aussi un commercial si on n'en fournit pas
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '0639981234', // plage 06 39 98 réservée par l'Arcep aux œuvres de fiction : n'appartient à personne
            'company' => fake()->company(),
            'address' => fake()->streetAddress(),
            'status' => fake()->randomElement(['prospect', 'client']),
        ];
    }
}
