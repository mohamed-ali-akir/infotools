<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Services\AuditLogger;
use App\Services\CommercialAuthService;
use App\Services\Ldap\DemoLdapAuthenticator;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

/**
 * Instance de démonstration hébergée : comptes en base avec mots de passe aléatoires, activés par DEMO_MODE.
 * Sans la variable, aucun compte de démonstration n'existe.
 */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    /** Lance le seeder de démo et renvoie ce qu'il affiche en console. */
    private function seedDemo(): string
    {
        Artisan::call('db:seed', ['--class' => DemoSeeder::class]);

        return Artisan::output();
    }

    public function test_demo_mode_is_off_by_default(): void
    {
        $this->assertFalse(config('ldap.demo'));
        $this->assertSame('false', $this->envExample('DEMO_MODE'));
    }

    public function test_without_demo_mode_no_demo_account_is_created(): void
    {
        $output = $this->seedDemo();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Client::count());
        $this->assertStringContainsString('aucun compte de démonstration créé', $output);

        // Le jeu d'essai de développement ne crée pas non plus de compte de démo
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(0, User::where('username', 'like', 'demo.%')->count());
        $this->assertSame(0, User::where('email', 'like', '%@'.DemoLdapAuthenticator::DOMAIN)->count());
    }

    public function test_demo_mode_creates_accounts_with_real_roles_and_random_passwords(): void
    {
        config(['ldap.demo' => true]);

        $output = $this->seedDemo();

        $this->assertSame(count(DemoLdapAuthenticator::ACCOUNTS), User::count());
        $this->assertSame(User::ROLE_MANAGER, User::firstWhere('username', 'demo.responsable')->role);
        $this->assertSame(User::ROLE_COMMERCIAL, User::firstWhere('username', 'demo.commercial1')->role);
        $this->assertGreaterThan(0, User::firstWhere('username', 'demo.commercial1')->clients()->count());
        $this->assertSame(0, User::firstWhere('username', 'demo.responsable')->clients()->count());

        // Un mot de passe affiché par compte, différent pour chacun, jamais « password », et haché en base
        $passwords = [];
        foreach (DemoLdapAuthenticator::ACCOUNTS as $username => $account) {
            $this->assertMatchesRegularExpression('/'.preg_quote($username, '/').'\s*\|\s*'.$account['role'].'\s*\|\s*([A-Za-z0-9]{16})\b/', $output);
            preg_match('/'.preg_quote($username, '/').'\s*\|\s*\S+\s*\|\s*([A-Za-z0-9]{16})\b/', $output, $m);
            $passwords[$username] = $m[1];

            $user = User::firstWhere('username', $username);
            $this->assertNotSame($passwords[$username], $user->password); // pas en clair
            $this->assertTrue(Hash::check($passwords[$username], $user->password));
        }
        $this->assertCount(count($passwords), array_unique($passwords));
        $this->assertNotContains('password', $passwords);
    }

    public function test_demo_accounts_can_log_in_only_with_their_printed_password(): void
    {
        config(['ldap.demo' => true]);
        $output = $this->seedDemo();
        preg_match('/demo\.commercial1\s*\|\s*\S+\s*\|\s*([A-Za-z0-9]{16})\b/', $output, $m);

        $service = new CommercialAuthService(new DemoLdapAuthenticator, app(AuditLogger::class));

        $this->assertNull($service->attempt('demo.commercial1', 'password'));
        $this->assertNull($service->attempt('demo.commercial1', $m[1].'x'));
        $this->assertNull($service->attempt('demo.inconnu', $m[1]));
        $this->assertSame('demo.commercial1', $service->attempt('demo.commercial1', $m[1])?->username);
    }

    public function test_demo_directory_refuses_users_that_are_not_demo_accounts(): void
    {
        config(['ldap.demo' => true]);
        User::factory()->create(['username' => 'alice.martin', 'password' => 'secret-connu']);

        $this->assertNull((new DemoLdapAuthenticator)->authenticate('alice.martin', 'secret-connu'));
    }

    public function test_rerunning_the_seeder_replaces_passwords_without_duplicating_data(): void
    {
        config(['ldap.demo' => true]);
        $this->seedDemo();
        $clients = Client::count();
        $hash = User::firstWhere('username', 'demo.commercial1')->password;

        $this->seedDemo();

        $this->assertSame(count(DemoLdapAuthenticator::ACCOUNTS), User::count());
        $this->assertSame($clients, Client::count());
        $this->assertNotSame($hash, User::firstWhere('username', 'demo.commercial1')->password);
    }

    public function test_demo_directory_is_bound_when_enabled(): void
    {
        config(['ldap.demo' => true, 'ldap.fake' => false]);
        $this->app['env'] = 'production'; // une démo hébergée tourne en production
        (new AppServiceProvider($this->app))->register();

        try {
            $this->assertInstanceOf(DemoLdapAuthenticator::class, $this->app->make(LdapAuthenticatorInterface::class));
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_demo_mode_and_fake_directory_cannot_be_combined(): void
    {
        config(['ldap.demo' => true, 'ldap.fake' => true]);
        (new AppServiceProvider($this->app))->register();

        // Constaté APRÈS le try : $this->fail() lève une exception que le catch avalerait
        $refus = null;
        try {
            $this->app->make(LdapAuthenticatorInterface::class);
        } catch (RuntimeException $e) {
            $refus = $e;
        }

        $this->assertNotNull($refus, 'DEMO_MODE et LDAP_FAKE ensemble auraient dû être refusés');
        $this->assertStringContainsString('DEMO_MODE', $refus->getMessage());
    }
}
