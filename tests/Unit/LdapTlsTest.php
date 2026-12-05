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
 *  - l'annuaire simulé (mot de passe « password » pour tous) est refusé hors local et testing.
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
        $this->assertStringStartsWith('ldaps://', (string) $this->envExample('LDAP_HOST'));
        $this->assertSame('false', $this->envExample('LDAP_FAKE'));
        // « local » est dans la liste blanche de l'annuaire simulé et autorise ldap:// en clair :
        // une installation copiée sans relecture doit rester fermée (audit OWASP F2/E1).
        $this->assertSame('production', $this->envExample('APP_ENV'));
        $this->assertSame('false', $this->envExample('APP_DEBUG'));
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

    /**
     * Liste blanche, pas liste noire : un serveur de recette (APP_ENV=staging) ou une valeur
     * mal tapée (« prod ») avec LDAP_FAKE=true ouvrirait le CRM à tous avec « password ».
     * Audit OWASP A02/A07 (docs/OWASP.md).
     */
    public function test_fake_directory_is_refused_outside_local_and_testing(): void
    {
        config(['ldap.fake' => true]);

        foreach (['staging', 'prod', 'recette'] as $env) {
            $this->app['env'] = $env;
            (new AppServiceProvider($this->app))->register();

            // L'échec est constaté APRÈS le try : $this->fail() lève AssertionFailedError, qui hérite
            // de RuntimeException et serait sinon avalée par le catch (test toujours vert).
            $refus = null;
            try {
                $this->app->make(LdapAuthenticatorInterface::class);
            } catch (RuntimeException $e) {
                $refus = $e;
            } finally {
                $this->app['env'] = 'testing';
            }

            $this->assertNotNull($refus, "Annuaire simulé accepté avec APP_ENV={$env}");
            $this->assertStringContainsString('LDAP_FAKE', $refus->getMessage());
        }
    }

    public function test_fake_directory_still_works_outside_production(): void
    {
        config(['ldap.fake' => true]);
        (new AppServiceProvider($this->app))->register();

        $this->assertInstanceOf(FakeLdapAuthenticator::class, $this->app->make(LdapAuthenticatorInterface::class));
    }
}
