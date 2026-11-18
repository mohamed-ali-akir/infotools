<?php

namespace App\Services\Ldap;

use App\Models\User;

/** Annuaire simulé pour le développement et les tests. Ne jamais activer en production. */
class FakeLdapAuthenticator implements LdapAuthenticatorInterface
{
    public const USERS = [
        'claire.leroy' => ['name' => 'Claire Leroy', 'role' => User::ROLE_MANAGER],
        'alice.martin' => ['name' => 'Alice Martin', 'role' => User::ROLE_COMMERCIAL],
        'bob.durand' => ['name' => 'Bob Durand', 'role' => User::ROLE_COMMERCIAL],
        'david.moreau' => ['name' => 'David Moreau', 'role' => User::ROLE_COMMERCIAL],
    ];

    public function authenticate(string $username, string $password): ?array
    {
        if ($password !== 'password' || ! isset(self::USERS[$username])) {
            return null;
        }

        return ['username' => $username, 'email' => $username.'@corp.local'] + self::USERS[$username];
    }
}
