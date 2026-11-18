<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Ldap\LdapAuthenticator;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test d'INTÉGRATION contre un VRAI Active Directory (aucun annuaire simulé).
 * Ignoré par défaut : il s'active en définissant les variables d'environnement ci-dessous,
 * par exemple sur le réseau du lycée avec l'AD de l'équipe SISR :
 *
 *   LDAP_TEST_HOST=ldaps://dc01.corp.local:636   LDAP_TEST_BASE_DN="DC=corp,DC=local"
 *   LDAP_TEST_DOMAIN=corp.local                  LDAP_TEST_CA_CERT=/chemin/ca.pem (si autorité interne)
 *   LDAP_TEST_COMMERCIAL=alice.martin:motdepasse (membre du groupe Commerciaux)
 *   LDAP_TEST_MANAGER=claire.leroy:motdepasse    (membre du groupe Responsables)
 *   LDAP_TEST_OTHER=dev.durand:motdepasse        (membre d'aucun des deux groupes)
 *   LDAP_TEST_NESTED=bruno.petit:motdepasse      (facultatif : membre d'un sous-groupe de Commerciaux)
 *
 *   php artisan test --filter=LdapIntegrationTest
 */
class LdapIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! getenv('LDAP_TEST_HOST')) {
            $this->markTestSkipped('Pas d\'Active Directory de test (variables LDAP_TEST_* absentes).');
        }

        config([
            'ldap.host' => getenv('LDAP_TEST_HOST'),
            'ldap.base_dn' => getenv('LDAP_TEST_BASE_DN'),
            'ldap.domain' => getenv('LDAP_TEST_DOMAIN'),
            'ldap.ca_cert' => getenv('LDAP_TEST_CA_CERT') ?: null,
            'ldap.use_tls' => (bool) getenv('LDAP_TEST_TLS'),
        ]);
    }

    /** @return array{0: string, 1: string} [identifiant, mot de passe] */
    private function account(string $variable): array
    {
        return explode(':', (string) getenv($variable), 2) + [1 => ''];
    }

    public function test_commercial_is_authenticated_with_directory_data(): void
    {
        [$username, $password] = $this->account('LDAP_TEST_COMMERCIAL');

        $data = (new LdapAuthenticator)->authenticate($username, $password);

        $this->assertNotNull($data, 'connexion refusée : vérifier hôte, certificat, base DN et mot de passe');
        $this->assertSame($username, $data['username']);
        $this->assertSame(User::ROLE_COMMERCIAL, $data['role']);
        $this->assertNotEmpty($data['name']); // displayName lu dans l'AD
    }

    public function test_manager_gets_manager_role(): void
    {
        [$username, $password] = $this->account('LDAP_TEST_MANAGER');

        $this->assertSame(User::ROLE_MANAGER, (new LdapAuthenticator)->authenticate($username, $password)['role'] ?? null);
    }

    public function test_wrong_password_and_other_groups_are_refused(): void
    {
        [$commercial] = $this->account('LDAP_TEST_COMMERCIAL');
        [$other, $otherPassword] = $this->account('LDAP_TEST_OTHER');
        $ldap = new LdapAuthenticator;

        $this->assertNull($ldap->authenticate($commercial, 'mauvais-mot-de-passe'));
        $this->assertNull($ldap->authenticate($other, $otherPassword), 'un compte hors groupes ne doit pas entrer');
        $this->assertNull($ldap->authenticate('*', 'x')); // tentative d'injection LDAP
    }

    public function test_member_of_a_nested_group_is_a_commercial(): void
    {
        if (! getenv('LDAP_TEST_NESTED')) {
            $this->markTestSkipped('Pas de compte en groupe imbriqué (LDAP_TEST_NESTED).');
        }
        [$username, $password] = $this->account('LDAP_TEST_NESTED');

        $this->assertSame(User::ROLE_COMMERCIAL, (new LdapAuthenticator)->authenticate($username, $password)['role'] ?? null);
    }

    public function test_full_api_login_against_the_real_directory(): void
    {
        $this->app->bind(LdapAuthenticatorInterface::class, LdapAuthenticator::class); // le vrai AD
        [$username, $password] = $this->account('LDAP_TEST_COMMERCIAL');

        $this->postJson('/api/v1/login', ['username' => $username, 'password' => $password])
            ->assertOk()
            ->assertJsonPath('user.username', $username)
            ->assertJsonPath('user.role', User::ROLE_COMMERCIAL);

        $this->assertTrue(AuditLog::where('action', 'LOGIN')->exists());
    }
}
