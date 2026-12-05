<?php

namespace App\Services\Ldap;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Annuaire simulé de la DÉMO hébergée (DEMO_MODE=true, voir AppServiceProvider et docs/DEPLOIEMENT_DEMO.md).
 *
 * Différence avec FakeLdapAuthenticator : ici, chaque compte a son propre mot de passe ALÉATOIRE, haché en
 * base par DemoSeeder et affiché une seule fois dans la console du seed. Rien n'est écrit en dur ni journalisé.
 * Seuls les comptes listés dans ACCOUNTS peuvent se connecter : un autre utilisateur présent en base est refusé.
 * Le rôle renvoyé est celui de l'application (responsable ou commercial), comme le ferait l'AD.
 */
class DemoLdapAuthenticator implements LdapAuthenticatorInterface
{
    public const DOMAIN = 'demo.infotools.local';

    public const ACCOUNTS = [
        'demo.responsable' => ['name' => 'Camille Démo', 'role' => User::ROLE_MANAGER],
        'demo.commercial1' => ['name' => 'Alex Démo', 'role' => User::ROLE_COMMERCIAL],
        'demo.commercial2' => ['name' => 'Sam Démo', 'role' => User::ROLE_COMMERCIAL],
    ];

    public function authenticate(string $username, string $password): ?array
    {
        $account = self::ACCOUNTS[$username] ?? null;
        $user = $account ? User::firstWhere('username', $username) : null;

        if (! $user) {
            Hash::make($password); // même durée de calcul qu'un compte existant : l'écart ne révèle pas les identifiants valides

            return null;
        }

        if (! Hash::check($password, $user->password)) {
            return null;
        }

        return ['username' => $username, 'email' => $username.'@'.self::DOMAIN] + $account;
    }
}
