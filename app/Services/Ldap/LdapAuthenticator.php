<?php

namespace App\Services\Ldap;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Authentification réelle sur l'Active Directory, avec l'extension PHP « ldap ».
 * Paramètres lus dans config/ldap.php (eux-mêmes lus dans le fichier .env).
 *
 * Étapes : connexion au contrôleur de domaine → bind (vérification du mot de passe)
 * → recherche de l'utilisateur → lecture de ses groupes → rôle CRM.
 */
class LdapAuthenticator implements LdapAuthenticatorInterface
{
    public function authenticate(string $username, string $password): ?array
    {
        // Un mot de passe vide = bind anonyme côté LDAP (accepté par l'AD !) : à refuser explicitement.
        if ($username === '' || $password === '') {
            return null;
        }

        // Le mot de passe part vers le contrôleur de domaine : hors poste de développement (APP_ENV=local),
        // on exige un canal chiffré (ldaps:// ou STARTTLS) au lieu d'envoyer le mot de passe en clair.
        if (! self::isEncrypted() && ! app()->isLocal()) {
            Log::error('LDAP : connexion non chiffrée refusée. Utiliser LDAP_HOST=ldaps://...:636 ou LDAP_TLS=true.');

            return null;
        }

        // Autorité de certification interne : à déclarer AVANT la connexion (option globale, d'où null)
        if (config('ldap.ca_cert')) {
            ldap_set_option(null, LDAP_OPT_X_TLS_CACERTFILE, config('ldap.ca_cert'));
        }

        // Le @ devant une fonction masque ses avertissements PHP : on teste le résultat nous-mêmes.
        $conn = @ldap_connect(config('ldap.host'));
        if (! $conn) {
            return null;
        }

        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3); // LDAP v3, exigé par l'AD
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);        // recommandé avec l'AD
        ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 5);  // pas plus de 5 s si le serveur ne répond pas

        // TLS demandé mais impossible : on refuse plutôt que d'envoyer le mot de passe en clair
        if (config('ldap.use_tls') && ! @ldap_start_tls($conn)) {
            @ldap_unbind($conn); // on ferme la connexion dans tous les cas

            return null;
        }

        // Bind avec le compte de l'utilisateur (format UPN : alice.martin@corp.local).
        // Si le mot de passe est faux, l'AD refuse et ldap_bind renvoie false.
        if (! @ldap_bind($conn, $username.'@'.config('ldap.domain'), $password)) {
            @ldap_unbind($conn);

            return null;
        }

        // Recherche de la fiche de l'utilisateur. ldap_escape protège contre l'injection LDAP
        // (caractères spéciaux comme * ( ) dans l'identifiant).
        $filter = '(sAMAccountName='.ldap_escape($username, '', LDAP_ESCAPE_FILTER).')';
        $search = @ldap_search($conn, config('ldap.base_dn'), $filter, ['displayName', 'mail', 'memberOf', 'sAMAccountName']);
        $entries = $search ? ldap_get_entries($conn, $search) : ['count' => 0];

        if ($entries['count'] !== 1) {
            ldap_unbind($conn);

            return null;
        }

        // Les attributs LDAP arrivent en minuscules et sous forme de tableaux : [0] = 1re valeur
        $entry = $entries[0];
        // Groupes directs ET imbriqués (ex. « Équipe Lyon » membre de « Commerciaux ») ;
        // si l'annuaire ne sait pas faire la recherche récursive, on garde memberOf (groupes directs).
        $groups = $this->nestedGroups($conn, $entry['dn']) ?: ($entry['memberof'] ?? []);
        ldap_unbind($conn);

        $role = self::roleFromGroups($groups);
        if (! $role) {
            return null; // l'utilisateur existe mais n'est ni commercial ni responsable
        }

        return [
            'username' => $entry['samaccountname'][0] ?? $username,
            'name' => $entry['displayname'][0] ?? $username,
            'email' => $entry['mail'][0] ?? null,
            'role' => $role,
        ];
    }

    /**
     * Vrai si la connexion configurée est chiffrée : URI en ldaps:// (port 636) ou STARTTLS (LDAP_TLS=true).
     * Méthode « static » et sans réseau : testée seule (tests/Unit/LdapTlsTest.php).
     */
    public static function isEncrypted(): bool
    {
        return str_starts_with(strtolower((string) config('ldap.host')), 'ldaps://') || (bool) config('ldap.use_tls');
    }

    /**
     * DN de tous les groupes dont l'utilisateur est membre, directement ou via des sous-groupes.
     * Utilise la règle Active Directory LDAP_MATCHING_RULE_IN_CHAIN (OID 1.2.840.113556.1.4.1941),
     * qui parcourt les groupes imbriqués côté serveur, en une seule requête.
     *
     * @return list<string> liste vide si la recherche échoue
     */
    private function nestedGroups($conn, string $userDn): array
    {
        $filter = '(&(objectClass=group)(member:1.2.840.113556.1.4.1941:='.ldap_escape($userDn, '', LDAP_ESCAPE_FILTER).'))';
        $search = @ldap_search($conn, config('ldap.base_dn'), $filter, ['cn']);
        if (! $search) {
            return [];
        }

        $entries = ldap_get_entries($conn, $search);
        $dns = [];
        for ($i = 0; $i < $entries['count']; $i++) {
            $dns[] = $entries[$i]['dn'];
        }

        return $dns;
    }

    /**
     * Déduit le rôle CRM à partir des DN de groupes (attribut memberOf).
     * Exemple de DN : « CN=Commerciaux,OU=Groupes,DC=corp,DC=local » → groupe « commerciaux ».
     * Le groupe responsable l'emporte sur le groupe commercial.
     * Le groupe configuré peut être un simple nom (CN, comparé au CN de chaque groupe) ou un DN
     * complet (« CN=Commerciaux,OU=Groupes,DC=corp,DC=local ») : dans ce cas, un groupe du même nom
     * créé dans une autre OU ne donne aucun droit.
     * Méthode « static » et sans réseau : elle peut être testée seule (tests/Unit/LdapRoleTest.php).
     */
    public static function roleFromGroups(array $memberOf): ?string
    {
        $cns = [];
        $dns = [];
        foreach ($memberOf as $key => $dn) {
            // l'extension ldap ajoute une clé 'count' qu'on ignore ; on extrait le CN de chaque DN
            if ($key !== 'count' && preg_match('/^CN=([^,]+),/i', $dn, $m)) {
                $cns[] = mb_strtolower($m[1]);
                $dns[] = self::normalizeDn($dn);
            }
        }

        // un « = » dans la configuration = DN complet ; sinon nom du groupe seul
        $isMember = fn (string $group) => str_contains($group, '=')
            ? in_array(self::normalizeDn($group), $dns, true)
            : in_array(mb_strtolower($group), $cns, true);

        // match(true) = enchaînement de conditions : la 1re vraie gagne
        return match (true) {
            $isMember((string) config('ldap.manager_group')) => User::ROLE_MANAGER,
            $isMember((string) config('ldap.commercial_group')) => User::ROLE_COMMERCIAL,
            default => null,
        };
    }

    /** DN en minuscules, sans espaces autour des virgules : « CN=A, OU=B » et « cn=a,ou=b » sont égaux. */
    private static function normalizeDn(string $dn): string
    {
        return mb_strtolower(preg_replace('/\s*,\s*/', ',', trim($dn)));
    }
}
