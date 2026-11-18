<?php

namespace App\Services\Ldap;

/** Annuaire simulé pour le développement et les tests. Ne jamais activer en production. */
class FakeLdapAuthenticator implements LdapAuthenticatorInterface
{
    private const USERS = [
        'alice.martin' => ['name' => 'Alice Martin', 'email' => 'alice.martin@corp.local'],
        'bob.durand' => ['name' => 'Bob Durand', 'email' => 'bob.durand@corp.local'],
    ];

    public function authenticate(string $username, string $password): ?array
    {
        if ($password !== 'password' || ! isset(self::USERS[$username])) {
            return null;
        }

        return ['username' => $username] + self::USERS[$username];
    }
}
