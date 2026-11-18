<?php

namespace App\Services\Ldap;

use App\Models\User;

/** Authentification réelle sur l'Active Directory (extension PHP ldap). */
class LdapAuthenticator implements LdapAuthenticatorInterface
{
    public function authenticate(string $username, string $password): ?array
    {
        // Un mot de passe vide = bind anonyme côté LDAP : à refuser explicitement.
        if ($username === '' || $password === '') {
            return null;
        }

        $conn = @ldap_connect(config('ldap.host'));
        if (! $conn) {
            return null;
        }

        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 5);

        // TLS demandé mais impossible : on refuse plutôt que d'envoyer le mot de passe en clair
        if (config('ldap.use_tls') && ! @ldap_start_tls($conn)) {
            return null;
        }

        // Bind avec le compte de l'utilisateur (UPN) : valide le mot de passe auprès de l'AD
        if (! @ldap_bind($conn, $username.'@'.config('ldap.domain'), $password)) {
            return null;
        }

        $filter = '(sAMAccountName='.ldap_escape($username, '', LDAP_ESCAPE_FILTER).')';
        $search = @ldap_search($conn, config('ldap.base_dn'), $filter, ['displayName', 'mail', 'memberOf', 'sAMAccountName']);
        $entries = $search ? ldap_get_entries($conn, $search) : ['count' => 0];
        ldap_unbind($conn);

        if ($entries['count'] !== 1) {
            return null;
        }

        $entry = $entries[0];
        $role = self::roleFromGroups($entry['memberof'] ?? []);
        if (! $role) {
            return null;
        }

        return [
            'username' => $entry['samaccountname'][0] ?? $username,
            'name' => $entry['displayname'][0] ?? $username,
            'email' => $entry['mail'][0] ?? null,
            'role' => $role,
        ];
    }

    /**
     * Déduit le rôle CRM à partir des DN de groupes (attribut memberOf).
     * Le groupe responsable l'emporte sur le groupe commercial.
     */
    public static function roleFromGroups(array $memberOf): ?string
    {
        $groups = [];
        foreach ($memberOf as $key => $dn) {
            if ($key !== 'count' && preg_match('/^CN=([^,]+),/i', $dn, $m)) {
                $groups[] = mb_strtolower($m[1]);
            }
        }

        return match (true) {
            in_array(mb_strtolower(config('ldap.manager_group')), $groups, true) => User::ROLE_MANAGER,
            in_array(mb_strtolower(config('ldap.commercial_group')), $groups, true) => User::ROLE_COMMERCIAL,
            default => null,
        };
    }
}
