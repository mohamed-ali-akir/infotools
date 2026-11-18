<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Vues de compatibilité pour l'application C# (database/sql/vues-compatibilite-mission1.sql).
 * Spécifique à MySQL / MariaDB : exécuté par l'intégration continue (job MySQL), ignoré sous SQLite.
 */
class SharedSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
            $this->markTestSkipped('Vues MySQL : test exécuté seulement sur MySQL / MariaDB.');
        }

        DB::unprepared(file_get_contents(base_path('database/sql/vues-compatibilite-mission1.sql')));
    }

    public function test_csharp_app_can_read_and_write_customers_through_the_view(): void
    {
        $client = Client::factory()->create(['name' => 'Client Laravel']);
        Purchase::factory()->create(['client_id' => $client->id, 'quantity' => 2, 'unit_price' => 10.5]);

        $this->assertSame('Client Laravel', DB::table('customers')->where('id', $client->id)->value('name'));
        $this->assertEquals(21, DB::table('invoice_lines')->where('customer_id', $client->id)->value('total'));
        $this->assertEquals(21, DB::table('customer_revenue')->where('customer_id', $client->id)->value('revenue'));

        // écriture comme le ferait l'application C#
        DB::table('customers')->insert(['sales_rep_id' => $client->user_id, 'name' => 'Client C#', 'status' => 'prospect',
            'created_at' => now(), 'updated_at' => now()]);
        $this->assertDatabaseHas('clients', ['name' => 'Client C#', 'user_id' => $client->user_id]);
    }
}
