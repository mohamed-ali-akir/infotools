<?php

namespace App\Services\Ldap;

/**
 * INTERFACE = un « contrat » : toute classe qui l'implémente DOIT avoir la méthode authenticate().
 *
 * Deux classes la respectent :
 *  - LdapAuthenticator     : interroge le vrai Active Directory (production) ;
 *  - FakeLdapAuthenticator : annuaire simulé (développement et tests, sans serveur AD).
 * Le reste de l'application ne connaît que l'interface : on change d'implémentation
 * avec une seule variable (LDAP_FAKE dans .env), sans toucher au code.
 */
interface LdapAuthenticatorInterface
{
    /**
     * Renvoie les infos de l'utilisateur, ou null si les identifiants sont invalides
     * OU si l'utilisateur n'est dans aucun groupe autorisé.
     * « role » vaut User::ROLE_COMMERCIAL ou User::ROLE_MANAGER.
     *
     * @return array{username:string,name:string,email:?string,role:string}|null
     */
    public function authenticate(string $username, string $password): ?array;
}
