<?php

namespace Tests\Feature\Web;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Protections du portail que les autres tests ne voient pas :
 *  - CSRF : Laravel désactive d'office la vérification du jeton pendant les tests
 *    (PreventRequestForgery::runningUnitTests). Ici on la RÉACTIVE pour prouver qu'un
 *    formulaire envoyé sans jeton est refusé (419) ;
 *  - limitation de débit de la connexion web (429), avec la page d'erreur en français.
 */
class PortalProtectionTest extends TestCase
{
    use RefreshDatabase;

    /** Remplace le middleware CSRF par une version qui vérifie le jeton même en test. */
    private function enforceCsrf(): void
    {
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    public function test_login_form_without_csrf_token_is_refused(): void
    {
        $this->enforceCsrf();

        $this->post('/login', ['username' => 'alice.martin', 'password' => 'password'])->assertStatus(419);
        $this->assertGuest();
    }

    public function test_portal_form_without_csrf_token_changes_nothing(): void
    {
        $this->enforceCsrf();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/clients', ['name' => 'Sans jeton'])->assertStatus(419);
        $this->assertDatabaseMissing('clients', ['name' => 'Sans jeton']);

        $client = Client::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user)->delete("/clients/{$client->id}")->assertStatus(419);
        $this->assertModelExists($client);
    }

    public function test_form_with_the_session_csrf_token_is_accepted(): void
    {
        $this->enforceCsrf();

        $this->withSession(['_token' => 'jeton-de-test'])
            ->post('/login', ['_token' => 'jeton-de-test', 'username' => 'alice.martin', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_portal_login_is_throttled_after_5_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'alice.martin', 'password' => 'mauvais'])->assertRedirect();
        }

        $this->post('/login', ['username' => 'alice.martin', 'password' => 'mauvais'])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
        $this->assertGuest();
    }
}
