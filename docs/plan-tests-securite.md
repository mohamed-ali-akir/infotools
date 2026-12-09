# Plan de tests de sécurité – API CRM (Mission 2)

Périmètre : API Laravel (`routes/api.php`, préfixe `/api/v1`) et portail web. Outils : `php artisan test` (tests automatisés) et `scripts/preuves-securite.sh` (attaques rejouées contre l'application lancée).
Base de test : SQLite en mémoire, annuaire AD simulé (aucun appel réseau).

| # | Exigence | Mesure en place | Tests automatisés (fichier) | Résultat attendu |
|---|----------|-----------------|-----------------------------|------------------|
| 1 | Contrôle d'accès / IDOR | `ClientPolicy`, `AppointmentPolicy` (propriétaire uniquement, `before()` = accès total du responsable) appelées via `Gate::authorize` et `FormRequest::authorize` ; listes filtrées par le scope `visibleTo()` ; `exists(...)->where('user_id')` sur le client d'un RDV ; `user_id` interdit (`missing`, même vide) à un commercial lors de la création d'un client | `IdorTest` (10), `ManagerAccessTest` (8), `PortalCrudTest`, `PoliciesTest` | 403 (ou 422 sur un identifiant étranger), données inchangées ; le responsable accède à tout |
| 2 | Validation serveur | `LoginRequest`, `StoreClientRequest`, `UpdateClientRequest`, `StoreAppointmentRequest`, `UpdateAppointmentRequest` : liste blanche sur l'identifiant, `not_regex:/[<>]/` sur les textes, formats email / téléphone / date / statut | `ValidationTest` (10), `ClientAppointmentCrudTest`, `ApiErrorsTest` | 422 + erreurs ciblées ; payload valide accepté ; sorties Blade échappées |
| 3 | Limitation de débit | `RateLimiter::for('login')` 5/min par IP + identifiant et 20/min par IP ; `RateLimiter::for('api')` 60/min par utilisateur ; `RateLimiter::for('web')` 120 pages/min sur le portail | `ThrottlingTest` (4) | 6e tentative de connexion → 429 + `Retry-After` ; 61e requête API → 429 |
| 4 | Journalisation d'audit | Trait `Auditable` sur `Client`, `Appointment`, `Product`, `Purchase` → `audit_logs` (`user_id`, `table_name`, `row_id`, `action`, `changed` avant/après, `timestamp` (copie calculée de `created_at`), `ip`) ; connexions `LOGIN` / `LOGIN_FAILED` / `LOGOUT` ; journal en lecture seule | `AuditLogTest` (11, dont ACCESS_DENIED et présence des 6 champs minimum), `AuditQueriesTest` (7) | INSERT/UPDATE/DELETE tracés avec le diff ; cascade tracée ; rien si 403 ; mot de passe jamais journalisé |

Autres contrôles :
- en-têtes de sécurité HTTP (CSP, X-Frame-Options, nosniff, HSTS) : `SecurityHeadersTest` ;
- tentatives d'accès refusées journalisées `ACCESS_DENIED` et repérées par la 3e requête d'analyse ;
- accès sans jeton → 401 (`AuthTest`, `ApiErrorsTest`) ;
- utilisateur hors des groupes AD autorisés refusé (`AuthTest`, `LdapRoleTest`, et `LdapIntegrationTest` sur un AD réel) ;
- connexion AD sans chiffrement refusée ; TLS demandé mais indisponible → connexion refusée (`LdapAuthenticator`).

Chaque push lance la suite sur GitHub Actions (PHP 8.4, Pest, SQLite avec couverture, et MySQL 8).
Résultats : [rapport d'exécution](rapport-execution.md).

## Exécution
```bash
./scripts/run-security-campaign.sh   # génère docs/rapport/*.log et le rapport de couverture HTML
composer test:coverage               # couverture seule, échoue sous 60 %
```
Périmètre de couverture et justification des exclusions : [couverture.md](couverture.md).
