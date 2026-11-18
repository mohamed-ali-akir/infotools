<?php

namespace App\Services\Ldap;

interface LdapAuthenticatorInterface
{
    /**
     * @return array{username:string,name:string,email:?string,role:string}|null
     *                                                                           null si identifiants invalides OU utilisateur hors des groupes autorisés.
     *                                                                           role : User::ROLE_COMMERCIAL ou User::ROLE_MANAGER.
     */
    public function authenticate(string $username, string $password): ?array;
}
