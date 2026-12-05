<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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

    public function test_percent_and_underscore_are_searched_literally(): void
    {
        Client::factory()->create(['user_id' => $this->user->id, 'name' => 'Remise 50% Durand', 'company' => 'A_B Conseil']);
        Client::factory()->create(['user_id' => $this->user->id, 'name' => 'Remise 500 Petit', 'company' => 'AXB Conseil']);
        Client::factory()->create(['user_id' => $this->user->id, 'name' => 'Point ! Dupont']);
        Sanctum::actingAs($this->user);

        // avant : « % » et « _ » étaient des jokers de LIKE (« 50% » trouvait aussi « 500 »)
        $this->getJson('/api/v1/clients?q=50%25')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Remise 50% Durand');
        $this->getJson('/api/v1/clients?q=a_b')->assertJsonCount(1, 'data')->assertJsonPath('data.0.company', 'A_B Conseil');
        $this->getJson('/api/v1/clients?q=_')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/clients?q=!')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Point ! Dupont');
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

    public function test_search_is_cut_to_100_characters(): void
    {
        $query = Client::filter(['q' => 'Paul'.str_repeat('x', 5000)]);

        // les 3 LIKE reçoivent « %…% » avec au plus 100 caractères de recherche
        foreach ($query->getBindings() as $binding) {
            $this->assertSame(Client::SEARCH_MAX_LENGTH + 2, mb_strlen($binding));
        }
        $this->assertCount(3, $query->getBindings());
    }

    public function test_api_upcoming_appointments_are_bounded(): void
    {
        $client = Client::where('user_id', $this->user->id)->first();
        Appointment::factory()->count(105)->create(['user_id' => $this->user->id, 'client_id' => $client->id, 'starts_at' => now()->addDays(3)]);
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/appointments')->assertOk()->assertJsonCount(100);
    }

    public function test_lists_have_composite_indexes(): void
    {
        $indexes = fn (string $table) => array_map(fn ($index) => $index['columns'], Schema::getIndexes($table));

        $this->assertContains(['user_id', 'starts_at'], $indexes('appointments'));
        $this->assertContains(['user_id', 'name'], $indexes('clients'));
        $this->assertContains(['client_id', 'purchased_at'], $indexes('purchases'));
        // colonnes filtrées ou triées seules : statut des clients, nom des produits, rôle des utilisateurs
        $this->assertContains(['status'], $indexes('clients'));
        $this->assertContains(['name'], $indexes('products'));
        $this->assertContains(['role'], $indexes('users'));

        // tri du responsable (sans filtre de propriétaire) et suppression en cascade des RDV d'un client
        $this->assertContains(['name'], $indexes('clients'));
        $this->assertContains(['client_id'], $indexes('appointments'));
    }

    public function test_pagination_links_are_in_french(): void
    {
        Client::factory()->count(25)->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)->get('/clients')->assertSee('Page 1 sur 2')->assertSee('Suivant »');
    }
}
