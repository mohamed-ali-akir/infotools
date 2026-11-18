<?php

namespace App\Services;

use App\Models\User;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Support\Str;

/** Authentifie un utilisateur sur l'AD puis crée / met à jour son compte local. */
class CommercialAuthService
{
    public function __construct(
        private LdapAuthenticatorInterface $ldap,
        private AuditLogger $audit,
    ) {}

    public function attempt(string $username, string $password): ?User
    {
        $data = $this->ldap->authenticate($username, $password);

        if (! $data) {
            // on trace l'identifiant tenté, jamais le mot de passe
            $this->audit->log('LOGIN_FAILED', changed: ['username' => $username]);

            return null;
        }

        // L'AD fait foi : nom, email et rôle sont resynchronisés à chaque connexion
        $user = User::firstOrNew(['username' => $data['username']]);
        $user->name = $data['name'];
        $user->email = $data['email'] ?? $data['username'].'@'.config('ldap.domain');
        $user->role = $data['role'] ?? User::ROLE_COMMERCIAL; // par défaut : le moins de droits
        if (! $user->exists) {
            $user->password = Str::random(40); // jamais utilisé : l'authentification passe par l'AD
        }
        $user->save();

        $this->audit->log('LOGIN', userId: $user->id);

        return $user;
    }
}
