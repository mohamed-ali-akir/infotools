# Rapport d'exécution – campagne de tests de sécurité

## Pré-validation (18/11/2026)

Exécution complète de la suite : **74 tests, 335 assertions, 0 échec.**
**Couverture du périmètre API : 100 %** (exigence : ≥ 60 %).
Environnement de pré-validation : Laravel 13, PHP 8.3, PHPUnit 12, pcov, SQLite en mémoire.
Preuves : dossier [`rapport/`](rapport/) (logs + rapport HTML `rapport/couverture/index.html`).

| Contrôle | Classe de tests | Tests | Passés | Échecs |
|----------|-----------------|------:|-------:|-------:|
| IDOR / contrôle d'accès | `IdorTest` | 10 | 10 | 0 |
| Accès du responsable | `ManagerAccessTest` | 5 | 5 | 0 |
| Validation (422, injections, XSS) | `ValidationTest` | 8 | 8 | 0 |
| Limitation de débit (429) | `ThrottlingTest` | 2 | 2 | 0 |
| Journalisation d'audit | `AuditLogTest` | 9 | 9 | 0 |
| Requêtes d'analyse + export | `AuditQueriesTest` | 3 | 3 | 0 |
| Authentification AD | `AuthTest`, `CommercialAuthServiceTest`, `LdapRoleTest` | 13 | 13 | 0 |
| CRUD API | `ClientAppointmentCrudTest`, `ProductApiTest` | 8 | 8 | 0 |
| Portail web | `PortalTest`, `PortalCrudTest` | 14 | 14 | 0 |
| Policies (unitaires) | `PoliciesTest` | 2 | 2 | 0 |

## Exécution finale (à compléter sur le poste de développement)

```bash
./scripts/run-security-campaign.sh
```

- Date / environnement : `docs/rapport/environnement.txt`
- Logs : `docs/rapport/campagne-securite.log`, `tous-les-tests.log`, `couverture.log`, `routes-api.log`
- Couverture API : 100 % en pré-validation (capture de `docs/rapport/couverture/index.html`)
- Captures à joindre : réponse 403 (IDOR), 422 (validation), 429 (throttling), extrait de `audit_logs`, résultat des 2 requêtes d'analyse.

## Anomalies constatées / corrections
- Conflit de noms de routes entre l'API (`apiResource`) et le portail (`clients.index`…) : la redirection du portail pointait vers `/api/clients`. Corrigé en nommant les routes API `api.*` (détecté par `PortalCrudTest`).
