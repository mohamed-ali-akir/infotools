<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Recherche / filtre des clients et historique des RDV passés (portail et API). */
class SearchAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Client::factory()->create(['user_id' => $this->user->id, 'name' => 'Paul Martin', 'company' => 'Garage Martin', 'status' => 'client']);
        Client::factory()->create(['user_id' => $this->user->id, 'name' => 'Sophie Bernard', 'company' => 'Pharmacie', 'status' => 'prospect']);
        Client::factory()->create(['name' => 'Garage Concurrent']); // client d'un autre commercial
    }

    public function test_portal_search_and_status_filter(): void
    {
        $this->actingAs($this->user);

        $this->get('/clients?q=garage')->assertOk()->assertSee('Paul Martin')
            ->assertDontSee('Sophie Bernard')->assertDontSee('Garage Concurrent'); // jamais les clients des autres
        $this->get('/clients?status=prospect')->assertSee('Sophie Bernard')->assertDontSee('Paul Martin');
        $this->get('/clients?status=inconnu')->assertSee('Paul Martin')->assertSee('Sophie Bernard'); // filtre invalide ignoré
    }

    public function test_api_search_and_status_filter(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/clients?q=pharma')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Sophie Bernard');
        $this->getJson('/api/v1/clients?status=client')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Paul Martin');
    }

    public function test_history_lists_only_own_past_appointments(): void
    {
        $client = $this->user->clients()->first();
        Appointment::factory()->create(['user_id' => $this->user->id, 'client_id' => $client->id, 'subject' => 'RDV passé', 'starts_at' => now()->subWeek()]);
        Appointment::factory()->create(['user_id' => $this->user->id, 'client_id' => $client->id, 'subject' => 'RDV futur', 'starts_at' => now()->addWeek()]);
        Appointment::factory()->create(['subject' => 'RDV passé d\'un autre', 'starts_at' => now()->subWeek()]);

        $this->actingAs($this->user)->get('/rendez-vous')->assertOk()
            ->assertSee('RDV passé')->assertDontSee('RDV futur')->assertDontSee('RDV passé d&#039;un autre', false);

        Sanctum::actingAs($this->user);
        $this->getJson('/api/v1/appointments?period=past')->assertJsonCount(1)->assertJsonPath('0.subject', 'RDV passé');
    }

    public function test_pagination_links_are_in_french(): void
    {
        Client::factory()->count(25)->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)->get('/clients')->assertSee('Page 1 sur 2')->assertSee('Suivant »');
    }
}
