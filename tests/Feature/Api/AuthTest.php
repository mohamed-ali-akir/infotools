<?php

namespace Tests\Feature\Api;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Connexion à l'API : jeton délivré, refus des mauvais identifiants et des non-commerciaux,
 * routes protégées (401 sans jeton), déconnexion qui révoque le jeton.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_commercial_can_login_and_receives_token(): void
    {
        $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'username']]);

        $this->assertDatabaseHas('users', ['username' => 'alice.martin']);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'nope'])
            ->assertStatus(401);
    }

    public function test_user_outside_commercial_group_is_rejected(): void
    {
        // inconnu de l'annuaire simulé = hors groupe commerciaux
        $this->postJson('/api/v1/login', ['username' => 'intrus', 'password' => 'password'])
            ->assertStatus(401);

        $this->assertDatabaseMissing('users', ['username' => 'intrus']);
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
        $this->getJson('/api/v1/clients')->assertStatus(401);
        $this->getJson('/api/v1/products')->assertStatus(401);
    }

    public function test_me_returns_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('id', $user->id);
    }

    public function test_logout_revokes_only_the_current_token_and_is_audited(): void
    {
        $login = fn () => $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'password'])->json('token');
        $phone = $login();
        $tablet = $login(); // même commercial, deuxième appareil

        $this->withToken($phone)->postJson('/api/v1/logout')->assertOk();
        $this->assertTrue(AuditLog::where('action', 'LOGOUT')->exists());
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards(); // nouvelle requête : l'utilisateur n'est plus mémorisé
        $this->withToken($phone)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($tablet)->getJson('/api/v1/me')->assertOk();
    }

    public function test_api_token_expires_after_a_working_day(): void
    {
        $token = $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'password'])->json('token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk();

        $this->travel(8)->hours();
        $this->travel(1)->minutes();
        $this->app['auth']->forgetGuards(); // nouvelle requête : l'utilisateur n'est plus mémorisé
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_an_empty_expiration_setting_keeps_the_8_hour_limit(): void
    {
        // SANCTUM_EXPIRATION= (vide) donnait 0, que Sanctum lit comme « le jeton n'expire jamais »
        foreach (['', '0'] as $value) {
            $_SERVER['SANCTUM_EXPIRATION'] = $_ENV['SANCTUM_EXPIRATION'] = $value;
            putenv("SANCTUM_EXPIRATION={$value}");
            try {
                $config = require base_path('config/sanctum.php');
            } finally {
                unset($_SERVER['SANCTUM_EXPIRATION'], $_ENV['SANCTUM_EXPIRATION']);
                putenv('SANCTUM_EXPIRATION');
            }

            $this->assertSame(480, $config['expiration']);
        }
    }
}
