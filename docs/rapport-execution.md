# Rapport d'exécution : campagne de tests de sécurité (Mission 2)

Ce rapport rassemble les résultats de la campagne définie dans le [plan de tests de sécurité](plan-tests-securite.md). Toutes les preuves (logs) se trouvent dans le dossier [`rapport/`](rapport/).

## 1. Synthèse

| Exigence du cahier des charges | Résultat | Preuve |
|---|---|---|
| Tests unitaires ≥ 60 % sur le périmètre API | ✅ **100 %** (contrôleurs API, ressources, middleware, FormRequests, Policies, services) | [`rapport/ci-sqlite-pest.log`](rapport/ci-sqlite-pest.log), [`rapport/couverture.log`](rapport/couverture.log), `rapport/couverture/index.html`, [capture](rapport/capture-couverture.png) |
| 1. Contrôle d'accès / IDOR | ✅ 403 sur toute ressource d'un autre commercial, données inchangées, **tentative journalisée** | [`rapport/preuves-http.log`](rapport/preuves-http.log) § 1 et 5, `IdorTest` |
| 2. Validation serveur (422, injection, XSS) | ✅ 422 avec messages en français | `preuves-http.log` § 2, `ValidationTest` |
| 3. Limitation de débit | ✅ 6e connexion en une minute → 429 + `Retry-After: 60` | `preuves-http.log` § 4, `ThrottlingTest` |
| 4. Journalisation | ✅ INSERT/UPDATE/DELETE, connexions et accès refusés tracés, avec les champs minimum `user_id`, `table_name`, `row_id`, `action`, `changed`, `timestamp` | `preuves-http.log` § 5 et 6, `AuditLogTest` |
| ≥ 3 tests automatisés (IDOR, validation, throttling) | ✅ 24 tests dédiés (10 IDOR, 10 validation, 4 throttling), **139 au total** | [`rapport/tous-les-tests.log`](rapport/tous-les-tests.log) |
| Authentification par l'Active Directory | ✅ prouvée sur un AD réel (LDAPS, STARTTLS, groupes imbriqués) | [`rapport/test-ad-reel.log`](rapport/test-ad-reel.log) |
| Requêtes d'analyse de l'audit + export | ✅ 3 requêtes (dont détection d'IDOR), SQLite et MySQL | `preuves-http.log` § 6, `AuditQueriesTest` |

**Anomalies ouvertes : aucune.** Les anomalies trouvées et corrigées pendant la campagne sont au point 6.

## 2. Environnements d'exécution

Campagne du **09/12/2026**, sur le commit `2d967d2`.

| Exécution | Environnement | Résultat | Preuve |
|---|---|---|---|
| Intégration continue GitHub Actions (**référence**), run `48302164017` | PHP 8.4.28, **Pest 5.3.7**, SQLite + pcov | 133 ✅, 6 ignorés, 0 échec, **couverture 100,0 %** | [`ci-sqlite-pest.log`](rapport/ci-sqlite-pest.log) |
| Intégration continue GitHub Actions, même run | PHP 8.4.28, Pest 5.3.7, **MySQL 8.0.46** | 134 ✅, 5 ignorés, 0 échec (dont les vues SQL partagées) | [`ci-mysql-pest.log`](rapport/ci-mysql-pest.log) |
| Intégration continue, job `mysql-dump`, même run | MySQL 8.0.46 | scripts SQL régénérés et réimportés dans une base vide ✅ | onglet Actions de GitHub |
| Pré-validation locale (`run-security-campaign.sh`) | PHP 8.3.6, PHPUnit 12.5, pcov ; SQLite et MariaDB 10.11 | 133 ✅ (SQLite) / 134 ✅ (MariaDB), 0 échec, couverture 100 % | [`tous-les-tests.log`](rapport/tous-les-tests.log), [`couverture.log`](rapport/couverture.log), [`campagne-securite.log`](rapport/campagne-securite.log), [`environnement.txt`](rapport/environnement.txt) |
| Test d'intégration AD | Samba AD DC (`corp.local`), LDAPS 636 et STARTTLS 389 | 5 tests ✅ dans chaque mode | [`test-ad-reel.log`](rapport/test-ad-reel.log) |
| Échanges HTTP réels | `php artisan serve` (`APP_DEBUG=false`) + `curl`, jeu d'essai | toutes les réponses conformes | [`preuves-http.log`](rapport/preuves-http.log) |

**Répartition des 139 tests :**
- 133 s'exécutent partout ;
- 1 est propre à MySQL (`SharedSchemaTest`) ;
- 5 demandent un AD réel (`LdapIntegrationTest`, activé par les variables `LDAP_TEST_*`).

Les tests qui ne peuvent pas tourner dans un environnement y sont **ignorés**, et non comptés comme réussis. La campagne de sécurité (`campagne-securite.log`) regroupe 77 de ces tests : IDOR, accès du responsable, validation, limitation de débit, journalisation, requêtes d'analyse, erreurs de l'API, en-têtes de sécurité, garde-fous de l'annuaire, protection du portail et entrées en tableau.

## 3. Résultats par classe de tests

| Contrôle | Classe de tests | Tests | Échecs |
|---|---|---:|---:|
| IDOR / contrôle d'accès | `IdorTest` | 10 | 0 |
| Accès du responsable | `ManagerAccessTest` | 8 | 0 |
| Validation (422, injections, XSS) | `ValidationTest` | 10 | 0 |
| Limitation de débit (429) | `ThrottlingTest` | 4 | 0 |
| Journalisation (dont ACCESS_DENIED et les 6 champs minimum) | `AuditLogTest` | 11 | 0 |
| Requêtes d'analyse, export CSV, `audit:analyse` | `AuditQueriesTest` | 7 | 0 |
| En-têtes de sécurité HTTP (CSP, HSTS…) | `SecurityHeadersTest` | 3 | 0 |
| Erreurs de l'API en français | `ApiErrorsTest` | 3 | 0 |
| Format des réponses de l'API | `ApiResourcesTest` | 3 | 0 |
| Champs envoyés en tableau (pas d'erreur 500) | `ArrayInputTest` | 5 | 0 |
| Authentification (annuaire simulé, groupes, expiration des jetons) | `AuthTest`, `CommercialAuthServiceTest`, `LdapRoleTest` | 16 | 0 |
| Chiffrement obligatoire vers l'AD, annuaire simulé interdit hors poste local | `LdapTlsTest` | 6 | 0 |
| Authentification sur AD réel (dont groupes imbriqués) | `LdapIntegrationTest` | 5 | 0 |
| Vues SQL partagées avec l'application C# | `SharedSchemaTest` | 1 | 0 |
| CRUD API, recherche, historique | `ClientAppointmentCrudTest`, `ProductApiTest`, `SearchAndHistoryTest` | 16 | 0 |
| Portail web (dont CSRF 419) | `PortalTest`, `PortalCrudTest`, `PortalProtectionTest` | 20 | 0 |
| Policies (unitaires) | `PoliciesTest` | 2 | 0 |
| Démo hébergée (`DEMO_MODE`) | `DemoSeederTest` | 8 | 0 |
| Retour arrière des migrations | `MigrationRollbackTest` | 1 | 0 |
| **Total** | | **139** | **0** |

## 4. Extraits des preuves HTTP

Source : [`rapport/preuves-http.log`](rapport/preuves-http.log), produit par `./scripts/preuves-securite.sh`. L'attaquante est `alice.martin` (commerciale) ; la cible, les données de `bob.durand`.

**IDOR**, lecture du client d'un autre commercial :

```
> GET /clients/8
< HTTP/1.1 403 Forbidden
< {"message":"Action non autorisée."}
```

La modification, la suppression, la lecture des achats et la modification d'un RDV de Bob donnent toutes **403**. Créer un RDV sur le client de Bob donne **422**. En base, le client de Bob n'a pas changé, et chaque tentative est **enregistrée** :

```
Tentatives refusées d'alice.martin enregistrées (ACCESS_DENIED) :
… | clients#8 | {"ability":"view"}
… | clients#8 | {"ability":"update"}
… | clients#8 | {"ability":"delete"}
… | appointments#13 | {"ability":"update"}
```

**Validation** (XSS, email invalide, statut inconnu) :

```
> POST /clients   {"name":"<script>alert(1)</script>","email":"pas-un-email","status":"vip"}
< HTTP/1.1 422 Unprocessable Content
< {"message":"Le champ nom contient des caractères interdits (< ou >). (et 2 autres erreurs)", "errors":{...}}
```

Sont aussi refusés avec un code 422 : un téléphone `abc; DROP TABLE clients`, un RDV dans le passé, une injection LDAP `*)(uid=*))(|(uid=*` et une injection SQL `' OR 1=1 --` dans l'identifiant.

**Limitation de débit** : les essais 1 à 5 donnent 401, puis :

```
Essai 6
< HTTP/1.1 429 Too Many Requests
< Retry-After: 60
< {"message":"Trop de requêtes : réessayez dans une minute."}
```

**Requêtes d'analyse** (`php artisan audit:analyse`) :

```
1) RDV modifiés plus de 2 fois dans la même semaine  → 1 RDV, 3 modifications
2) Suppressions par utilisateur                      → Bob Durand : 2
3) Tentatives d'accès refusées par utilisateur       → Alice Martin : 5, Bob Durand : 2
```

## 5. Test sur un Active Directory réel

Un contrôleur de domaine **Samba AD** a été monté avec `scripts/samba-ad-test.sh` :
- groupes `Commerciaux`, `Responsables` et `Developpeurs` ;
- sous-groupe `Equipe Lyon`, membre de `Commerciaux`.

| Cas | LDAPS (636) | STARTTLS (389) |
|---|---|---|
| Commercial authentifié, nom et email lus dans l'AD | ✅ | ✅ |
| Responsable : rôle `responsable` | ✅ | ✅ |
| Membre d'un **groupe imbriqué** reconnu comme commercial | ✅ | ✅ |
| Mauvais mot de passe, compte hors groupes, injection `*` | refusés ✅ | refusés ✅ |
| Connexion complète via l'API + audit `LOGIN` | ✅ | ✅ |
| `ldap://` sans chiffrement | refusé par l'AD (« Transport encryption required »), comportement attendu | — |

Portail en mode AD réel (`LDAP_FAKE=false`) : le mot de passe de test est refusé, le vrai mot de passe AD donne accès (capture [`images/20-connexion-ad-reel.png`](images/20-connexion-ad-reel.png)), et un compte hors groupes est refusé.

**Sur l'AD du lycée :**

```bash
LDAP_TEST_HOST=ldaps://<dc>:636 LDAP_TEST_BASE_DN="DC=..." LDAP_TEST_DOMAIN=... LDAP_TEST_CA_CERT=<ca.pem> LDAP_TEST_COMMERCIAL='login:mdp' LDAP_TEST_MANAGER='login:mdp' LDAP_TEST_OTHER='login:mdp' php artisan test --filter=LdapIntegrationTest
```

## 6. Anomalies constatées et corrections

| # | Anomalie | Détectée par | Correction |
|---|---|---|---|
| 1 | Routes API et portail de même nom : la redirection du portail partait vers `/api/clients` | `PortalCrudTest` | routes API nommées `api.*` |
| 2 | Connexion impossible à un AD dont le certificat est signé par une autorité interne | test sur Samba AD | option `LDAP_CA_CERT` |
| 3 | Membres de sous-groupes AD refusés | test sur Samba AD | recherche récursive des groupes (`LDAP_MATCHING_RULE_IN_CHAIN`) |
| 4 | Sous MySQL 8, le JSON natif réordonne les clés : un test comparait l'ordre | intégration continue (MySQL 8) | comparaison du contenu seulement |
| 5 | Le jeu d'essai déplaçait parfois un RDV à son heure actuelle : aucune trace | `AuditQueriesTest` | heures de déplacement distinctes |
| 6 | Pages et messages d'erreur en anglais | revue des captures | pages `errors/*`, `lang/fr`, messages JSON de l'API |
| 7 | JavaScript intégré au HTML, incompatible avec une politique CSP stricte | revue de sécurité | `public/js/confirm.js`, CSP `script-src 'self'` vérifiée dans un navigateur |

## 7. Rejouer la campagne

```bash
./scripts/run-security-campaign.sh
```

```bash
php artisan migrate:fresh --seed && php artisan serve
```

```bash
./scripts/preuves-securite.sh
```

La première commande lance les tests, la couverture et la liste des routes, et produit `docs/rapport/*.log`. Les deux suivantes, dans deux terminaux, lancent l'application avec le jeu d'essai puis rejouent les attaques pour produire `docs/rapport/preuves-http.log`.
