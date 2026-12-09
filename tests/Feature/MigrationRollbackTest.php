<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Retour arrière des migrations (php artisan migrate:rollback / migrate:reset), sur SQLite en local
 * et sur MySQL 8 en CI. Deux pièges déjà rencontrés :
 *  - SQLite refuse de retirer une colonne encore indexée (users.username, index unique) ;
 *  - MySQL peut retirer l'index implicite d'une clé étrangère quand un index composite commence
 *    par la même colonne : retirer ensuite le composite échouait (migration 2026_11_29_000001).
 * Pas de RefreshDatabase : le test manipule lui-même les migrations et finit sur un schéma complet.
 */
class MigrationRollbackTest extends TestCase
{
    public function test_migrations_can_be_rolled_back_and_reapplied_twice(): void
    {
        $this->artisan('migrate:fresh')->assertSuccessful();

        foreach ([1, 2] as $round) {
            // 4 migrations : jusqu'à celle des index composites (2026_11_29_000001) comprise
            $this->artisan('migrate:rollback', ['--step' => 4])->assertSuccessful();
            $this->assertFalse(Schema::hasIndex('clients', ['user_id', 'name']), "aller-retour {$round}");
            $this->artisan('migrate')->assertSuccessful();
            $this->assertTrue(Schema::hasIndex('clients', ['user_id', 'name']), "aller-retour {$round}");
            $this->assertTrue(Schema::hasColumn('audit_logs', 'timestamp'), "aller-retour {$round}");
        }

        $this->artisan('migrate:reset')->assertSuccessful();
        $this->assertFalse(Schema::hasTable('clients'));
        $this->artisan('migrate')->assertSuccessful();
        $this->assertTrue(Schema::hasColumn('users', 'username'));
    }
}
