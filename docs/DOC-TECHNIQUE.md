# CRM InfoTools : documentation technique (Mission 2 SLAM)

Ce document contient tout ce qu'il faut pour **installer, comprendre, exploiter et faire évoluer** le CRM web sans l'aide de son auteur.

**Documents liés :**
- [Documentation utilisateur](DOC-UTILISATEUR.md) ;
- [Guide Laravel pour débutants](GUIDE-LARAVEL.md) ;
- [Plan de tests de sécurité](plan-tests-securite.md) et [rapport d'exécution](rapport-execution.md) ;
- [Couverture](couverture.md) ;
- requêtes d'audit [SQLite](requetes-audit.sql) et [MySQL](requetes-audit-mysql.sql) ;
- [proposition de schéma commun](SCHEMA-COMMUN.md) avec les autres missions.

## Sommaire

1. [Présentation et périmètre](#1-présentation-et-périmètre)
2. [Architecture](#2-architecture)
3. [Technologies](#3-technologies)
4. [Installation (développement)](#4-installation-développement)
5. [Configuration (.env)](#5-configuration-env)
6. [Organisation du code](#6-organisation-du-code)
7. [Base de données](#7-base-de-données)
8. [Authentification Active Directory](#8-authentification-active-directory)
9. [Droits d'accès](#9-droits-daccès)
10. [Routes du portail web](#10-routes-du-portail-web)
11. [API REST v1](#11-api-rest-v1)
12. [Sécurité](#12-sécurité)
13. [Journal d'audit](#13-journal-daudit)
14. [Tests, qualité et intégration continue](#14-tests-qualité-et-intégration-continue)
15. [Mise en production](#15-mise-en-production)
16. [Maintenance et dépannage](#16-maintenance-et-dépannage)
17. [Limites connues et évolutions](#17-limites-connues-et-évolutions)
18. [Charte graphique](#18-charte-graphique)

---

## 1. Présentation et périmètre

Application web **Laravel** du projet InfoTools (BTS SIO, AP 2e année), mission 2 SLAM : le CRM des commerciaux, sous forme de portail web et d'API REST.

| Exigence du cahier des charges | Réalisation | Preuve |
|---|---|---|
| Authentification via l'AD, accès réservé aux commerciaux | LDAP en PHP, contrôle des groupes AD `Commerciaux` / `Responsables` (groupes imbriqués compris) | tests sur un AD réel (LDAPS, STARTTLS) |
| Portail avec accueil sur les RDV à venir | `/dashboard` (+ historique `/rendez-vous`) | `PortalTest` |
| Actions CRM de base sur les RDV et les (futurs) clients | portail + API : ajout, modification, suppression, recherche | `PortalCrudTest`, `ClientAppointmentCrudTest` |
| Page des produits / récapitulatif des achats d'un client | `/produits`, `/clients/{id}/achats` | `PortalTest` |
| Le responsable a accès à tout, chaque commercial à ses données | Policies + rôle déduit du groupe AD | `IdorTest`, `ManagerAccessTest` |
| Tests ≥ 60 % sur l'API | **100 %** (vérifié par l'intégration continue) | `docs/rapport/couverture.log` |
| Campagne de sécurité (IDOR, 422, throttling, journalisation) | 139 tests + attaques HTTP rejouées | [rapport d'exécution](rapport-execution.md) |
| Logs d'audit BDD + requêtes d'analyse | table `audit_logs` (dont accès refusés), trait `Auditable`, 3 requêtes (`audit:analyse`) | `AuditLogTest`, `AuditQueriesTest` |

**Hors périmètre :**
- l'application C# (mission 1), qui gère produits, stocks et facturation ;
- le site vitrine (mission 3) ;
- l'application mobile (mission 4), qui consomme l'API du point 11.

---

## 2. Architecture

```mermaid
flowchart LR
    N[Navigateur<br>commercial / responsable] -- HTTPS, session --> W[Portail Laravel<br>routes/web.php]
    M[Appli mobile<br>mission 4] -- HTTPS, jeton Bearer --> A[API REST v1<br>routes/api.php]
    W --> S[FormRequests · Policies<br>Modèles · Services]
    A --> S
    S -- Eloquent --> DB[(SQLite ou MySQL)]
    S -- LDAPS / STARTTLS --> AD[(Active Directory)]
```

Architecture 3 tiers : client, application, données. Le portail et l'API partagent **les mêmes** règles de validation, de droits, de logique métier et d'audit ; seul le format de réponse change (HTML ou JSON). Le serveur web est dans la DMZ, la base et l'AD dans le LAN.

---

## 3. Technologies

| Composant | Version | Rôle |
|---|---|---|
| PHP | ≥ 8.4 (vérifié en 8.4 et 8.5 ; 8.3 en pré-validation) | langage |
| Laravel / Sanctum | 13.x / 4.x | framework / jetons de l'API |
| Extension `ldap` | — | Active Directory |
| SQLite / MySQL 8 / MariaDB 10.11 | — | base de données (les trois sont testées) |
| Pest + PHPUnit, pcov ou Xdebug | 5.x / 13.x | tests et couverture |
| Laravel Pint | 1.x | formatage du code |
| GitHub Actions | — | intégration continue |
| Laravel Herd | — | serveur de développement (Windows / macOS) |

Node.js n'est pas nécessaire : le CSS est intégré au gabarit Blade.

Extensions PHP requises : `ldap`, `pdo_sqlite` ou `pdo_mysql`, `mbstring`, `openssl`, `xml`, `curl`.

---

## 4. Installation (développement)

```bash
git clone https://github.com/mohamed-ali-akir/infotools.git && cd infotools
```

```bash
composer install
```

```bash
cp .env.example .env && php artisan key:generate
```

Puis, dans `.env` (le modèle livre les valeurs d'un serveur : `APP_ENV=production`, `LDAP_FAKE=false`) : `APP_ENV=local` et, pour se connecter sans AD, `LDAP_FAKE=true`. En `production`, `migrate:fresh` demande une confirmation et le cookie de session n'est envoyé qu'en HTTPS.

```bash
touch database/database.sqlite && php artisan migrate:fresh --seed
```

```bash
php artisan test
```

Sous Windows PowerShell, `cp` devient `Copy-Item` et `touch` devient `New-Item database\database.sqlite -ItemType File`.

Avec Herd, l'application est servie sur `http://infotools.test`. Sinon, lance `php artisan serve`.

**Comptes de test** : `.env.example` livre `LDAP_FAKE=false` (valeur sûre). Sur ton poste, mets `APP_ENV=local` et `LDAP_FAKE=true` dans `.env` puis `php artisan config:clear` pour activer l'annuaire simulé (mot de passe `password`) :
- `claire.leroy` : responsable ;
- `alice.martin`, `bob.durand`, `david.moreau` : commerciaux, chacun avec 2 prospects (un seul pour `bob.durand`, dont un prospect est supprimé pour remplir le journal d'audit), 3 clients, des RDV passés et à venir, et des achats.

---

## 5. Configuration (.env)

Le `.env` n'est **jamais versionné** (il contient `APP_KEY`). Le modèle est `.env.example`. Après chaque modification : `php artisan config:clear`.

| Variable | Développement | Production | Rôle |
|---|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `local` / `true` sur son poste (`production` / `false` dans `.env.example`) | `production` / **`false`** | ⚠️ à `true`, les erreurs montrent le code et les chemins du serveur |
| `APP_KEY` | généré | généré | chiffrement des sessions (`php artisan key:generate`) |
| `APP_URL` | `http://infotools.test` | `https://crm…` | URL de base |
| `APP_LOCALE` | `fr` | `fr` | messages (`lang/fr/validation.php`, `lang/fr.json`) |
| `DB_CONNECTION` (+ `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` si MySQL) | `sqlite` | `sqlite` ou `mysql` | base |
| `SANCTUM_EXPIRATION` | `480` | `480` | durée de validité d'un jeton d'API, en minutes (8 h) |
| `SESSION_DRIVER` / `CACHE_STORE` | `database` | `database` | sessions et cache (utilisé aussi par la limitation de débit) |
| `LDAP_HOST` | `ldaps://dc01.corp.local:636` | `ldaps://dc01.domaine:636` | contrôleur de domaine. Hors `APP_ENV=local`, l'application **refuse** `ldap://` sans `LDAP_TLS=true` (et un AD le refuse aussi) |
| `LDAP_TLS` | `false` | `true` si `ldap://` | STARTTLS ; un échec de négociation refuse la connexion |
| `LDAP_CA_CERT` | vide | chemin d'un `.pem` | autorité interne qui a signé le certificat du DC (sinon la connexion TLS échoue) |
| `LDAP_BASE_DN` / `LDAP_DOMAIN` | `DC=corp,DC=local` / `corp.local` | ceux du domaine | recherche et suffixe UPN |
| `LDAP_COMMERCIAL_GROUP` / `LDAP_MANAGER_GROUP` | `Commerciaux` / `Responsables` | CN des groupes, ou DN complet pour exiger une OU | rôles (nom du groupe responsable **à confirmer par l'équipe SISR**) |
| `LDAP_FAKE` | `true` sur son poste (`false` dans `.env.example`) | **`false`** | annuaire simulé ; à `true` hors `APP_ENV=local` ou `testing` (production, recette…), la connexion lève une erreur |
| `DEMO_MODE` | `false` | **`false`** | instance de démonstration hébergée seulement : comptes `demo.*` en base, mots de passe aléatoires affichés au seed, aucun AD interrogé ; incompatible avec `LDAP_FAKE`. Voir [DEPLOIEMENT_DEMO.md](DEPLOIEMENT_DEMO.md) |

Le fuseau horaire est fixé à `Europe/Paris` dans `config/app.php`.

---

## 6. Organisation du code

```
app/Http/Controllers/Api/   JSON : Auth, Client, Appointment, Product
app/Http/Controllers/Web/   pages : Auth, Portal, Client, Appointment
app/Http/Requests/          validation (partagée web / API)
app/Http/Resources/         format JSON de l'API (champs exposés)
app/Http/Middleware/        SecurityHeaders (en-têtes de sécurité HTTP)
app/Models/                 User, Client, Appointment, Product, Purchase, AuditLog
app/Models/Concerns/        trait Auditable (audit automatique)
app/Policies/               droits (propriétaire / responsable)
app/Services/               AuditLogger, CommercialAuthService, Ldap/*
config/ldap.php             paramètres AD          lang/fr/   traductions
resources/views/            Blade (gabarit, pages, formulaires, erreurs, pagination)
routes/                     web.php, api.php, console.php (audit:export, audit:analyse)
database/                   migrations, factories, seeders, sql/ (schéma, jeu d'essai, vues pour le C#)
public/js/confirm.js        confirmation des suppressions (compatible CSP)
tests/                      Unit, Feature (139 tests)
scripts/                    campagne de tests, preuves HTTP, AD de test (Samba)
.github/workflows/          intégration continue
docs/                       documentation, rapports, captures
```

**Principes de conception :**
- **Une seule source de vérité.** La logique métier est dans les modèles :
  - `Client::createFor()` rattache le client au bon commercial ;
  - `Client::scheduleAppointment()` attribue le RDV au commercial du client ;
  - `Client::deleteWithHistory()` supprime en cascade, dans une transaction ;
  - les scopes `visibleTo()`, `filter()`, `upcoming()` et `past()` filtrent les listes.

  Les contrôleurs web et API ne font qu'appeler ces méthodes.
- **Audit automatique** par événement Eloquent : aucun contrôleur ne peut l'oublier.
- **AD remplaçable** derrière `LdapAuthenticatorInterface` : réel ou simulé selon `LDAP_FAKE`.

Tout le code est commenté en français.

---

## 7. Base de données

```mermaid
erDiagram
    users ||--o{ clients : "suit (user_id)"
    users ||--o{ appointments : "a (user_id)"
    clients ||--o{ appointments : "concerne (client_id)"
    clients ||--o{ purchases : "achète (client_id)"
    products ||--o{ purchases : "est acheté (product_id)"
    users {
        bigint id PK
        string username UK "identifiant AD"
        string role "commercial ou responsable"
    }
    clients {
        bigint id PK
        bigint user_id FK
        string name
        string status "prospect ou client"
    }
    appointments {
        bigint id PK
        bigint user_id FK
        bigint client_id FK
        datetime starts_at "indexé"
    }
    products {
        bigint id PK
        string sku UK
        decimal price
        int stock
    }
    purchases {
        bigint id PK
        int quantity
        decimal unit_price "prix figé à l'achat"
        datetime purchased_at
    }
    audit_logs {
        bigint id PK
        bigint user_id "sans FK"
        string table_name
        bigint row_id
        string action
        json changed
    }
```

Le détail des colonnes est dans `database/migrations/2026_10_14_000002_create_crm_tables.php`, ou dans le script `database/sql/schema-mysql.sql`.

**Règles :**
- **Suppression d'un client :** ses RDV et achats sont supprimés par l'application, dans une transaction (chaque suppression est auditée). La clé étrangère `ON DELETE CASCADE` sert de filet de sécurité.
- **`audit_logs` sans clé étrangère :** le journal survit à la suppression d'un utilisateur.
- **Évolutions :** toujours par une **nouvelle** migration (`php artisan make:migration`), jamais en modifiant une migration déjà jouée en production.

**Scripts SQL pour le groupe** (missions 1, 3 et 4) :
- `database/sql/schema-mysql.sql` : le schéma ;
- `database/sql/jeu-essai-mysql.sql` : le jeu d'essai ;
- `database/sql/vues-compatibilite-mission1.sql` : vues `customers` (lecture et écriture), `invoice_lines` et `customer_revenue` pour l'application C#, vérifiées sur MySQL par `SharedSchemaTest`. Proposition complète : [SCHEMA-COMMUN.md](SCHEMA-COMMUN.md).

Les deux ont été importés avec succès dans une base vierge. Laravel, lui, utilise les migrations.

---

## 8. Authentification Active Directory

```mermaid
sequenceDiagram
    actor U as Commercial
    participant L as LoginRequest + throttle
    participant S as CommercialAuthService
    participant AD as Active Directory
    participant DB as Base
    U->>L: identifiant + mot de passe
    L->>S: attempt()
    S->>AD: ldap_bind(identifiant@domaine) en LDAPS / STARTTLS
    S->>AD: ldap_search(sAMAccountName) : displayName, mail, memberOf
    S->>S: roleFromGroups() : responsable / commercial / refus
    S->>DB: créer ou mettre à jour users, audit LOGIN (ou LOGIN_FAILED)
    S-->>U: session (portail) ou jeton Sanctum (API)
```

- **Le mot de passe n'est jamais stocké** : il est vérifié par l'AD à chaque connexion.
- **Le compte local est resynchronisé à chaque connexion** (nom, email, rôle) : retirer quelqu'un du groupe AD lui retire l'accès dès sa prochaine connexion.
- **Groupes imbriqués pris en compte :** une recherche récursive (`LDAP_MATCHING_RULE_IN_CHAIN`, OID 1.2.840.113556.1.4.1941) reconnaît un membre d'« Equipe Lyon » si ce groupe est membre de « Commerciaux ». Si l'annuaire ne gère pas cette règle, le code revient à `memberOf` (groupes directs).
- **Chiffrement obligatoire :** un AD refuse la connexion en clair (« Transport encryption required »). Il faut `ldaps://`, ou `ldap://` avec `LDAP_TLS=true`, plus `LDAP_CA_CERT` si l'autorité est interne.

**Brancher le CRM sur l'AD de l'équipe SISR** (informations à demander, réglages, vérifications, dépannage) : [CONNEXION-AD.md](CONNEXION-AD.md).

**Vérifier depuis le serveur web** (paquet `ldap-utils`) :

```bash
LDAPTLS_CACERT=/chemin/ca.pem ldapsearch -H ldaps://dc01.corp.local:636 -D "alice.martin@corp.local" -W -b "DC=corp,DC=local" "(sAMAccountName=alice.martin)" memberOf
```

**Test automatisé sur un AD réel :** `tests/Feature/LdapIntegrationTest.php`. Il est ignoré sans les variables `LDAP_TEST_*` ; la commande complète figure dans son en-tête. Il est vert sur Samba AD (`scripts/samba-ad-test.sh` recrée cet AD de test) : preuve dans `docs/rapport/test-ad-reel.log`.

---

## 9. Droits d'accès

| Action | Commercial | Responsable | Où |
|---|---|---|---|
| Lister clients et RDV | les siens | tous | scopes `visibleTo()` |
| Voir, modifier, supprimer un client ou un RDV | les siens, sinon **403** | tous | `ClientPolicy`, `AppointmentPolicy` (`before()`) |
| Créer un RDV | sur ses clients, sinon **422** | tout client | `StoreAppointmentRequest` |
| Choisir le commercial d'un client | interdit (**422**) | vers un commercial | `StoreClientRequest` |

Un RDV appartient toujours au **commercial qui suit le client**, même s'il est créé par le responsable.

---

## 10. Routes du portail web

Toutes les routes exigent d'être connecté (sauf `/login`). Les formulaires sont protégés contre le CSRF.

| Méthode et URL | Action |
|---|---|
| `GET /login`, `POST /login` (5/min), `POST /logout` | connexion, déconnexion |
| `GET /dashboard` | RDV à venir |
| `GET /rendez-vous` | historique des RDV passés (20 par page) |
| `GET /rendez-vous/create?client_id=`, `POST /rendez-vous` | création de RDV |
| `GET /rendez-vous/{id}/edit`, `PUT` / `DELETE /rendez-vous/{id}` | modification, suppression |
| `GET /clients?q=&status=` | liste, recherche, filtre |
| `GET /clients/create`, `POST /clients`, `GET /clients/{id}/edit`, `PUT` / `DELETE /clients/{id}` | CRUD clients |
| `GET /clients/{id}/achats` | récapitulatif des achats |
| `GET /produits` | catalogue |
| `GET /up` | supervision (200 si l'application tourne) |

Liste complète : `php artisan route:list --except-vendor`.

---

## 11. API REST v1

**Base :** `https://<serveur>/api/v1`. Le préfixe de version permet à une future v2 de ne pas casser l'application mobile.

**En-têtes :** `Accept: application/json` et `Content-Type: application/json`, plus `Authorization: Bearer <token>` sauf pour `/login`.

**Limites :** `/login` accepte 5 essais par minute par IP et identifiant, et 20 par minute par IP tous identifiants confondus ; le reste 60 requêtes par minute et par utilisateur.

| Méthode | URL | Corps / paramètres | Réponse |
|---|---|---|---|
| POST | `/login` | `{username, password}` | 200 `{token, user}` |
| POST | `/logout` | — | 200 |
| GET | `/me` | — | 200 utilisateur |
| GET | `/products?page=` | — | 200 `{data, links, meta}` (20 par page) |
| GET | `/clients?q=&status=&page=` | recherche nom / société / email, statut | 200 `{data, links, meta}` |
| POST | `/clients` | `{name*, email, phone, company, address, status, user_id (obligatoire pour le responsable, interdit au commercial)}` | **201** client |
| GET / PUT / DELETE | `/clients/{id}` | champs à modifier (PUT) | 200 / 200 / **204** (cascade) |
| GET | `/clients/{id}/purchases` | — | 200 `{client, purchases[], total}` |
| GET | `/appointments` | `?period=past` pour l'historique (100 derniers) | 200 tableau de RDV |
| POST | `/appointments` | `{client_id*, starts_at*, subject*, notes}` | **201** |
| GET / PUT / DELETE | `/appointments/{id}` | `{starts_at, subject, notes}` (PUT) | 200 / 200 / **204** |

\* = obligatoire. `starts_at` est au format `YYYY-MM-DD HH:MM:SS`, à l'heure de Paris, et doit être dans le futur.

**Format des réponses** (ressources `app/Http/Resources`) : seuls les champs utiles sont exposés, les dates sont en ISO 8601 avec décalage, et les prix sont des nombres.

```json
{ "token": "1|HApB4E5mruGDA8LK…",
  "user": { "id": 2, "name": "Alice Martin", "email": "alice.martin@corp.local", "username": "alice.martin", "role": "commercial" } }
```

```json
{ "id": 2, "user_id": 2, "client_id": 2, "starts_at": "2026-11-20T16:00:00+01:00",
  "subject": "Découverte des besoins", "notes": null,
  "client": { "id": 2, "name": "Sébastien Chevallier", "company": "Marie Lambert S.A.S." } }
```

```json
{ "client": { "id": 3, "user_id": 2, "name": "Hortense Ferrand", "status": "client", "…": "…" },
  "purchases": [ { "id": 2, "purchased_at": "2026-10-17", "quantity": 2, "unit_price": 240, "total": 480,
                   "product": { "id": 2, "name": "InfoTools Facturation", "sku": "IT-FACT" } } ],
  "total": 6890 }
```

**Erreurs** (toujours en JSON, en français) :

| Code | Cas | `message` |
|---|---|---|
| 401 | jeton absent ou invalide | « Non authentifié : jeton absent ou invalide. » |
| 401 | `/login` refusé | « Identifiants invalides ou accès réservé aux commerciaux. » |
| 403 | ressource d'un autre commercial | « Action non autorisée. » |
| 404 | identifiant inexistant | « Ressource introuvable. » |
| 422 | données invalides | message + `errors` par champ, ex. « Le champ nom est obligatoire. » |
| 429 | trop de requêtes | « Trop de requêtes : réessayez dans une minute. » + en-tête `Retry-After` |

---

## 12. Sécurité

| Risque | Protection | Test / preuve |
|---|---|---|
| IDOR | Policies, scopes `visibleTo`, `exists … where user_id`, `user_id` interdit au commercial | `IdorTest`, `preuves-http.log` § 1 |
| Injection SQL | Eloquent (requêtes préparées), liste blanche sur l'identifiant | `ValidationTest` |
| Injection LDAP | `ldap_escape()` + liste blanche `[A-Za-z0-9._-]` | `ValidationTest`, `LdapIntegrationTest` |
| XSS | `not_regex:/[<>]/` en entrée + échappement Blade en sortie | `ValidationTest`, `PortalTest` |
| CSRF | `@csrf` sur chaque formulaire | — |
| Force brute | 5 connexions/min par identifiant et 20/min par IP, API 60/min, portail 120 pages/min | `ThrottlingTest`, `preuves-http.log` § 4 |
| Mot de passe en clair, faux serveur | LDAPS/STARTTLS obligatoires, certificat vérifié (`LDAP_CA_CERT`) | `test-ad-reel.log` |
| Bind LDAP anonyme | mot de passe vide refusé | `LdapRoleTest` |
| Fixation de session | `session()->regenerate()` | — |
| Jeton d'API volé ou oublié | expiration au bout de 8 h, révocation à la déconnexion | `AuthTest` |
| Répudiation, reconnaissance | journal d'audit immuable : connexions **et accès refusés** (`ACCESS_DENIED`) tracés | `AuditLogTest`, `preuves-http.log` § 5 |
| Clickjacking, scripts injectés, fuite d'URL | en-têtes `X-Frame-Options`, CSP `script-src 'self'`, `nosniff`, `Referrer-Policy`, HSTS (middleware `SecurityHeaders`) ; HTTPS forcé en production | `SecurityHeadersTest` |
| Fuite d'informations | `APP_DEBUG=false`, ressources API (aucune colonne technique exposée), champs cachés hors audit | `ApiResourcesTest` |

---

## 13. Journal d'audit

**Colonnes de `audit_logs` :**
- `user_id` : auteur de l'action ;
- `table_name` et `row_id` : ligne concernée ;
- `action` : `INSERT`, `UPDATE`, `DELETE`, `LOGIN`, `LOGIN_FAILED`, `LOGOUT` ou `ACCESS_DENIED` ;
- `changed` : valeurs en JSON ;
- `ip` ;
- `created_at` : date et heure de l'action ;
- `timestamp` : même valeur que `created_at`, sous le nom exigé par le cahier des charges. Colonne **calculée par la base** (colonne générée) : on ne l'écrit jamais, elle ne peut pas diverger de `created_at`.

**Contenu de `changed` :**
- INSERT : `{"after": …}` ;
- UPDATE : `{"before": …, "after": …}`, avec les colonnes modifiées seulement ;
- DELETE : `{"before": …}` ;
- LOGIN_FAILED : `{"username": …}`, jamais le mot de passe ;
- ACCESS_DENIED : `{"ability": "update"}`, l'action refusée par une Policy (écrit par `Gate::after` dans `AppServiceProvider`).

**Fonctionnement :**
- `use Auditable;` sur un modèle (`Client`, `Appointment`, `Product`, `Purchase`) branche ses événements Eloquent sur `AuditLogger`.
- Les champs cachés (`$hidden`) et les horodatages ne sont pas journalisés.
- Le modèle `AuditLog` refuse toute modification ou suppression.

**Limite :** seules les écritures faites par cette application sont tracées. Si une autre application (C#) écrit dans la même base, elle doit journaliser elle-même, ou il faut ajouter des triggers SQL.

**Commandes :**
- `php artisan audit:analyse` affiche les 3 requêtes d'analyse : RDV modifiés plus de 2 fois par semaine, suppressions par utilisateur, tentatives d'accès refusées par utilisateur (détection d'IDOR) ;
- `php artisan audit:export [fichier.csv]` exporte le journal en CSV (par défaut `storage/app/audit-logs.csv` ; un chemin hors de `storage/` est refusé).

Les requêtes elles-mêmes sont dans `docs/requetes-audit.sql` (SQLite) et `docs/requetes-audit-mysql.sql`.

---

## 14. Tests, qualité et intégration continue

| Commande | Rôle |
|---|---|
| `php artisan test` | 133 tests (+ 1 propre à MySQL et 5 sur AD réel, ignorés sans eux) |
| `php artisan test --filter=IdorTest` | un seul fichier |
| `composer test:coverage` | couverture (pcov ou Xdebug), échoue sous 60 %, rapport HTML dans `docs/rapport/couverture/` |
| `./scripts/run-security-campaign.sh` | campagne complète, logs dans `docs/rapport/` |
| `./scripts/preuves-securite.sh` | attaques réelles contre l'application lancée, dans `docs/rapport/preuves-http.log` |
| `vendor/bin/pint` | formatage du code |

**Intégration continue** (`.github/workflows/tests.yml`) : à chaque push, GitHub lance les tests sous PHP 8.4 avec Pest :
- sur SQLite, avec mesure de couverture (**100 %**, échec sous 60 %) ;
- sur MySQL 8.

Résultats dans l'onglet **Actions** du dépôt.

**Règle d'équipe :** une modification n'est poussée qu'avec ses tests, et l'intégration continue doit rester verte.

---

## 15. Mise en production

Exemple : **Debian 13** (PHP 8.4 inclus), **Nginx + PHP-FPM**, dans la DMZ.

**1. Installer les paquets :**

```bash
apt install nginx git unzip composer php8.4-fpm php8.4-cli php8.4-ldap php8.4-sqlite3 php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl
```

**2. Récupérer le code :**

```bash
git clone https://github.com/mohamed-ali-akir/infotools.git /var/www/infotools
```

```bash
cd /var/www/infotools && composer install --no-dev --optimize-autoloader
```

**3. Configurer :**

```bash
cp .env.example .env && php artisan key:generate
```

Puis édite `.env` :
- `APP_ENV=production`, **`APP_DEBUG=false`**, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true` (cookie envoyé seulement en HTTPS) ;
- `LDAP_FAKE=false`, `LDAP_HOST=ldaps://…`, `LDAP_CA_CERT=…` ;
- la base de données.

**4. Créer la base :**
- **SQLite :** `touch database/database.sqlite`.
- **MySQL :** créer la base `infotools` en `utf8mb4` et un utilisateur dédié, puis renseigner `DB_*` dans `.env`.

Ensuite, dans les deux cas :

```bash
php artisan migrate --force
```

Pas de seeder en production : il crée des comptes de test. Seule exception, une instance de démonstration séparée de la vraie, avec `DEMO_MODE=true` et `DemoSeeder` : voir [DEPLOIEMENT_DEMO.md](DEPLOIEMENT_DEMO.md).

**5. Droits sur les fichiers :**

```bash
chown -R www-data:www-data storage bootstrap/cache database
```

**6. Optimiser** (à relancer après chaque mise à jour) :

```bash
php artisan optimize
```

**6 bis. Planificateur :** une ligne cron lance les tâches planifiées (purge nocturne des jetons d'API expirés, `routes/console.php`) :

```bash
* * * * * cd /var/www/infotools && php artisan schedule:run >> /dev/null 2>&1
```

**7. Configurer Nginx :** `root /var/www/infotools/public;` (seul `public/` est exposé), avec ce bloc :

```nginx
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.4-fpm.sock; }
location ~ /\.(?!well-known) { deny all; }
```

Ajoute le certificat HTTPS (`listen 443 ssl` + `ssl_certificate`), puis teste et recharge :

```bash
nginx -t && systemctl reload nginx
```

**8. Ouvrir le pare-feu :** le serveur web doit pouvoir joindre le DC sur **636** (ou 389 avec STARTTLS) et MySQL sur **3306**.

**9. Vérifier :**
- `https://…/up` répond 200 ;
- `php artisan test --filter=LdapIntegrationTest` avec les variables `LDAP_TEST_*` passe ;
- une vraie connexion fonctionne ;
- `storage/logs/laravel.log` est vide.

**Mise à jour d'une installation existante :**

```bash
git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan optimize
```

---

## 16. Maintenance et dépannage

**Journaux :**
- `storage/logs/laravel.log` : erreurs de l'application ;
- `/var/log/nginx/error.log` : serveur ;
- table `audit_logs` : actions des utilisateurs.

| Symptôme | Cause probable | Solution |
|---|---|---|
| Tous les utilisateurs refusés | AD injoignable, `ldap://` sans TLS, certificat non reconnu, `LDAP_FAKE` mal réglé | `ldapsearch` (point 8), `LDAP_TLS` / `LDAP_CA_CERT`, pare-feu, puis `config:clear` |
| Un utilisateur refusé | pas dans le bon groupe AD, ou nom de groupe ≠ `LDAP_*_GROUP` | vérifier son `memberOf` |
| `Call to undefined function ldap_connect()` | extension `ldap` absente | installer `php8.4-ldap` |
| Erreur 500 après installation | droits sur `storage/` ou `database/`, `APP_KEY` vide | points 3 et 5 de la mise en production |
| `.env` modifié sans effet | configuration en cache | `php artisan config:clear` (ou `optimize`) |
| « Page expirée » (419) | session expirée (120 min) | recharger la page |
| `database is locked` | SQLite sous forte charge | passer en MySQL |
| `Composer detected issues in your platform` | PHP < 8.4 | mettre à jour PHP |

**Ajouter une fonctionnalité :** suis l'exercice du [guide Laravel](GUIDE-LARAVEL.md) (migration, modèle, FormRequest, vue, test). Ajoute `use Auditable;` sur toute nouvelle table critique, et une Policy si les données ont un propriétaire.

**Sauvegarde :**
- base : fichier `database/database.sqlite` ou `mysqldump infotools` ;
- `.env`, à garder dans un coffre de mots de passe, **pas dans git**.

---

## 17. Limites connues et évolutions

| Limite | Évolution proposée |
|---|---|
| Choix définitif du schéma commun avec l'application C# | décision de groupe : vues déjà prêtes et testées (option A) ou renommage (option B), voir [SCHEMA-COMMUN.md](SCHEMA-COMMUN.md) |
| Nom du groupe AD des responsables non confirmé | régler `LDAP_MANAGER_GROUP` |
| Audit limité aux écritures de cette application | l'application C# écrit dans `audit_logs` au même format (exemple dans SCHEMA-COMMUN.md), ou triggers SQL |
| Listes de RDV de l'API limitées à 100 (à venir et historique) | pagination si le volume augmente |

## 18. Charte graphique

Le portail web reprend **la même charte que le site vitrine** (dépôt InfotoolsSite) : orange terracotta et anthracite sur blanc chaud, sans aucun bleu ni violet. Tout le style est dans le bloc `<style>` de `resources/views/layouts/app.blade.php`, que toutes les pages utilisent (connexion et pages d'erreur 403, 404, 419, 429 comprises) : pas de Vite, pas de Tailwind, pas d'étape de build, aucune police ni feuille de style externe (la CSP n'a pas changé).

La palette est déclarée **une seule fois** en variables CSS dans `:root` ; le reste du style n'utilise que `var(--...)`. Le thème sombre suit le réglage du système (`@media (prefers-color-scheme: dark)`) et ne redéfinit que les variables.

| Variable | Clair | Sombre | Rôle |
|---|---|---|---|
| `--brand` | `#c2410c` | `#fb923c` | boutons, liens, pastille « IT » du logo, contour de focus |
| `--brand-soft` | `#feeee2` | `#3b2417` | message flash, en-têtes de tableau, ligne survolée |
| `--ink` | `#1f2421` | `#f5f2ed` | texte, fond du menu, bouton survolé |
| `--paper` | `#faf8f5` | `#1c1917` | fond de page, texte du menu |
| `--card` | `#ffffff` | `#262220` | fond des cartes et des champs |
| `--line` | `#e7e2dc` | `#3a3431` | bordures des tableaux et des champs |
| `--ok` | `#15803d` | `#4ade80` | succès (filet du message flash) |
| `--err` | `#b91c1c` | `#f87171` | messages d'erreur |
| `--on-brand` | `#ffffff` | `#1c1917` | texte posé sur `--brand` |
| `--muted` | `#5f5953` | `#b5aca4` | texte secondaire (pagination) |

`--on-brand` et `--muted` complètent la palette du site vitrine : en sombre, le blanc sur `#fb923c` n'atteint que 2,3:1, d'où un texte foncé sur les boutons ; l'ancien gris `#666` de la pagination est remplacé par `--muted`.

**Accessibilité (WCAG AA, 4,5:1 minimum pour le texte)**, ratios calculés pour chaque couple dans les deux thèmes :

| Texte / fond | Clair | Sombre |
|---|---|---|
| `--ink` / `--paper` (texte de page) | 14,9 | 15,7 |
| `--ink` / `--card` (cartes, champs) | 15,8 | 14,1 |
| `--ink` / `--brand-soft` (en-têtes, ligne survolée, message flash) | 13,9 | 13,0 |
| `--paper` / `--ink` (menu, bouton survolé) | 14,9 | 15,7 |
| `--brand` / `--paper` (liens) | 4,9 | 7,7 |
| `--brand` / `--card` (liens dans les cartes) | 5,2 | 7,0 |
| `--brand` / `--brand-soft` (lien dans une ligne survolée) | 4,6 | 6,4 |
| `--on-brand` / `--brand` (boutons, pastille IT) | 5,2 | 7,7 |
| `--err` / `--card` et `--paper` (erreurs) | 6,5 et 6,1 | 5,7 et 6,3 |
| `--ok` / `--card` (succès) | 5,0 | 9,1 |
| `--muted` / `--paper` (pagination) | 6,5 | 7,8 |

Le vert `--ok` sur `--brand-soft` ne donne que 4,4:1 en clair. Le message flash est donc écrit en `--ink` sur `--brand-soft`, avec un filet vert à gauche.

Repères visuels : le menu est anthracite (`--ink`) et le titre « CRM InfoTools » porte une pastille carrée « IT » en `--brand` (ajoutée en CSS par `::before`, le HTML ne change pas). Les boutons sont en pilule (`border-radius: 999px`) et passent en `--ink` au survol ; « Supprimer » dans les tableaux est un bouton secondaire, seulement bordé. Les champs ont une bordure `--line` arrondie à 8 px ; au focus, la bordure passe en `--brand` avec un halo de 3 px à 30 % d'opacité. `:focus-visible` dessine un contour `--brand` de 2 px pour la navigation au clavier. `<meta name="theme-color" content="#c2410c">` colore la barre du navigateur sur mobile. La police reste `system-ui`.

Captures avant/après (thèmes clair et sombre, et téléphone 375 px) : [docs/rapport/charte-graphique/](rapport/charte-graphique/).
