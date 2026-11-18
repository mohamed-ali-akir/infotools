<?php

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Actions CRM de base depuis le portail : ajout / modification / suppression RDV et clients. */
class PortalCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->user = User::factory()->create();
        $this->client = Client::factory()->create(['user_id' => $this->user->id, 'name' => 'Client Test']);
        $this->actingAs($this->user);
    }

    public function test_forms_are_displayed(): void
    {
        $this->get('/clients')->assertOk()->assertSee('Client Test');
        $this->get('/clients/create')->assertOk();
        $this->get("/clients/{$this->client->id}/edit")->assertOk()->assertSee('Client Test');
        $this->get("/rendez-vous/create?client_id={$this->client->id}")->assertOk()->assertSee('Client Test');
    }

    public function test_client_crud_through_portal(): void
    {
        $this->post('/clients', ['name' => 'Prospect Web', 'status' => 'prospect'])->assertRedirect('/clients');
        $created = Client::firstWhere('name', 'Prospect Web');
        $this->assertSame($this->user->id, $created->user_id);

        $this->put("/clients/{$created->id}", ['name' => 'Prospect Web', 'status' => 'client'])->assertRedirect('/clients');
        $this->assertSame('client', $created->fresh()->status);

        $this->delete("/clients/{$created->id}")->assertRedirect('/clients');
        $this->assertModelMissing($created);
    }

    public function test_appointment_crud_through_portal(): void
    {
        $this->post('/rendez-vous', [
            'client_id' => $this->client->id,
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), // format du champ datetime-local
            'subject' => 'Démonstration',
        ])->assertRedirect('/dashboard');
        $rdv = Appointment::firstWhere('subject', 'Démonstration');
        $this->get('/dashboard')->assertSee('Démonstration');

        $this->get("/rendez-vous/{$rdv->id}/edit")->assertOk();
        $this->put("/rendez-vous/{$rdv->id}", ['subject' => 'Démo reportée'])->assertRedirect('/dashboard');
        $this->assertSame('Démo reportée', $rdv->fresh()->subject);

        $this->delete("/rendez-vous/{$rdv->id}")->assertRedirect('/dashboard');
        $this->assertModelMissing($rdv);
    }

    public function test_invalid_form_redirects_back_with_errors(): void
    {
        $this->from('/clients/create')->post('/clients', ['name' => '<script>x</script>'])
            ->assertRedirect('/clients/create')
            ->assertSessionHasErrors('name');
    }

    public function test_other_commercials_data_is_forbidden_in_portal(): void
    {
        $foreignClient = Client::factory()->create();
        $foreignRdv = Appointment::factory()->create();

        $this->get("/clients/{$foreignClient->id}/edit")->assertForbidden()->assertSee('Accès refusé');
        $this->delete("/clients/{$foreignClient->id}")->assertForbidden();
        $this->get("/rendez-vous/{$foreignRdv->id}/edit")->assertForbidden();
        $this->delete("/rendez-vous/{$foreignRdv->id}")->assertForbidden();
        $this->get('/clients')->assertDontSee($foreignClient->name);

        $this->assertModelExists($foreignClient);
        $this->assertModelExists($foreignRdv);
    }

    public function test_manager_sees_whole_team_in_portal(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Commerciale']);
        Appointment::factory()->create(['user_id' => $alice->id, 'subject' => 'RDV d\'Alice']);

        $this->actingAs(User::factory()->manager()->create())
            ->get('/dashboard')->assertOk()->assertSee('RDV d&#039;Alice', false)->assertSee('Alice Commerciale');
        $this->get('/clients')->assertSee('Client Test');
        $this->get('/clients/create')->assertSee('Alice Commerciale'); // choix du commercial
    }
}
