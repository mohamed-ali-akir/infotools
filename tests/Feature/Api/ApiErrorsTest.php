<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Les erreurs de l'API sont en JSON et en français (consommées par l'application mobile). */
class ApiErrorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_token_returns_french_401(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()
            ->assertExactJson(['message' => 'Non authentifié : jeton absent ou invalide.']);
    }

    public function test_forbidden_and_not_found_are_in_french(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/clients/'.Client::factory()->create()->id)->assertForbidden()
            ->assertExactJson(['message' => 'Action non autorisée.']);
        $this->getJson('/api/v1/clients/999999')->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }

    public function test_validation_errors_are_in_french(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/clients', [])->assertStatus(422)
            ->assertJsonPath('errors.name.0', 'Le champ nom est obligatoire.');

        $this->postJson('/api/v1/clients', ['name' => '<b>', 'email' => 'x', 'status' => 'vip'])
            ->assertJsonPath('message', 'Le champ nom contient des caractères interdits (< ou >). (et 2 autres erreurs)');
    }
}
