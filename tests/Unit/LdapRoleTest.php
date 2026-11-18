<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Ldap\LdapAuthenticator;
use Tests\TestCase;

/** Déduction du rôle CRM à partir de l'attribut AD memberOf. */
class LdapRoleTest extends TestCase
{
    private function memberOf(string ...$cns): array
    {
        return ['count' => count($cns)] + array_map(fn ($cn) => "CN={$cn},OU=Groupes,DC=corp,DC=local", $cns);
    }

    public function test_commercial_group_gives_commercial_role(): void
    {
        $this->assertSame(User::ROLE_COMMERCIAL, LdapAuthenticator::roleFromGroups($this->memberOf('Utilisateurs', 'Commerciaux')));
    }

    public function test_manager_group_wins_and_is_case_insensitive(): void
    {
        $this->assertSame(User::ROLE_MANAGER, LdapAuthenticator::roleFromGroups($this->memberOf('commerciaux', 'RESPONSABLES')));
    }

    public function test_other_groups_are_refused(): void
    {
        $this->assertNull(LdapAuthenticator::roleFromGroups($this->memberOf('Developpeurs', 'Administrateurs')));
        $this->assertNull(LdapAuthenticator::roleFromGroups([]));
        // le nom du groupe doit être le CN exact, pas une sous-chaîne
        $this->assertNull(LdapAuthenticator::roleFromGroups($this->memberOf('Commerciaux-Anciens')));
    }

    public function test_group_names_come_from_configuration(): void
    {
        config(['ldap.manager_group' => 'GG_CRM_Managers']);

        $this->assertSame(User::ROLE_MANAGER, LdapAuthenticator::roleFromGroups($this->memberOf('GG_CRM_Managers')));
    }

    public function test_empty_credentials_are_refused_without_contacting_the_directory(): void
    {
        $ldap = new LdapAuthenticator;

        $this->assertNull($ldap->authenticate('alice', ''));
        $this->assertNull($ldap->authenticate('', 'x'));
    }
}
