<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Contrôle d'accès / IDOR : un commercial ne lit ni ne modifie les données d'un autre. */
class IdorTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;

    private User $bob;

    private Client $bobClient;

    private Appointment $bobAppointment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alice = User::factory()->create();
        $this->bob = User::factory()->create();
        $this->bobClient = Client::factory()->create(['user_id' => $this->bob->id, 'name' => 'Client de Bob']);
        $this->bobAppointment = Appointment::factory()->create(['user_id' => $this->bob->id, 'client_id' => $this->bobClient->id]);
        Purchase::factory()->create(['client_id' => $this->bobClient->id]);

        Sanctum::actingAs($this->alice);
    }

    public function test_cannot_read_another_commercials_client(): void
    {
        $this->getJson("/api/v1/clients/{$this->bobClient->id}")->assertForbidden();
    }

    public function test_cannot_update_another_commercials_client(): void
    {
        $this->putJson("/api/v1/clients/{$this->bobClient->id}", ['name' => 'Piraté'])->assertForbidden();

        $this->assertDatabaseHas('clients', ['id' => $this->bobClient->id, 'name' => 'Client de Bob']);
    }

    public function test_cannot_read_purchases_of_another_commercials_client(): void
    {
        $this->getJson("/api/v1/clients/{$this->bobClient->id}/purchases")->assertForbidden();
    }

    public function test_cannot_read_or_update_another_commercials_appointment(): void
    {
        $this->getJson("/api/v1/appointments/{$this->bobAppointment->id}")->assertForbidden();

        $this->putJson("/api/v1/appointments/{$this->bobAppointment->id}", ['subject' => 'Piraté'])->assertForbidden();
        $this->assertDatabaseMissing('appointments', ['id' => $this->bobAppointment->id, 'subject' => 'Piraté']);
    }

    public function test_cannot_delete_another_commercials_client_or_appointment(): void
    {
        $this->deleteJson("/api/v1/clients/{$this->bobClient->id}")->assertForbidden();
        $this->deleteJson("/api/v1/appointments/{$this->bobAppointment->id}")->assertForbidden();

        $this->assertModelExists($this->bobClient);
        $this->assertModelExists($this->bobAppointment);
    }

    public function test_commercial_cannot_assign_a_client_to_someone_else(): void
    {
        $this->postJson('/api/v1/clients', ['name' => 'Nouveau', 'user_id' => $this->bob->id])
            ->assertStatus(422)->assertJsonValidationErrors('user_id');
    }

    public function test_cannot_create_appointment_for_another_commercials_client(): void
    {
        $this->postJson('/api/v1/appointments', [
            'client_id' => $this->bobClient->id,
            'starts_at' => now()->addDay()->toDateTimeString(),
            'subject' => 'Intrusion',
        ])->assertStatus(422)->assertJsonValidationErrors('client_id');
    }

    public function test_client_list_only_contains_own_clients(): void
    {
        Client::factory()->create(['user_id' => $this->alice->id, 'name' => 'Client d\'Alice']);

        $this->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', "Client d'Alice");
    }

    public function test_appointment_list_only_contains_own_upcoming_appointments(): void
    {
        $own = Client::factory()->create(['user_id' => $this->alice->id]);
        Appointment::factory()->create(['user_id' => $this->alice->id, 'client_id' => $own->id, 'starts_at' => now()->addDay()]);
        Appointment::factory()->create(['user_id' => $this->alice->id, 'client_id' => $own->id, 'starts_at' => now()->subDay()]);

        $this->getJson('/api/v1/appointments')->assertOk()->assertJsonCount(1);
    }

    public function test_owner_has_access_to_own_data(): void
    {
        $own = Client::factory()->create(['user_id' => $this->alice->id]);
        Purchase::factory()->create(['client_id' => $own->id, 'quantity' => 2, 'unit_price' => 10.50]);

        $this->getJson("/api/v1/clients/{$own->id}")->assertOk();
        $this->getJson("/api/v1/clients/{$own->id}/purchases")->assertOk()->assertJsonPath('total', 21);
    }
}
