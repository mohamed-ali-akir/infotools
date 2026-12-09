<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Purchase;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\TestCase;

/**
 * Journalisation : chaque INSERT/UPDATE/DELETE sur une table critique produit une ligne
 * user_id / table_name / row_id / action / changed (avant → après) / timestamp (copie de created_at).
 */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->client = Client::factory()->create(['user_id' => $this->user->id, 'name' => 'Ancien nom']);
        Sanctum::actingAs($this->user);
    }

    public function test_successful_and_failed_logins_are_logged_without_password(): void
    {
        $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'secret-tres-long']);
        $this->postJson('/api/v1/login', ['username' => 'alice.martin', 'password' => 'password']);

        $failed = AuditLog::firstWhere('action', 'LOGIN_FAILED');
        $this->assertSame(['username' => 'alice.martin'], $failed->changed);
        $this->assertDatabaseHas('audit_logs', ['action' => 'LOGIN', 'user_id' => User::firstWhere('username', 'alice.martin')->id]);
        $this->assertStringNotContainsString('secret-tres-long', AuditLog::all()->toJson());
    }

    public function test_audit_logs_have_the_timestamp_field_required_by_the_specification(): void
    {
        // Champs minimum du cahier des charges : user_id, table_name, row_id, action, changed, timestamp
        $this->putJson("/api/v1/clients/{$this->client->id}", ['name' => 'Nouveau nom'])->assertOk();

        $row = (array) DB::table('audit_logs')->where('action', 'UPDATE')->sole();
        foreach (['user_id', 'table_name', 'row_id', 'action', 'changed', 'timestamp'] as $field) {
            $this->assertNotNull($row[$field], "champ {$field}");
        }
        // timestamp est calculé par la base : toujours égal à created_at, sans être écrit par l'application
        $this->assertEquals(strtotime($row['created_at']), strtotime($row['timestamp']));
        $this->assertTrue(AuditLog::where('action', 'UPDATE')->sole()->timestamp->equalTo($row['created_at']));
    }

    public function test_insert_is_logged_with_new_values(): void
    {
        $id = $this->postJson('/api/v1/appointments', [
            'client_id' => $this->client->id,
            'starts_at' => now()->addDay()->toDateTimeString(),
            'subject' => 'Suivi',
        ])->assertCreated()->json('id');

        $log = AuditLog::where(['table_name' => 'appointments', 'row_id' => $id])->sole();
        $this->assertSame('INSERT', $log->action);
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertSame('Suivi', $log->changed['after']['subject']);
        $this->assertNotNull($log->ip);
        $this->assertNotNull($log->created_at);
    }

    public function test_update_is_logged_with_before_and_after(): void
    {
        $this->putJson("/api/v1/clients/{$this->client->id}", ['name' => 'Nouveau nom'])->assertOk();

        $log = AuditLog::where(['table_name' => 'clients', 'action' => 'UPDATE'])->sole();
        $this->assertSame($this->client->id, $log->row_id);
        // assertEquals (et non assertSame) : MySQL 8 réordonne les clés d'un JSON, seul le contenu compte
        $this->assertEquals(['before' => ['name' => 'Ancien nom'], 'after' => ['name' => 'Nouveau nom']], $log->changed);
    }

    public function test_update_without_real_change_is_not_logged(): void
    {
        $this->putJson("/api/v1/clients/{$this->client->id}", ['name' => 'Ancien nom'])->assertOk();
        $this->travel(1)->minutes();
        $this->client->touch(); // seul updated_at change

        $this->assertDatabaseMissing('audit_logs', ['action' => 'UPDATE']);
    }

    public function test_client_delete_logs_the_cascade(): void
    {
        $rdv = Appointment::factory()->create(['user_id' => $this->user->id, 'client_id' => $this->client->id]);
        $purchase = Purchase::factory()->create(['client_id' => $this->client->id]);

        $this->deleteJson("/api/v1/clients/{$this->client->id}")->assertNoContent();

        foreach (['clients' => $this->client->id, 'appointments' => $rdv->id, 'purchases' => $purchase->id] as $table => $id) {
            $log = AuditLog::where(['action' => 'DELETE', 'table_name' => $table, 'row_id' => $id])->sole();
            $this->assertArrayHasKey('before', $log->changed);
        }
        $this->assertSame('Ancien nom', AuditLog::where(['action' => 'DELETE', 'table_name' => 'clients'])->sole()->changed['before']['name']);
    }

    public function test_forbidden_actions_change_nothing_but_are_logged_as_access_denied(): void
    {
        $other = Client::factory()->create();

        $this->putJson("/api/v1/clients/{$other->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/v1/clients/{$other->id}")->assertForbidden();

        // aucune modification tracée (rien n'a changé)...
        $this->assertDatabaseMissing('audit_logs', ['table_name' => 'clients', 'row_id' => $other->id, 'action' => 'UPDATE']);
        $this->assertDatabaseMissing('audit_logs', ['table_name' => 'clients', 'row_id' => $other->id, 'action' => 'DELETE']);
        // ...mais les 2 tentatives sont enregistrées, avec l'action tentée
        $denied = AuditLog::where(['action' => 'ACCESS_DENIED', 'user_id' => $this->user->id, 'table_name' => 'clients', 'row_id' => $other->id])->get();
        $this->assertSame(['update', 'delete'], $denied->pluck('changed.ability')->all());
    }

    public function test_hidden_fields_are_never_logged(): void
    {
        $user = User::factory()->create(['password' => 'secret-user-pw']);

        app(AuditLogger::class)->deleted($user);
        $log = AuditLog::latest('id')->first();

        $this->assertArrayNotHasKey('password', $log->changed['before']);
        $this->assertArrayNotHasKey('remember_token', $log->changed['before']);
        $this->assertArrayHasKey('email', $log->changed['before']);
    }

    public function test_audit_log_is_read_only(): void
    {
        $log = AuditLog::first();

        $this->expectException(LogicException::class);
        $log->update(['action' => 'FALSIFIE']);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $this->expectException(LogicException::class);
        AuditLog::first()->delete();
    }

    public function test_id_and_date_of_a_log_line_cannot_be_forced(): void
    {
        $log = AuditLog::create(['id' => 999999, 'action' => 'LOGIN', 'created_at' => '2000-01-01 00:00:00']);

        $this->assertNotSame(999999, $log->id);
        $this->assertNotSame('2000', $log->fresh()->created_at->format('Y'));
    }
}
