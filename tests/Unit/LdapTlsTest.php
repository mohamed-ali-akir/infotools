<?php

namespace Tests\Unit;

use App\Providers\AppServiceProvider;
use App\Services\Ldap\FakeLdapAuthenticator;
use App\Services\Ldap\LdapAuthenticator;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

/**
 * Garde-fous de la configuration de l'annuaire :
 *  - le mot de passe ne part jamais en clair vers l'AD hors poste de développement ;
 *  - l'annuaire simulé (mot de passe « password » pour tous) est refusé en production.
 * Aucun appel réseau : les refus ont lieu avant toute connexion.
 */
class LdapTlsTest extends TestCase
{
    public function test_ldaps_or_starttls_count_as_encrypted(): void
    {
        config(['ldap.host' => 'ldaps://dc01.corp.local:636', 'ldap.use_tls' => false]);
        $this->assertTrue(LdapAuthenticator::isEncrypted());

        config(['ldap.host' => 'LDAPS://dc01.corp.local:636']);
        $this->assertTrue(LdapAuthenticator::isEncrypted());

        config(['ldap.host' => 'ldap://dc01.corp.local:389', 'ldap.use_tls' => true]);
        $this->assertTrue(LdapAuthenticator::isEncrypted());

        config(['ldap.host' => 'ldap://dc01.corp.local:389', 'ldap.use_tls' => false]);
        $this->assertFalse(LdapAuthenticator::isEncrypted());
    }

    public function test_example_configuration_is_safe(): void
    {
        // .env.example est copié tel quel par les nouveaux arrivants et par la CI
        $this->assertStringStartsWith('ldaps://', (string) $this->envExampleValue('LDAP_HOST'));
        $this->assertSame('false', $this->envExampleValue('LDAP_FAKE'));
    }

    public function test_clear_text_ldap_is_refused_outside_local_environment(): void
    {
        $this->assertFalse($this->app->isLocal()); // phpunit.xml : APP_ENV=testing
        config(['ldap.host' => 'ldap://127.0.0.1:1', 'ldap.use_tls' => false]);

        Log::shouldReceive('error')->once()->withArgs(fn (string $message) => str_contains($message, 'non chiffrée'));

        $this->assertNull((new LdapAuthenticator)->authenticate('alice.martin', 'secret'));
    }

    public function test_fake_directory_is_refused_in_production(): void
    {
        config(['ldap.fake' => true]);
        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->register(); // remet la liaison réelle (TestCase force l'annuaire simulé)

        try {
            $this->expectException(RuntimeException::class);
            $this->app->make(LdapAuthenticatorInterface::class);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_fake_directory_still_works_outside_production(): void
    {
        config(['ldap.fake' => true]);
        (new AppServiceProvider($this->app))->register();

        $this->assertInstanceOf(FakeLdapAuthenticator::class, $this->app->make(LdapAuthenticatorInterface::class));
    }

    private function envExampleValue(string $key): ?string
    {
        preg_match('/^'.$key.'=(.*)$/m', (string) file_get_contents(base_path('.env.example')), $m);

        return isset($m[1]) ? trim($m[1]) : null;
    }
}
