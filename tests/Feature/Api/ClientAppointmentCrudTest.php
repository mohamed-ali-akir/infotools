<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Ajout / modification / suppression des clients, prospects et RDV par leur commercial. */
class ClientAppointmentCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_commercial_creates_a_prospect_attached_to_himself(): void
    {
        $this->postJson('/api/v1/clients', ['name' => 'Société Durand', 'email' => 'contact@durand.fr'])
            ->assertCreated()
            ->assertJsonPath('status', 'prospect')
            ->assertJsonPath('user_id', $this->user->id);
    }

    public function test_client_creation_is_validated(): void
    {
        $this->postJson('/api/v1/clients', [])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/v1/clients', ['name' => '<b>x</b>', 'status' => 'vip'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'status']);
    }

    public function test_prospect_can_become_client(): void
    {
        $client = Client::factory()->create(['user_id' => $this->user->id, 'status' => 'prospect']);

        $this->putJson("/api/v1/clients/{$client->id}", ['status' => 'client'])->assertOk()->assertJsonPath('status', 'client');
    }

    public function test_deleting_a_client_cascades_to_appointments_and_purchases(): void
    {
        $client = Client::factory()->create(['user_id' => $this->user->id]);
        $rdv = Appointment::factory()->create(['user_id' => $this->user->id, 'client_id' => $client->id]);
        $purchase = Purchase::factory()->create(['client_id' => $client->id]);

        $this->deleteJson("/api/v1/clients/{$client->id}")->assertNoContent();

        $this->assertModelMissing($client);
        $this->assertModelMissing($rdv);
        $this->assertModelMissing($purchase);
    }

    public function test_commercial_deletes_his_appointment(): void
    {
        $rdv = Appointment::factory()->create(['user_id' => $this->user->id]);

        $this->deleteJson("/api/v1/appointments/{$rdv->id}")->assertNoContent();

        $this->assertModelMissing($rdv);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DELETE', 'table_name' => 'appointments', 'row_id' => $rdv->id]);
    }

    public function test_appointment_can_be_rescheduled(): void
    {
        $rdv = Appointment::factory()->create(['user_id' => $this->user->id]);
        $new = now()->addDays(3)->setTime(14, 0);

        $this->putJson("/api/v1/appointments/{$rdv->id}", ['starts_at' => $new->toDateTimeString()])->assertOk();

        $this->assertEquals($new, $rdv->fresh()->starts_at);
    }

    public function test_unknown_resource_returns_404(): void
    {
        $this->getJson('/api/v1/clients/999999')->assertNotFound();
        $this->deleteJson('/api/v1/appointments/999999')->assertNotFound();
    }
}
