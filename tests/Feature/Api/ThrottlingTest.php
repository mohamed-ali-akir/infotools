<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Limitation de débit sur l'authentification et les routes sensibles. */
class ThrottlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_throttled_after_5_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'mauvais'])->assertStatus(401);
        }

        $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'mauvais'])
            ->assertStatus(429)
            ->assertHeader('Retry-After');

        // même le bon mot de passe est bloqué pendant la fenêtre de limitation
        $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'password'])->assertStatus(429);
    }

    public function test_authenticated_api_is_throttled_after_60_requests_per_minute(): void
    {
        Sanctum::actingAs(User::factory()->create());

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/products')->assertOk();
        }

        $this->getJson('/api/v1/products')->assertStatus(429);
    }
}
