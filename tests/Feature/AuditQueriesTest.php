<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Les 3 requêtes d'analyse de docs/requetes-audit.sql et l'export CSV fonctionnent sur le jeu d'essai. */
class AuditQueriesTest extends TestCase
{
    use RefreshDatabase;

    private function queries(): array
    {
        // la semaine se calcule différemment selon le moteur : un fichier par moteur
        $file = DB::getDriverName() === 'sqlite' ? 'requetes-audit.sql' : 'requetes-audit-mysql.sql';
        $sql = preg_replace('/^--.*$/m', '', file_get_contents(base_path('docs/'.$file)));

        return array_values(array_filter(array_map('trim', explode(';', $sql))));
    }

    public function test_analysis_queries_on_seeded_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$modifiedTooOften, $deletionsByUser, $deniedByUser] = array_map(fn ($q) => DB::select($q), $this->queries());

        // le seeder déplace 3 fois le même RDV d'Alice dans la semaine
        $this->assertCount(1, $modifiedTooOften);
        $this->assertSame(3, (int) $modifiedTooOften[0]->nb_modifications);

        // Bob supprime un prospect, ce qui supprime aussi son RDV : 2 DELETE
        $this->assertCount(1, $deletionsByUser);
        $this->assertSame('Bob Durand', $deletionsByUser[0]->utilisateur);
        $this->assertSame(2, (int) $deletionsByUser[0]->nb_suppressions);

        // Bob a tenté 2 fois d'accéder au client d'Alice
        $this->assertCount(1, $deniedByUser);
        $this->assertSame('Bob Durand', $deniedByUser[0]->utilisateur);
        $this->assertSame(2, (int) $deniedByUser[0]->nb_refus);
    }

    public function test_seeded_users_match_the_fake_directory(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('role', User::ROLE_MANAGER)->count());
        $this->assertSame(3, User::where('role', User::ROLE_COMMERCIAL)->count());

        // mot de passe local inutilisé (connexion par l'annuaire) : aléatoire et différent pour chaque compte
        $users = User::all();
        $this->assertCount(4, $users->pluck('password')->unique());
        $this->assertFalse(Hash::check('password', $users->first()->password));
        $this->assertTrue($users->every(fn (User $u) => $u->remember_token === null));
    }

    public function test_audit_logs_can_be_exported_to_csv(): void
    {
        $this->seed(DatabaseSeeder::class);
        $path = 'storage/framework/testing/audit-test.csv';

        $this->artisan('audit:export', ['path' => $path])->assertSuccessful();

        $lines = file(base_path($path), FILE_IGNORE_NEW_LINES);
        unlink(base_path($path));
        $this->assertSame('id,created_at,user_id,action,table_name,row_id,changed,ip', $lines[0]);
        $this->assertCount(AuditLog::count() + 1, $lines);
    }

    public function test_exported_csv_keeps_quotes_readable_by_excel(): void
    {
        // Le JSON de « changed » contient \" pour un guillemet : il doit être doublé en CSV standard
        Client::factory()->create(['name' => 'Garage "Le Bon"']);
        $path = 'storage/framework/testing/audit-quotes.csv';

        $this->artisan('audit:export', ['path' => $path])->assertSuccessful();

        $file = fopen(base_path($path), 'r');
        $rows = [];
        while (($row = fgetcsv($file, escape: '')) !== false) { // lecture comme Excel (RFC 4180)
            $rows[] = $row;
        }
        fclose($file);
        unlink(base_path($path));

        $this->assertCount(2, $rows);
        $this->assertCount(8, $rows[1]);
        $this->assertSame('Garage "Le Bon"', json_decode($rows[1][6], true)['after']['name'] ?? null);
    }

    public function test_export_refuses_paths_outside_storage(): void
    {
        $this->artisan('audit:export', ['path' => 'public/audit.csv'])->assertFailed();
        $this->artisan('audit:export', ['path' => 'storage/../public/audit.csv'])->assertFailed();
        $this->artisan('audit:export', ['path' => 'storage/app/audit.php'])->assertFailed();
        $this->assertFileDoesNotExist(public_path('audit.csv'));
        $this->assertFileDoesNotExist(storage_path('app/audit.php'));
    }

    public function test_expired_api_tokens_are_pruned_every_day(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('sanctum:prune-expired')->assertSuccessful();
    }

    public function test_analysis_command_prints_the_three_reports(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->artisan('audit:analyse')
            ->expectsOutputToContain('RDV modifiés plus de 2 fois')
            ->expectsOutputToContain('Bob Durand')
            ->expectsOutputToContain('Tentatives d\'accès refusées')
            ->assertSuccessful();
    }
}
