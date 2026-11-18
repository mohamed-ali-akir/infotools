<?php

namespace App\Services;

use App\Models\User;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Support\Str;

/**
 * Authentifie un utilisateur sur l'Active Directory, puis crée ou met à jour son compte local.
 * Utilisé à la fois par la connexion web (portail) et par la connexion API (mobile).
 */
class CommercialAuthService
{
    /**
     * INJECTION DE DÉPENDANCES : on ne fait jamais « new » nous-mêmes.
     * Laravel lit les types demandés dans le constructeur et fournit les objets.
     * Pour LdapAuthenticatorInterface, AppServiceProvider décide quelle classe donner :
     * le vrai AD (LdapAuthenticator) ou l'annuaire simulé (FakeLdapAuthenticator).
     *
     * « private LdapAuthenticatorInterface $ldap » dans le constructeur = déclaration
     * de la propriété + affectation en une ligne (syntaxe PHP 8).
     */
    public function __construct(
        private LdapAuthenticatorInterface $ldap,
        private AuditLogger $audit,
    ) {}

    /** @return User|null l'utilisateur connecté, ou null si l'AD refuse */
    public function attempt(string $username, string $password): ?User
    {
        $data = $this->ldap->authenticate($username, $password);

        if (! $data) {
            // on trace l'identifiant tenté, jamais le mot de passe
            // (« changed: » = argument nommé : on saute les paramètres du milieu)
            $this->audit->log('LOGIN_FAILED', changed: ['username' => $username]);

            return null;
        }

        // L'AD fait foi : nom, email et rôle sont resynchronisés à chaque connexion.
        // firstOrNew = cherche l'utilisateur par username, sinon prépare un nouvel objet (pas encore enregistré)
        $user = User::firstOrNew(['username' => $data['username']]);
        $user->name = $data['name'];
        $user->email = $data['email'] ?? $data['username'].'@'.config('ldap.domain');
        $user->role = $data['role'] ?? User::ROLE_COMMERCIAL; // par défaut : le moins de droits
        if (! $user->exists) {
            // La colonne password est obligatoire, mais le mot de passe n'est jamais
            // vérifié en local : on met une valeur aléatoire inutilisable.
            $user->password = Str::random(40);
        }
        $user->save(); // INSERT si nouveau, UPDATE sinon

        $this->audit->log('LOGIN', userId: $user->id);

        return $user;
    }
}
