<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Validation serveur : codes 422, injections / XSS rejetées. */
class ValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->client = Client::factory()->create(['user_id' => $this->user->id]);
        Sanctum::actingAs($this->user);
    }

    public function test_null_status_or_owner_is_a_validation_error_not_a_server_error(): void
    {
        // colonnes NOT NULL : null doit être refusé par la validation (422), pas par la base (500)
        $this->postJson('/api/v1/clients', ['name' => 'Garage', 'status' => null])
            ->assertStatus(422)->assertJsonValidationErrors('status');
        $this->putJson("/api/v1/clients/{$this->client->id}", ['status' => null])
            ->assertStatus(422)->assertJsonValidationErrors('status');
        // un commercial n'a pas le droit d'envoyer user_id, même vide
        $this->putJson("/api/v1/clients/{$this->client->id}", ['user_id' => null])
            ->assertStatus(422)->assertJsonValidationErrors('user_id');
        $this->assertSame($this->user->id, $this->client->fresh()->user_id);

        Sanctum::actingAs(User::factory()->manager()->create());
        $this->putJson("/api/v1/clients/{$this->client->id}", ['user_id' => null])
            ->assertStatus(422)->assertJsonValidationErrors('user_id');

        // sans statut, le client reste un prospect par défaut (créé par le commercial :
        // le responsable, lui, doit choisir le commercial du client)
        Sanctum::actingAs($this->user);
        $this->postJson('/api/v1/clients', ['name' => 'Sans statut'])->assertCreated()->assertJsonPath('status', 'prospect');
    }

    public function test_login_requires_fields(): void
    {
        $this->postJson('/api/v1/login', [])->assertStatus(422)->assertJsonValidationErrors(['username', 'password']);
    }

    public function test_login_rejects_sql_injection_in_username(): void
    {
        $this->postJson('/api/v1/login', ['username' => "' OR 1=1 --", 'password' => 'x'])
            ->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_login_rejects_ldap_injection_in_username(): void
    {
        $this->postJson('/api/v1/login', ['username' => '*)(uid=*))(|(uid=*', 'password' => 'x'])
            ->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_client_update_rejects_xss_payload(): void
    {
        $this->putJson("/api/v1/clients/{$this->client->id}", ['name' => '<script>alert(1)</script>'])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        $this->putJson("/api/v1/clients/{$this->client->id}", ['company' => '<img src=x onerror=alert(1)>'])
            ->assertStatus(422)->assertJsonValidationErrors('company');
    }

    public function test_client_update_rejects_invalid_email_and_phone(): void
    {
        $this->putJson("/api/v1/clients/{$this->client->id}", ['email' => 'pas-un-email', 'phone' => 'abc'])
            ->assertStatus(422)->assertJsonValidationErrors(['email', 'phone']);
    }

    public function test_phone_refuses_line_breaks_and_tabs(): void
    {
        foreach (["06 39\n98 12 34", "06\t39 98 12 34", "06 39\r98 12 34"] as $phone) {
            $this->putJson("/api/v1/clients/{$this->client->id}", ['phone' => $phone])
                ->assertStatus(422)->assertJsonValidationErrors(['phone']);
        }
    }

    public function test_client_update_accepts_valid_data(): void
    {
        $this->putJson("/api/v1/clients/{$this->client->id}", ['name' => "Jean O'Brien", 'phone' => '+33 6 39 98 12 34'])
            ->assertOk()->assertJsonPath('name', "Jean O'Brien");
    }

    public function test_appointment_validation_rules(): void
    {
        $this->postJson('/api/v1/appointments', [])->assertStatus(422)
            ->assertJsonValidationErrors(['client_id', 'starts_at', 'subject']);

        $this->postJson('/api/v1/appointments', [
            'client_id' => $this->client->id,
            'starts_at' => now()->subDay()->toDateTimeString(),
            'subject' => '<script>x</script>',
        ])->assertStatus(422)->assertJsonValidationErrors(['starts_at', 'subject']);
    }

    public function test_appointment_can_be_created_with_valid_data(): void
    {
        $this->postJson('/api/v1/appointments', [
            'client_id' => $this->client->id,
            'starts_at' => now()->addDays(2)->toDateTimeString(),
            'subject' => 'Présentation de la gamme',
        ])->assertCreated();

        $this->assertDatabaseHas('appointments', ['user_id' => $this->user->id, 'subject' => 'Présentation de la gamme']);
    }
}
