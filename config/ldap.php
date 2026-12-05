<?php

/*
| Configuration Active Directory. Les valeurs viennent du fichier .env (env(...)) ;
| le 2e argument de env() est la valeur par défaut. Lecture dans le code : config('ldap.host').
| Après une modification du .env : php artisan config:clear
*/

return [
    // URI complète avec le port, chiffrée par défaut (LDAPS, port 636).
    // Hors APP_ENV=local, une connexion non chiffrée est refusée (ldap:// n'est accepté qu'avec LDAP_TLS=true).
    'host' => env('LDAP_HOST', 'ldaps://localhost:636'),
    'base_dn' => env('LDAP_BASE_DN', 'DC=corp,DC=local'),
    'domain' => env('LDAP_DOMAIN', 'corp.local'),
    // Groupes AD donnant accès au CRM : nom du CN, ou DN complet pour exiger une OU précise
    // (ex. CN=Commerciaux,OU=Groupes,DC=corp,DC=local). Tout autre utilisateur est refusé.
    'commercial_group' => env('LDAP_COMMERCIAL_GROUP', 'Commerciaux'),
    'manager_group' => env('LDAP_MANAGER_GROUP', 'Responsables'),
    // STARTTLS sur ldap:// ; si la négociation échoue, la connexion est refusée.
    // Un AD moderne REFUSE l'authentification sans chiffrement : utiliser ldaps:// ou LDAP_TLS=true.
    'use_tls' => (bool) env('LDAP_TLS', false),
    // Certificat (PEM) de l'autorité qui a signé le certificat du contrôleur de domaine,
    // nécessaire si elle n'est pas reconnue par le système (AD avec autorité interne).
    'ca_cert' => env('LDAP_CA_CERT'),
    // DEV uniquement : annuaire simulé (comptes dans FakeLdapAuthenticator, mot de passe "password")
    'fake' => (bool) env('LDAP_FAKE', false),
    // DÉMO hébergée uniquement : annuaire simulé dont les comptes (demo.*) sont en base, avec un mot de passe
    // aléatoire par compte (affiché une seule fois, au seed). Aucun vrai AD n'est interrogé. Jamais sur l'instance réelle.
    // Voir docs/DEPLOIEMENT_DEMO.md. Incompatible avec LDAP_FAKE.
    'demo' => (bool) env('DEMO_MODE', false),
];
