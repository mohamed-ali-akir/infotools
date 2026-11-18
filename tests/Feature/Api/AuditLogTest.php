<?php

namespace Tests\Feature\Api;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Journalisation : les actions sensibles produisent des entrées d'audit en BDD. */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_and_failed_logins_are_logged(): void
    {
        $this->postJson('/api/login', ['username' => 'alice.martin', 'password' => 'mauvais']);
        $this->postJson('/api/login', ['username' => 'alice.martin', 'password' => 'password']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.failed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login']);
    }

    public function test_failed_login_log_never_contains_the_password(): void
    {
        $this->postJson('/api/login', ['username' => 'alice.martin', 'password' => 'secret-tres-long']);

        $this->assertStringNotContainsString('secret-tres-long', AuditLog::all()->toJson());
    }

    public function test_client_update_is_logged_with_user_entity_and_ip(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->putJson("/api/clients/{$client->id}", ['name' => 'Nouveau nom'])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'client.updated',
            'user_id' => $user->id,
            'entity_type' => 'Client',
            'entity_id' => $client->id,
        ]);
        $this->assertNotNull(AuditLog::where('action', 'client.updated')->first()->ip);
    }

    public function test_appointment_creation_is_logged(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->postJson('/api/appointments', [
            'client_id' => $client->id,
            'starts_at' => now()->addDay()->toDateTimeString(),
            'subject' => 'Suivi',
        ])->assertCreated();

        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.created', 'user_id' => $user->id]);
    }

    public function test_forbidden_update_does_not_log_a_modification(): void
    {
        $alice = User::factory()->create();
        $bobClient = Client::factory()->create();
        Sanctum::actingAs($alice);

        $this->putJson("/api/clients/{$bobClient->id}", ['name' => 'X'])->assertForbidden();

        $this->assertDatabaseMissing('audit_logs', ['action' => 'client.updated']);
    }
}
