# Plan de tests de sécurité – API CRM (Mission 2)

Périmètre : API Laravel (`routes/api.php`). Outil : PHPUnit via `php artisan test`. Base de test : SQLite en mémoire, annuaire AD simulé (aucun appel réseau).

| # | Exigence | Mesure en place | Tests automatisés (fichier → méthode) | Résultat attendu |
|---|----------|-----------------|----------------------------------------|------------------|
| 1 | Contrôle d'accès / IDOR | `ClientPolicy`, `AppointmentPolicy` (propriétaire uniquement) appelées via `Gate::authorize` et `FormRequest::authorize` ; listes filtrées sur `user_id` ; `exists(...)->where('user_id')` à la création de RDV | `IdorTest` (8 tests) : lecture/modification client, achats, RDV d'un autre commercial ; création de RDV sur client d'autrui ; listes | 403 (ou 422 pour la création), données inchangées |
| 2 | Validation serveur | `LoginRequest`, `UpdateClientRequest`, `StoreAppointmentRequest`, `UpdateAppointmentRequest` : liste blanche sur l'identifiant, `not_regex:/[<>]/` sur les textes, formats email/téléphone/date | `ValidationTest` (8 tests) : injection SQL/LDAP dans l'identifiant, XSS dans nom/société/sujet, email/téléphone invalides, date passée | 422 + erreurs ciblées ; payload valide accepté |
| 3 | Limitation de débit | `RateLimiter::for('login')` 5/min par IP+identifiant ; `RateLimiter::for('api')` 60/min par utilisateur | `ThrottlingTest` (2 tests) | 6e tentative de login → 429 + `Retry-After` ; 61e requête API → 429 |
| 4 | Journalisation d'audit | `AuditLogger` → table `audit_logs` (user, action, entité, IP, métadonnées) : `auth.login`, `auth.failed`, `auth.logout`, `client.updated`, `appointment.created/updated` | `AuditLogTest` (5 tests) | Entrées présentes ; mot de passe jamais journalisé ; aucune entrée si 403 |

Autres contrôles : accès sans jeton → 401 (`AuthTest`) ; utilisateur hors groupe AD « Commerciaux » refusé (`AuthTest`, `LdapAuthenticator::inRequiredGroup`) ; échappement des sorties Blade (`PortalTest::test_output_is_escaped_against_xss`).

## Exécution
```
./scripts/run-security-campaign.sh      # génère docs/rapport/*.log
php artisan test --coverage --min=60    # couverture API (pcov ou xdebug requis)
```
La couverture est calculée uniquement sur `app/Http/Controllers/Api`, `app/Http/Requests`, `app/Policies`, `app/Services` (voir `phpunit.xml`) ; vues Blade, seeders et migrations sont exclus.
