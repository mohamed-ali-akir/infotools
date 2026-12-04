<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Un champ envoyé en tableau (username[]=x, q[]=x, name[]=x) au lieu d'un texte.
 * Le formulaire ne le fait jamais, mais un outil peut le faire : la réponse doit être
 * une erreur de validation ou une page normale, jamais une erreur 500.
 */
class ArrayInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_an_array_username_is_refused_without_server_error(): void
    {
        $this->from('/login')->post('/login', ['username' => ['alice.martin'], 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');
        $this->get('/login')->assertOk(); // la page réaffiche le formulaire sans planter

        $this->postJson('/api/v1/login', ['username' => ['alice.martin'], 'password' => 'password'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_search_sent_as_an_array_is_ignored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/clients?q[]=garage')->assertOk();

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/clients?q[]=garage')->assertOk();
    }

    public function test_client_form_with_an_array_field_shows_the_errors(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from('/clients/create')->post('/clients', ['name' => ['Paul'], 'status' => 'prospect'])
            ->assertRedirect('/clients/create')
            ->assertSessionHasErrors('name');
        $this->get('/clients/create')->assertOk()->assertSee('Nouveau client');
    }

    public function test_appointment_form_with_an_array_field_shows_the_errors(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from('/rendez-vous/create')
            ->post('/rendez-vous', ['subject' => ['Démo'], 'notes' => ['x'], 'starts_at' => '2030-01-01 10:00'])
            ->assertRedirect('/rendez-vous/create')
            ->assertSessionHasErrors('subject');
        $this->get('/rendez-vous/create')->assertOk()->assertSee('Nouveau rendez-vous');
    }

    public function test_error_bag_sent_as_an_array_is_ignored(): void
    {
        // _error_bag choisit le « sac » d'erreurs ; envoyé en tableau, il faisait planter le retour (500)
        $this->from('/login')->post('/login', ['username' => '', 'password' => '', '_error_bag' => ['x']])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');
    }
}
