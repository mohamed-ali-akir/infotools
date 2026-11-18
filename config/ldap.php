<?php

/*
| Configuration Active Directory. Les valeurs viennent du fichier .env (env(...)) ;
| le 2e argument de env() est la valeur par défaut. Lecture dans le code : config('ldap.host').
| Après une modification du .env : php artisan config:clear
*/

return [
    // URI complète avec le port. Recommandé en production : ldaps://dc01.corp.local:636
    'host' => env('LDAP_HOST', 'ldap://localhost:389'),
    'base_dn' => env('LDAP_BASE_DN', 'DC=corp,DC=local'),
    'domain' => env('LDAP_DOMAIN', 'corp.local'),
    // Groupes AD donnant accès au CRM (nom du CN). Tout autre utilisateur est refusé.
    'commercial_group' => env('LDAP_COMMERCIAL_GROUP', 'Commerciaux'),
    'manager_group' => env('LDAP_MANAGER_GROUP', 'Responsables'),
    // STARTTLS sur ldap:// ; si la négociation échoue, la connexion est refusée
    'use_tls' => (bool) env('LDAP_TLS', false),
    // DEV uniquement : annuaire simulé (comptes dans FakeLdapAuthenticator, mot de passe "password")
    'fake' => (bool) env('LDAP_FAKE', false),
];
