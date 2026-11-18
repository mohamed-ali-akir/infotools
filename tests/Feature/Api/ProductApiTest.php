<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Catalogue produits via l'API : accessible à un utilisateur connecté. */
class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_are_listed_for_authenticated_commercial(): void
    {
        Product::factory()->count(3)->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/products')->assertOk()->assertJsonCount(3, 'data');
    }
}
