<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * FACTORY des utilisateurs (voir l'explication dans ClientFactory).
 * User::factory()->create()            → un commercial
 * User::factory()->manager()->create() → un responsable
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Valeurs par défaut d'un utilisateur de test.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            // La connexion passe par l'annuaire : le mot de passe local n'est jamais utilisé.
            // Comme dans CommercialAuthService, on y met une valeur aléatoire (hachée par le modèle),
            // différente pour chaque compte, plutôt que le haché de « password » partagé par tous.
            'password' => Str::random(40),
            'remember_token' => null,
            'role' => User::ROLE_COMMERCIAL,
        ];
    }

    /** Utilisateur responsable (accès à toutes les données). */
    public function manager(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_MANAGER]);
    }
}
