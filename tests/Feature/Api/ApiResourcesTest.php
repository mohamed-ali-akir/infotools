<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Le format JSON de l'API (ressources) est un contrat stable pour l'application mobile. */
class ApiResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_appointment_exposes_only_contract_fields_with_timezone(): void
    {
        $client = Client::factory()->create(['user_id' => $this->user->id]);
        $rdv = Appointment::factory()->create(['user_id' => $this->user->id, 'client_id' => $client->id, 'starts_at' => '2030-01-15 14:30:00']);

        $this->getJson("/api/v1/appointments/{$rdv->id}")
            ->assertOk()
            ->assertExactJsonStructure(['id', 'user_id', 'client_id', 'starts_at', 'subject', 'notes', 'client' => ['id', 'name', 'company']])
            ->assertJsonPath('starts_at', '2030-01-15T14:30:00+01:00'); // heure de Paris, décalage explicite
    }

    public function test_user_and_client_do_not_leak_technical_columns(): void
    {
        $this->getJson('/api/v1/me')
            ->assertExactJsonStructure(['id', 'name', 'email', 'username', 'role']);

        $client = Client::factory()->create(['user_id' => $this->user->id]);
        $this->getJson("/api/v1/clients/{$client->id}")
            ->assertExactJsonStructure(['id', 'user_id', 'name', 'email', 'phone', 'company', 'address', 'status']);
    }

    public function test_product_list_is_paginated_with_numeric_price(): void
    {
        Product::factory()->create(['price' => 390]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'sku', 'name', 'description', 'price', 'stock']], 'links', 'meta'])
            ->assertJsonPath('data.0.price', 390);
    }
}
