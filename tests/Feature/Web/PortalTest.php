<?php

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages du portail : redirection vers /login, connexion, accueil personnalisé,
 * échappement XSS, produits, achats d'un client, déconnexion.
 */
class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Laravel 13 : VerifyCsrfToken est devenu PreventRequestForgery (jeton + vérification d'origine)
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/produits')->assertRedirect('/login');
    }

    public function test_commercial_can_login_through_portal(): void
    {
        $this->get('/login')->assertOk();

        $this->post('/login', ['username' => 'alice.martin', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_failed_portal_login_shows_error(): void
    {
        $this->from('/login')->post('/login', ['username' => 'alice.martin', 'password' => 'mauvais'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_dashboard_shows_only_own_upcoming_appointments(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Martin']);
        $bob = User::factory()->create();
        $aClient = Client::factory()->create(['user_id' => $alice->id]);
        $bClient = Client::factory()->create(['user_id' => $bob->id]);
        Appointment::factory()->create(['user_id' => $alice->id, 'client_id' => $aClient->id, 'subject' => 'RDV Alice futur', 'starts_at' => now()->addDay()]);
        Appointment::factory()->create(['user_id' => $alice->id, 'client_id' => $aClient->id, 'subject' => 'RDV Alice passé', 'starts_at' => now()->subDay()]);
        Appointment::factory()->create(['user_id' => $bob->id, 'client_id' => $bClient->id, 'subject' => 'RDV Bob', 'starts_at' => now()->addDay()]);

        $this->actingAs($alice)->get('/dashboard')
            ->assertOk()
            ->assertSee('Alice Martin')
            ->assertSee('RDV Alice futur')
            ->assertDontSee('RDV Alice passé')
            ->assertDontSee('RDV Bob');
    }

    public function test_output_is_escaped_against_xss(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        Appointment::factory()->create(['user_id' => $user->id, 'client_id' => $client->id, 'subject' => '<script>alert(1)</script>']);

        $this->actingAs($user)->get('/dashboard')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_products_page_lists_products(): void
    {
        Product::factory()->create(['name' => 'Perceuse pro']);

        $this->actingAs(User::factory()->create())->get('/produits')->assertOk()->assertSee('Perceuse pro');
    }

    public function test_purchases_page_for_own_client_and_forbidden_for_others(): void
    {
        $alice = User::factory()->create();
        $own = Client::factory()->create(['user_id' => $alice->id]);
        $foreign = Client::factory()->create();
        Purchase::factory()->create(['client_id' => $own->id, 'quantity' => 2, 'unit_price' => 10.50]);

        $this->actingAs($alice)->get("/clients/{$own->id}/achats")->assertOk()->assertSee('21,00');
        $this->actingAs($alice)->get("/clients/{$foreign->id}/achats")->assertForbidden();
    }

    public function test_logout_ends_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
