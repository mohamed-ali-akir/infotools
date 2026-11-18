<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * FACTORY = un « générateur de fausses données » pour un modèle, utilisé par les tests
 * et le seeder : Product::factory()->create() insère une ligne réaliste en base.
 * fake() fournit des valeurs aléatoires (noms, emails...) grâce à la bibliothèque Faker.
 * On peut forcer des valeurs : Product::factory()->create(['price' => 19.90]).
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'sku' => strtoupper(fake()->unique()->bothify('??-####')),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 5, 500),
            'stock' => fake()->numberBetween(0, 100),
        ];
    }
}
