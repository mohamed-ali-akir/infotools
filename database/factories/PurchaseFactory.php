<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * FACTORY = un « générateur de fausses données » pour un modèle, utilisé par les tests
 * et le seeder : Purchase::factory()->create() insère une ligne réaliste en base.
 * fake() fournit des valeurs aléatoires (noms, emails...) grâce à la bibliothèque Faker.
 * On peut forcer des valeurs : Purchase::factory()->create(['quantity' => 2]).
 */
class PurchaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'product_id' => Product::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'unit_price' => fake()->randomFloat(2, 5, 500),
            'purchased_at' => now()->subDays(fake()->numberBetween(1, 200)),
        ];
    }
}
