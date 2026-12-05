# Rapport d'exécution : campagne de tests de sécurité (Mission 2)

Ce rapport rassemble les résultats de la campagne définie dans le [plan de tests de sécurité](plan-tests-securite.md). Toutes les preuves (logs) se trouvent dans le dossier [`rapport/`](rapport/).

## 1. Synthèse

| Exigence du cahier des charges | Résultat | Preuve |
|---|---|---|
| Tests unitaires ≥ 60 % sur le périmètre API | ✅ **100 %** (contrôleurs API, ressources, middleware, FormRequests, Policies, services) | [`rapport/couverture.log`](rapport/couverture.log), `rapport/couverture/index.html`, intégration continue |
| 1. Contrôle d'accès / IDOR | ✅ 403 sur toute ressource d'un autre commercial, données inchangées, **tentative journalisée** | [`rapport/preuves-http.log`](rapport/preuves-http.log) § 1 et 5, `IdorTest` |
| 2. Validation serveur (422, injection, XSS) | ✅ 422 avec messages en français | `preuves-http.log` § 2, `ValidationTest` |
| 3. Limitation de débit | ✅ 6e connexion en une minute → 429 + `Retry-After: 60` | `preuves-http.log` § 4, `ThrottlingTest` |
| 4. Journalisation | ✅ INSERT/UPDATE/DELETE, connexions et accès refusés tracés | `preuves-http.log` § 5 et 6, `AuditLogTest` |
| ≥ 3 tests automatisés (IDOR, validation, throttling) | ✅ 20 tests dédiés (10 IDOR, 8 validation, 2 throttling), **94 au total** | [`rapport/tous-les-tests.log`](rapport/tous-les-tests.log) |
| Authentification par l'Active Directory | ✅ prouvée sur un AD réel (LDAPS, STARTTLS, groupes imbriqués) | [`rapport/test-ad-reel.log`](rapport/test-ad-reel.log) |
| Requêtes d'analyse de l'audit + export | ✅ 3 requêtes (dont détection d'IDOR), SQLite et MySQL | `preuves-http.log` § 6, `AuditQueriesTest` |

**Anomalies ouvertes : aucune.** Les anomalies trouvées et corrigées pendant la campagne sont au point 6.

## 2. Environnements d'exécution

| Exécution | Environnement | Résultat |
|---|---|---|
| Intégration continue GitHub Actions (référence) | PHP 8.4, **Pest**, SQLite + pcov | 88 tests ✅, **couverture 100,0 %** |
| Intégration continue GitHub Actions | PHP 8.4, Pest, **MySQL 8.0** | 89 tests ✅ (dont les vues SQL partagées) |
| Pré-validation locale | PHP 8.3, PHPUnit 12, SQLite et MariaDB 10.11, pcov | 88 ✅ (SQLite) / 89 ✅ (MariaDB), couverture 100 % |
| Test d'intégration AD | Samba 4.19 AD DC (`corp.local`), LDAPS 636 et STARTTLS 389 | 5 tests ✅ dans chaque mode |
| Échanges HTTP réels | `php artisan serve` (`APP_DEBUG=false`) + `curl`, jeu d'essai | toutes les réponses conformes |

> Les chiffres de cette section sont ceux de la campagne du 18/11/2026 (preuves dans `rapport/`). Depuis, la suite a grandi : voir le [README](../README.md#tests) pour le nombre actuel, mesuré par l'intégration continue.

**Répartition des 94 tests :**
- 88 s'exécutent partout ;
- 1 est propre à MySQL (`SharedSchemaTest`) ;
- 5 demandent un AD réel (`LdapIntegrationTest`, activé par les variables `LDAP_TEST_*`).

Les tests qui ne peuvent pas tourner dans un environnement y sont **ignorés**, et non comptés comme réussis.

## 3. Résultats par classe de tests

| Contrôle | Classe de tests | Tests | Échecs |
|---|---|---:|---:|
| IDOR / contrôle d'accès | `IdorTest` | 10 | 0 |
| Accès du responsable | `ManagerAccessTest` | 5 | 0 |
| Validation (422, injections, XSS) | `ValidationTest` | 8 | 0 |
| Limitation de débit (429) | `ThrottlingTest` | 2 | 0 |
| Journalisation (dont ACCESS_DENIED) | `AuditLogTest` | 9 | 0 |
| Requêtes d'analyse, export CSV, `audit:analyse` | `AuditQueriesTest` | 4 | 0 |
| En-têtes de sécurité HTTP (CSP, HSTS…) | `SecurityHeadersTest` | 2 | 0 |
| Erreurs de l'API en français | `ApiErrorsTest` | 3 | 0 |
| Format des réponses de l'API | `ApiResourcesTest` | 3 | 0 |
| Authentification (annuaire simulé, groupes, expiration des jetons) | `AuthTest`, `CommercialAuthServiceTest`, `LdapRoleTest` | 14 | 0 |
| Authentification sur AD réel (dont groupes imbriqués) | `LdapIntegrationTest` | 5 | 0 |
| Vues SQL partagées avec l'application C# | `SharedSchemaTest` | 1 | 0 |
| CRUD API, recherche, historique | `ClientAppointmentCrudTest`, `ProductApiTest`, `SearchAndHistoryTest` | 12 | 0 |
| Portail web | `PortalTest`, `PortalCrudTest` | 14 | 0 |
| Policies (unitaires) | `PoliciesTest` | 2 | 0 |
| **Total** | | **94** | **0** |

## 4. Extraits des preuves HTTP

Source : [`rapport/preuves-http.log`](rapport/preuves-http.log), produit par `./scripts/preuves-securite.sh`. L'attaquante est `alice.martin` (commerciale) ; la cible, les données de `bob.durand`.

**IDOR**, lecture du client d'un autre commercial :

```
> GET /clients/7
< HTTP/1.1 403 Forbidden
< {"message":"Action non autorisée."}
```

La modification, la suppression, la lecture des achats et la modification d'un RDV de Bob donnent toutes **403**. Créer un RDV sur le client de Bob donne **422**. En base, le client de Bob n'a pas changé, et chaque tentative est **enregistrée** :

```
Tentatives refusées d'alice.martin enregistrées (ACCESS_DENIED) :
… | clients#7 | {"ability":"view"}
… | clients#7 | {"ability":"update"}
… | clients#7 | {"ability":"delete"}
… | appointments#10 | {"ability":"update"}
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
