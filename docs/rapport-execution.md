# Rapport d'exécution : campagne de tests de sécurité (Mission 2)

Ce rapport rassemble les résultats de la campagne définie dans le [plan de tests de sécurité](plan-tests-securite.md). Toutes les preuves (logs) se trouvent dans le dossier [`rapport/`](rapport/).

## 1. Synthèse

| Exigence du cahier des charges | Résultat | Preuve |
|---|---|---|
| Tests unitaires ≥ 60 % sur le périmètre API | ✅ **100 %** (contrôleurs API, ressources, FormRequests, Policies, services) | [`rapport/couverture.log`](rapport/couverture.log), rapport HTML `rapport/couverture/index.html`, intégration continue |
| 1. Contrôle d'accès / IDOR | ✅ 403 sur toute ressource d'un autre commercial, données inchangées | [`rapport/preuves-http.log`](rapport/preuves-http.log) § 1, `IdorTest` |
| 2. Validation serveur (422, injection, XSS) | ✅ 422 avec messages en français | `preuves-http.log` § 2, `ValidationTest` |
| 3. Limitation de débit | ✅ 6e connexion en une minute → 429 + `Retry-After: 60` | `preuves-http.log` § 4, `ThrottlingTest` |
| 4. Journalisation | ✅ INSERT/UPDATE/DELETE et connexions tracés ; aucune trace pour les actions refusées | `preuves-http.log` § 5 et 6, `AuditLogTest` |
| ≥ 3 tests automatisés (IDOR, validation, throttling) | ✅ 20 tests dédiés (10 IDOR, 8 validation, 2 throttling), 90 au total | [`rapport/tous-les-tests.log`](rapport/tous-les-tests.log) |
| Authentification par l'Active Directory | ✅ prouvée sur un AD réel (LDAPS et STARTTLS) | [`rapport/test-ad-reel.log`](rapport/test-ad-reel.log) |
| 2 requêtes d'analyse de l'audit + export | ✅ résultats attendus sur le jeu d'essai (SQLite et MySQL) | `preuves-http.log` § 6, `AuditQueriesTest` |

**Anomalies ouvertes : aucune.** Les anomalies trouvées et corrigées pendant la campagne sont listées au point 6.

## 2. Environnements d'exécution

| Exécution | Environnement | Résultat |
|---|---|---|
| Intégration continue GitHub Actions (référence) | PHP 8.4, **Pest**, SQLite + pcov | 86 tests ✅, 4 ignorés (AD), **couverture 100,0 %** |
| Intégration continue GitHub Actions | PHP 8.4, Pest, **MySQL 8.0** | 86 tests ✅ |
| Pré-validation locale | PHP 8.3, PHPUnit 12, SQLite / MariaDB 10.11, pcov | 86 tests ✅ sur les deux bases, couverture 100 % |
| Test d'intégration AD | Samba 4.19 AD DC (domaine `corp.local`), LDAPS 636 et STARTTLS 389 | 4 tests ✅ |
| Échanges HTTP réels | `php artisan serve` + `curl`, jeu d'essai, annuaire simulé | toutes les réponses conformes |

Les 4 tests « ignorés » sont ceux de l'AD réel (`LdapIntegrationTest`). Ils ne s'exécutent que si un annuaire est disponible (variables `LDAP_TEST_*`), voir le point 5.

Détail de l'environnement : [`rapport/environnement.txt`](rapport/environnement.txt). Historique de l'intégration continue : onglet **Actions** du dépôt GitHub.

## 3. Résultats par classe de tests

| Contrôle | Classe de tests | Tests | Échecs |
|---|---|---:|---:|
| IDOR / contrôle d'accès | `IdorTest` | 10 | 0 |
| Accès du responsable | `ManagerAccessTest` | 5 | 0 |
| Validation (422, injections, XSS) | `ValidationTest` | 8 | 0 |
| Limitation de débit (429) | `ThrottlingTest` | 2 | 0 |
| Journalisation d'audit | `AuditLogTest` | 9 | 0 |
| Requêtes d'analyse, export CSV, commande `audit:analyse` | `AuditQueriesTest` | 4 | 0 |
| Erreurs de l'API en français (401/403/404/422) | `ApiErrorsTest` | 3 | 0 |
| Format des réponses de l'API (ressources) | `ApiResourcesTest` | 3 | 0 |
| Authentification AD (annuaire simulé, règles de groupes, expiration des jetons) | `AuthTest`, `CommercialAuthServiceTest`, `LdapRoleTest` | 14 | 0 |
| Authentification sur AD réel | `LdapIntegrationTest` | 4 | 0 (exécuté sur Samba AD) |
| CRUD API, recherche, historique | `ClientAppointmentCrudTest`, `ProductApiTest`, `SearchAndHistoryTest` | 12 | 0 |
| Portail web | `PortalTest`, `PortalCrudTest` | 14 | 0 |
| Policies (unitaires) | `PoliciesTest` | 2 | 0 |
| **Total** | | **90** | **0** |

## 4. Extraits des preuves HTTP

Source : [`rapport/preuves-http.log`](rapport/preuves-http.log), produit par `./scripts/preuves-securite.sh`. L'attaquante est `alice.martin` (commerciale) ; la cible, les données de `bob.durand`.

**IDOR**, lecture du client d'un autre commercial :

```
> GET /clients/7
< HTTP/1.1 403 Forbidden
< {"message":"Action non autorisée."}
```

La modification (`PUT`), la suppression (`DELETE`), la lecture des achats et la modification d'un RDV de Bob donnent toutes **403**. Créer un RDV sur le client de Bob donne **422** (« Le client sélectionné est invalide »). En base, le nom du client de Bob n'a pas changé, et **aucune ligne d'audit** n'a été écrite pour ces tentatives.

**Validation** (XSS, email invalide, statut inconnu) :

```
> POST /clients   {"name":"<script>alert(1)</script>","email":"pas-un-email","status":"vip"}
< HTTP/1.1 422 Unprocessable Content
< {"message":"Le champ nom contient des caractères interdits (< ou >). (et 2 autres erreurs)", "errors":{...}}
```

Sont aussi refusés avec un code 422 : un téléphone `abc; DROP TABLE clients`, un RDV dans le passé, une injection LDAP `*)(uid=*))(|(uid=*` et une injection SQL `' OR 1=1 --` dans l'identifiant de connexion.

**Limitation de débit** : les essais 1 à 5 donnent 401 (`X-RateLimit-Remaining` passe de 4 à 0), puis :

```
Essai 6
< HTTP/1.1 429 Too Many Requests
< Retry-After: 60
< {"message":"Trop de requêtes : réessayez dans une minute."}
```

**Journalisation** : les 5 échecs de connexion sont tracés (`LOGIN_FAILED`, identifiant sans mot de passe), de même que les suppressions avec leurs valeurs avant suppression.

**Requêtes d'analyse** (`php artisan audit:analyse`) :

```
1) RDV modifiés plus de 2 fois dans la même semaine
| appointment_id | semaine | nb_modifications |
| 1              | 2026-46 | 3                |
2) Suppressions par utilisateur
| user_id | utilisateur | nb_suppressions |
| 3       | Bob Durand  | 2               |
```

## 5. Test sur un Active Directory réel

Un contrôleur de domaine **Samba AD** (même protocole que Windows Server AD) a été monté avec `scripts/samba-ad-test.sh` :
- groupes `Commerciaux`, `Responsables` et `Developpeurs` ;
- comptes `alice.martin`, `claire.leroy` et `dev.durand`.

| Cas | LDAPS (636) | STARTTLS (389) |
|---|---|---|
| Commercial authentifié, nom et email lus dans l'AD | ✅ | ✅ |
| Responsable : rôle `responsable` | ✅ | ✅ |
| Mauvais mot de passe, compte hors groupes, injection `*` | refusés ✅ | refusés ✅ |
| Connexion complète via l'API + ligne d'audit `LOGIN` | ✅ | ✅ |
| `ldap://` sans chiffrement | refusé par l'AD (« Transport encryption required »), comportement attendu | — |

Portail lancé en mode AD réel (`LDAP_FAKE=false`) :
- l'ancien mot de passe de test est refusé ;
- le vrai mot de passe AD donne accès (capture [`images/20-connexion-ad-reel.png`](images/20-connexion-ad-reel.png)) ;
- `dev.durand` (hors groupes) est refusé.

**Le jour J, sur l'AD du lycée**, pour rejouer ces tests :

```bash
LDAP_TEST_HOST=ldaps://<dc>:636 LDAP_TEST_BASE_DN="DC=..." LDAP_TEST_DOMAIN=... LDAP_TEST_CA_CERT=<ca.pem> LDAP_TEST_COMMERCIAL='login:mdp' LDAP_TEST_MANAGER='login:mdp' LDAP_TEST_OTHER='login:mdp' php artisan test --filter=LdapIntegrationTest
```

## 6. Anomalies constatées et corrections

| # | Anomalie | Détectée par | Correction |
|---|---|---|---|
| 1 | Les routes API et portail portaient le même nom (`clients.index`) : la redirection du portail partait vers `/api/clients` | `PortalCrudTest` | routes API nommées `api.*` |
| 2 | Connexion à un AD dont le certificat est signé par une autorité interne impossible | test sur Samba AD | option `LDAP_CA_CERT` |
| 3 | Sous MySQL 8, le JSON natif réordonne les clés de `changed` : un test comparait aussi l'ordre | intégration continue (MySQL 8) | comparaison du contenu seulement (le stockage était correct) |
| 4 | Le jeu d'essai déplaçait parfois un RDV à son heure actuelle : aucune modification, donc aucune trace | `AuditQueriesTest` | heures de déplacement distinctes des créneaux |
| 5 | Pages et messages d'erreur en anglais (403, 429, résumé de validation) | revue des captures | pages `errors/*.blade.php`, `lang/fr/validation.php`, `lang/fr.json`, messages JSON de l'API en français |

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

La première commande lance tous les tests, la couverture et la liste des routes, et produit `docs/rapport/*.log`. Les deux suivantes, dans deux terminaux, lancent l'application avec le jeu d'essai puis rejouent les attaques réelles pour produire `docs/rapport/preuves-http.log`.
