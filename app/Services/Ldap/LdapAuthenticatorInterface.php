<?php

namespace App\Services\Ldap;

interface LdapAuthenticatorInterface
{
    /**
     * @return array{username:string,name:string,email:?string}|null
     *         null si identifiants invalides OU utilisateur hors groupe commerciaux.
     */
    public function authenticate(string $username, string $password): ?array;
}
