<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** « Le responsable a accès à tout » ; les commerciaux restent cloisonnés. */
class ManagerAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $alice;

    private Client $aliceClient;

    private Appointment $aliceAppointment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->manager()->create();
        $this->alice = User::factory()->create();
        $this->aliceClient = Client::factory()->create(['user_id' => $this->alice->id]);
        $this->aliceAppointment = Appointment::factory()->create(['user_id' => $this->alice->id, 'client_id' => $this->aliceClient->id]);
        Appointment::factory()->create(); // RDV (et client) d'un autre commercial
        Sanctum::actingAs($this->manager);
    }

    public function test_manager_login_gets_manager_role_from_directory(): void
    {
        $this->postJson('/api/v1/login', ['username' => 'claire.leroy', 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.role', User::ROLE_MANAGER);
    }

    public function test_manager_sees_every_client_and_appointment(): void
    {
        $this->getJson('/api/v1/clients')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/appointments')->assertOk()->assertJsonCount(2);
    }

    public function test_manager_can_read_update_and_delete_any_data(): void
    {
        $this->getJson("/api/v1/clients/{$this->aliceClient->id}")->assertOk();
        $this->getJson("/api/v1/clients/{$this->aliceClient->id}/purchases")->assertOk();
        $this->getJson("/api/v1/appointments/{$this->aliceAppointment->id}")->assertOk()->assertJsonPath('client.id', $this->aliceClient->id);
        $this->putJson("/api/v1/clients/{$this->aliceClient->id}", ['name' => 'Renommé'])->assertOk();
        $this->putJson("/api/v1/appointments/{$this->aliceAppointment->id}", ['subject' => 'Revu'])->assertOk();
        $this->deleteJson("/api/v1/appointments/{$this->aliceAppointment->id}")->assertNoContent();
        $this->deleteJson("/api/v1/clients/{$this->aliceClient->id}")->assertNoContent();
    }

    public function test_manager_assigns_a_new_client_to_a_commercial(): void
    {
        $this->postJson('/api/v1/clients', ['name' => 'Nouveau', 'user_id' => $this->alice->id])
            ->assertCreated()->assertJsonPath('user_id', $this->alice->id);

        $this->postJson('/api/v1/clients', ['name' => 'Nouveau', 'user_id' => $this->manager->id])
            ->assertStatus(422)->assertJsonValidationErrors('user_id'); // seulement vers un commercial
    }

    public function test_manager_must_choose_the_commercial_of_a_new_client(): void
    {
        // sans user_id, le client aurait été rattaché au responsable lui-même
        $this->postJson('/api/v1/clients', ['name' => 'Sans commercial'])
            ->assertStatus(422)->assertJsonValidationErrors('user_id');
        $this->assertDatabaseMissing('clients', ['name' => 'Sans commercial']);
    }

    public function test_reassigned_client_takes_its_appointments_to_the_new_commercial(): void
    {
        $bob = User::factory()->create();

        $this->putJson("/api/v1/clients/{$this->aliceClient->id}", ['user_id' => $bob->id])->assertOk();

        // le RDV suit le client : Bob le gère, Alice n'y a plus accès
        $this->assertSame($bob->id, $this->aliceAppointment->fresh()->user_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'UPDATE', 'table_name' => 'appointments', 'row_id' => $this->aliceAppointment->id]);

        Sanctum::actingAs($this->alice);
        $this->getJson("/api/v1/appointments/{$this->aliceAppointment->id}")->assertForbidden();

        Sanctum::actingAs($bob);
        $this->getJson("/api/v1/appointments/{$this->aliceAppointment->id}")->assertOk();
    }

    public function test_failed_appointment_transfer_keeps_the_client_with_its_commercial(): void
    {
        $bob = User::factory()->create();
        // panne simulée pendant le transfert des RDV (base indisponible, contrainte...)
        Appointment::updating(fn () => throw new \RuntimeException('panne simulée'));

        $this->putJson("/api/v1/clients/{$this->aliceClient->id}", ['user_id' => $bob->id, 'name' => 'Renommé'])
            ->assertStatus(500);

        // tout ou rien : le client n'a pas changé, il ne part pas chez Bob sans ses RDV
        $this->assertSame($this->alice->id, $this->aliceClient->fresh()->user_id);
        $this->assertSame($this->aliceClient->name, $this->aliceClient->fresh()->name);
        $this->assertSame($this->alice->id, $this->aliceAppointment->fresh()->user_id);
    }

    public function test_appointment_created_by_manager_belongs_to_the_clients_commercial(): void
    {
        $this->postJson('/api/v1/appointments', [
            'client_id' => $this->aliceClient->id,
            'starts_at' => now()->addDay()->toDateTimeString(),
            'subject' => 'Point trimestriel',
        ])->assertCreated()->assertJsonPath('user_id', $this->alice->id);
    }
}
