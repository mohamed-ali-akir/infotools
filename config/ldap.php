<?php

return [
    // URI complète avec le port (ex. ldap://dc01.corp.local:389 ou ldaps://dc01.corp.local:636)
    'host' => env('LDAP_HOST', 'ldap://localhost:389'),
    'base_dn' => env('LDAP_BASE_DN', 'DC=corp,DC=local'),
    'domain' => env('LDAP_DOMAIN', 'corp.local'),
    'required_group' => env('LDAP_REQUIRED_GROUP', 'Commerciaux'),
    'use_tls' => (bool) env('LDAP_TLS', false),
    // DEV uniquement : annuaire simulé (alice.martin / bob.durand, mot de passe "password")
    'fake' => (bool) env('LDAP_FAKE', false),
];
