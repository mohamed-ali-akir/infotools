<?php

namespace App\Services\Ldap;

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
        if (config('ldap.use_tls')) {
            @ldap_start_tls($conn);
        }

        if (! @ldap_bind($conn, $username.'@'.config('ldap.domain'), $password)) {
            return null;
        }

        $filter = '(sAMAccountName='.ldap_escape($username, '', LDAP_ESCAPE_FILTER).')';
        $search = @ldap_search($conn, config('ldap.base_dn'), $filter, ['displayName', 'mail', 'memberOf', 'sAMAccountName']);
        if (! $search) {
            return null;
        }

        $entries = ldap_get_entries($conn, $search);
        if (($entries['count'] ?? 0) !== 1) {
            return null;
        }

        $entry = $entries[0];
        if (! $this->inRequiredGroup($entry['memberof'] ?? [])) {
            return null;
        }

        return [
            'username' => $entry['samaccountname'][0] ?? $username,
            'name' => $entry['displayname'][0] ?? $username,
            'email' => $entry['mail'][0] ?? null,
        ];
    }

    private function inRequiredGroup(array $memberOf): bool
    {
        $group = preg_quote(config('ldap.required_group'), '/');
        foreach ($memberOf as $key => $dn) {
            if ($key !== 'count' && preg_match('/^CN='.$group.',/i', $dn)) {
                return true;
            }
        }

        return false;
    }
}
