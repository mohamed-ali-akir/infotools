# CRM InfoTools : documentation technique (Mission 2 SLAM)

Ce document contient tout ce qu'il faut pour **installer, comprendre, exploiter et faire évoluer** le CRM web sans l'aide de son auteur.

**Documents liés :**
- [Documentation utilisateur](DOC-UTILISATEUR.md) : captures de chaque écran ;
- [Guide de révision Laravel](GUIDE-LARAVEL.md) : pour qui débute en Laravel ;
- [Plan de tests de sécurité](plan-tests-securite.md), [rapport d'exécution](rapport-execution.md), [couverture](couverture.md) ;
- [Requêtes d'analyse de l'audit](requetes-audit.sql).

---

## Sommaire

1. [Présentation et périmètre](#1-présentation-et-périmètre)
2. [Architecture](#2-architecture)
3. [Technologies et versions](#3-technologies-et-versions)
4. [Installation d'un poste de développement](#4-installation-dun-poste-de-développement)
5. [Configuration (.env)](#5-configuration-env)
6. [Organisation du code](#6-organisation-du-code)
7. [Base de données](#7-base-de-données)
8. [Authentification Active Directory](#8-authentification-active-directory)
9. [Droits d'accès](#9-droits-daccès)
10. [Routes du portail web](#10-routes-du-portail-web)
11. [Référence de l'API REST](#11-référence-de-lapi-rest)
12. [Sécurité](#12-sécurité)
13. [Journal d'audit](#13-journal-daudit)
14. [Tests et qualité](#14-tests-et-qualité)
15. [Mise en production](#15-mise-en-production)
16. [Maintenance et dépannage](#16-maintenance-et-dépannage)
17. [Limites connues et évolutions possibles](#17-limites-connues-et-évolutions-possibles)

---

## 1. Présentation et périmètre

Application web **Laravel** du projet InfoTools (BTS SIO, AP 2e année), mission 2 SLAM : le CRM des **commerciaux**.

| Exigence du cahier des charges | Réalisation |
|---|---|
| Authentification via l'Active Directory, accès réservé aux commerciaux | connexion LDAP en PHP, contrôle d'appartenance aux groupes AD `Commerciaux` / `Responsables` |
| Portail avec écran d'accueil sur les RDV à venir | `/dashboard` |
| Actions CRM de base (ajout, modification, suppression des RDV et des (futurs) clients) | portail web + API REST |
| Page des produits | `/produits` |
| Récapitulatif des achats d'un client | `/clients/{id}/achats` |
| Le responsable a accès à tout, chaque commercial à ses seules données | Policies + rôle déduit du groupe AD |
| Tests unitaires ≥ 60 % sur l'API | **100 %** (74 tests) |
| Campagne de tests de sécurité (IDOR, validation, throttling, journalisation) | `tests/Feature/Api/*`, rapport dans `docs/rapport/` |
| Logs d'audit BDD (`user_id`, `table_name`, `row_id`, `action`, `changed`, `timestamp`) | table `audit_logs`, trait `Auditable` |

**Hors périmètre (autres missions) :**
- l'application lourde C# (mission 1), qui gère les produits, les stocks et la facturation ;
- le site vitrine (mission 3) ;
- l'application mobile (mission 4), qui **consomme l'API** décrite au point 11.

---

## 2. Architecture

```mermaid
flowchart LR
    subgraph Clients
        N[Navigateur<br>commercial / responsable]
        M[Application mobile<br>mission 4]
    end
    subgraph Serveur web
        W[Portail Laravel<br>routes/web.php<br>session + cookie]
        A[API REST Laravel<br>routes/api.php<br>jeton Sanctum]
        S[Services, Policies,<br>FormRequests, Modèles]
    end
    DB[(Base SQLite<br>ou MySQL)]
    AD[(Active Directory<br>LDAP / LDAPS)]

    N -- HTTPS --> W
    M -- HTTPS + Bearer token --> A
    W --> S
    A --> S
    S -- Eloquent --> DB
    S -- bind + recherche --> AD
```

Architecture **3 tiers** :
1. le client (navigateur ou mobile) ;
2. l'application Laravel (portail et API partagent les mêmes services, règles de validation et droits) ;
3. les données : base relationnelle et annuaire AD.

Le serveur web est dans la DMZ, la base et l'AD dans le LAN (voir la partie SISR).

---

## 3. Technologies et versions

| Composant | Version | Rôle |
|---|---|---|
| PHP | **≥ 8.4** (testé en 8.3 et 8.5) | langage |
| Laravel | 13.x | framework (routes, ORM Eloquent, validation, sessions…) |
| Laravel Sanctum | 4.x | jetons d'authentification de l'API |
| Extension PHP `ldap` | — | dialogue avec l'Active Directory |
| SQLite | 3 | base de développement (fichier `database/database.sqlite`) |
| MySQL / MariaDB | 8 / 10.6+ | base de production possible (voir le point 15) |
| Pest + PHPUnit | 5.x / 13.x | tests automatisés |
| pcov ou Xdebug | — | mesure de la couverture de tests |
| Laravel Pint | 1.x | formatage du code (PSR-12 / style Laravel) |
| Laravel Herd | — | serveur de développement sous Windows / macOS |
| Composer | 2.x | gestionnaire de dépendances PHP |

**Pas de Node.js nécessaire :** les pages utilisent du CSS intégré au gabarit (`resources/views/layouts/app.blade.php`), sans Vite ni Tailwind compilé.

Extensions PHP requises : `ldap`, `pdo_sqlite` (ou `pdo_mysql`), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `curl`.

---

## 4. Installation d'un poste de développement

Prérequis : PHP 8.4+, Composer et git. Le plus simple sous Windows est Laravel Herd, qui fournit PHP et Composer.

```bash
git clone https://github.com/mohamed-ali-akir/infotools.git
```

```bash
cd infotools
```

```bash
composer install
```

```bash
cp .env.example .env
```

```bash
php artisan key:generate
```

```bash
touch database/database.sqlite
```

```bash
php artisan migrate:fresh --seed
```

```bash
php artisan test
```

Sous Windows PowerShell, `cp` devient `Copy-Item` et `touch database/database.sqlite` devient `New-Item database\database.sqlite -ItemType File`.

Avec Herd, le dossier placé dans `~/Herd` est servi sur `http://infotools.test`. Sans Herd, lance `php artisan serve` puis ouvre `http://localhost:8000`.

**Comptes de test** (annuaire simulé `LDAP_FAKE=true`, mot de passe `password`) :

| Identifiant | Rôle | Données du jeu d'essai |
|---|---|---|
| `claire.leroy` | responsable | voit tout |
| `alice.martin` | commercial | 2 prospects, 3 clients, RDV, achats |
| `bob.durand` | commercial | idem (un prospect supprimé pour l'exemple d'audit) |
| `david.moreau` | commercial | idem |

---

## 5. Configuration (.env)

Le fichier `.env` est propre à chaque machine et **n'est jamais versionné** (il contient la clé de chiffrement). Le modèle est `.env.example`. Après chaque modification : `php artisan config:clear`.

| Variable | Dev | Production | Rôle |
|---|---|---|---|
| `APP_NAME` | `"CRM InfoTools"` | idem | nom affiché |
| `APP_ENV` | `local` | `production` | environnement |
| `APP_KEY` | généré | généré | clé de chiffrement des sessions et cookies (`php artisan key:generate`) |
| `APP_DEBUG` | `true` | **`false`** | ⚠️ à `true`, les erreurs affichent la trace et les chemins du serveur |
| `APP_URL` | `http://infotools.test` | `https://crm.infotools.local` | URL de base |
| `APP_LOCALE` | `fr` | `fr` | langue des messages (fichier `lang/fr/validation.php`) |
| `DB_CONNECTION` | `sqlite` | `sqlite` ou `mysql` | moteur de base |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | — | si MySQL | connexion MySQL |
| `SESSION_DRIVER` | `database` | `database` | sessions stockées dans la table `sessions` |
| `CACHE_STORE` | `database` | `database` | cache, utilisé aussi par la limitation de débit |
| `LDAP_HOST` | `ldap://dc01.corp.local:389` | `ldaps://dc01.infotools.local:636` | contrôleur de domaine |
| `LDAP_BASE_DN` | `"DC=corp,DC=local"` | DN du domaine | base de recherche des utilisateurs |
| `LDAP_DOMAIN` | `corp.local` | domaine AD | suffixe UPN (`alice.martin@domaine`) |
| `LDAP_COMMERCIAL_GROUP` | `Commerciaux` | nom (CN) du groupe | groupe donnant le rôle *commercial* |
| `LDAP_MANAGER_GROUP` | `Responsables` | nom (CN) du groupe | groupe donnant le rôle *responsable* (**à confirmer avec l'équipe SISR**) |
| `LDAP_TLS` | `false` | `true` si `ldap://` | STARTTLS ; si la négociation échoue, la connexion est refusée |
| `LDAP_FAKE` | `true` | **`false`** | `true` = annuaire simulé (comptes de test), **jamais en production** |

---

## 6. Organisation du code

```
app/
├── Http/
│   ├── Controllers/Api/        AuthController, ClientController, AppointmentController, ProductController
│   ├── Controllers/Web/        AuthController, PortalController, ClientController, AppointmentController
│   └── Requests/               LoginRequest, Store/UpdateClientRequest, Store/UpdateAppointmentRequest
├── Models/                     User, Client, Appointment, Product, Purchase, AuditLog
│   └── Concerns/Auditable.php  trait : audit automatique INSERT/UPDATE/DELETE
├── Policies/                   ClientPolicy, AppointmentPolicy
├── Providers/AppServiceProvider.php   choix AD réel/simulé, limites de débit
└── Services/
    ├── AuditLogger.php         écriture du journal d'audit
    ├── CommercialAuthService.php   connexion AD + création/mise à jour du compte local
    └── Ldap/                   LdapAuthenticatorInterface, LdapAuthenticator (réel), FakeLdapAuthenticator
config/ldap.php                 paramètres AD
database/migrations|factories|seeders
lang/fr/validation.php          messages d'erreur en français
resources/views/                layouts/app, login, dashboard, products, clients/*, appointments/form, errors/*
routes/web.php | api.php | console.php
tests/Unit | tests/Feature      74 tests
docs/                           documentation, rapports de tests, captures
scripts/run-security-campaign.sh
```

**Principes de conception :**
- **Une seule source de vérité.** Le portail et l'API réutilisent les mêmes FormRequests (validation), Policies (droits), scopes (`visibleTo`) et modèles (audit). Seul le format de la réponse change (HTML ou JSON).
- **Audit automatique.** Aucun contrôleur n'écrit dans le journal pour les données : le trait `Auditable` le fait sur chaque événement Eloquent.
- **AD remplaçable.** Le code dépend de l'interface `LdapAuthenticatorInterface`. L'implémentation (réelle ou simulée) est choisie par `LDAP_FAKE`.

Chaque fichier est commenté en français. Pour une explication pas à pas du trajet d'une requête, lis le [guide Laravel](GUIDE-LARAVEL.md).

---

## 7. Base de données

### Modèle de données

```mermaid
erDiagram
    users ||--o{ clients : "suit (user_id)"
    users ||--o{ appointments : "a (user_id)"
    clients ||--o{ appointments : "concerne (client_id)"
    clients ||--o{ purchases : "achète (client_id)"
    products ||--o{ purchases : "est acheté (product_id)"

    users {
        bigint id PK
        string name
        string email UK
        string username UK "identifiant AD"
        string role "commercial | responsable"
        string password "aléatoire, inutilisé"
    }
    clients {
        bigint id PK
        bigint user_id FK "commercial propriétaire"
        string name
        string email
        string phone
        string company
        string address
        string status "prospect | client"
    }
    appointments {
        bigint id PK
        bigint user_id FK
        bigint client_id FK
        datetime starts_at "indexé"
        string subject
        text notes
    }
    products {
        bigint id PK
        string sku UK
        string name
        text description
        decimal price "10,2"
        int stock
    }
    purchases {
        bigint id PK
        bigint client_id FK
        bigint product_id FK
        int quantity
        decimal unit_price "prix au moment de l'achat"
        datetime purchased_at
    }
    audit_logs {
        bigint id PK
        bigint user_id "sans FK"
        string table_name
        bigint row_id
        string action
        json changed
        string ip
        timestamp created_at
    }
```

Toutes les tables métier ont aussi `created_at` et `updated_at`. Tables techniques de Laravel : `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs`, `password_reset_tokens`, `personal_access_tokens` (jetons API).

### Règles importantes

- **Suppression d'un client :** ses RDV et ses achats sont supprimés **par l'application** (événement `deleting` dans `Client::booted()`), dans une transaction. Chaque suppression laisse ainsi sa trace DELETE dans l'audit. Les clés étrangères ont aussi `ON DELETE CASCADE`, en filet de sécurité.
- **`audit_logs.user_id` n'a pas de clé étrangère :** le journal doit survivre à la suppression d'un utilisateur.
- **`purchases.unit_price`** fige le prix au moment de l'achat : modifier le catalogue ne change pas l'historique.

### Commandes

```bash
php artisan migrate                # applique les nouvelles migrations
```

```bash
php artisan migrate:fresh --seed   # DEV uniquement : efface tout et recharge le jeu d'essai
```

Les migrations ont été modifiées pendant le développement (le projet n'était pas en production). Toute évolution future doit passer par une **nouvelle** migration (`php artisan make:migration ...`), jamais par la modification d'une migration déjà jouée en production.

---

## 8. Authentification Active Directory

```mermaid
sequenceDiagram
    actor U as Commercial
    participant L as Laravel (LoginRequest)
    participant S as CommercialAuthService
    participant AD as Active Directory
    participant DB as Base

    U->>L: POST /login (identifiant, mot de passe)
    L->>L: validation (liste blanche de caractères) + throttle 5/min
    L->>S: attempt()
    S->>AD: ldap_bind(identifiant@domaine, mot de passe)
    AD-->>S: OK / refus
    S->>AD: ldap_search(sAMAccountName) → displayName, mail, memberOf
    S->>S: roleFromGroups(memberOf) → responsable / commercial / refus
    S->>DB: créer ou mettre à jour users (nom, email, rôle)
    S->>DB: audit_logs LOGIN (ou LOGIN_FAILED)
    S-->>U: session (portail) ou jeton Sanctum (API)
```

- **Le mot de passe n'est jamais stocké** : il est vérifié par l'AD (`ldap_bind`) à chaque connexion. La colonne `users.password` contient une valeur aléatoire inutilisée.
- **Le compte local est resynchronisé à chaque connexion** (nom, email, rôle). Retirer quelqu'un du groupe AD lui retire donc l'accès dès sa prochaine connexion.
- **Rôle :** un membre du groupe `LDAP_MANAGER_GROUP` est *responsable*, sinon un membre de `LDAP_COMMERCIAL_GROUP` est *commercial*, sinon l'accès est refusé. Seuls les groupes **directs** (`memberOf`) sont lus : les groupes imbriqués ne sont pas pris en compte.
- **Mode simulé** (`LDAP_FAKE=true`) : `FakeLdapAuthenticator` contient 4 comptes de test. Les tests automatisés l'utilisent toujours (`tests/TestCase.php`).

**Vérifier la connexion à l'AD réel depuis le serveur web** (paquet `ldap-utils` sous Debian) :

```bash
ldapsearch -H ldaps://dc01.infotools.local:636 -D "alice.martin@infotools.local" -W -b "DC=infotools,DC=local" "(sAMAccountName=alice.martin)" memberOf
```

Si la commande échoue, le CRM échouera aussi : le problème vient du réseau, du certificat ou du compte, pas du code.

---

## 9. Droits d'accès

| Action | Commercial | Responsable | Où c'est codé |
|---|---|---|---|
| Lister les clients / RDV | les siens | tous | scopes `Client::visibleTo()`, `Appointment::visibleTo()` |
| Voir, modifier, supprimer un client / RDV | les siens (sinon **403**) | tous | `ClientPolicy`, `AppointmentPolicy` (`before()` = tout pour le responsable) |
| Créer un RDV | sur ses clients (sinon **422**) | sur tout client | `StoreAppointmentRequest` (`exists ... where user_id`) |
| Choisir le commercial d'un client (`user_id`) | interdit (**422**) | oui, vers un commercial | `StoreClientRequest` (`prohibited` / `exists`) |
| Voir les produits | oui | oui | — |

Un RDV est toujours attribué au **commercial qui suit le client** (`user_id = client.user_id`), même quand c'est le responsable qui le crée.

---

## 10. Routes du portail web

Toutes les routes sauf `/login` exigent d'être connecté (middleware `auth`). Les formulaires sont protégés contre le CSRF (`@csrf`).

| Méthode | URL | Nom | Action |
|---|---|---|---|
| GET | `/login` | `login` | formulaire de connexion |
| POST | `/login` | — | connexion (5 essais/min) |
| POST | `/logout` | `logout` | déconnexion |
| GET | `/dashboard` | `dashboard` | accueil : RDV à venir |
| GET | `/produits` | `products` | catalogue |
| GET | `/clients` | `clients.index` | liste des clients |
| GET | `/clients/create` | `clients.create` | formulaire de création |
| POST | `/clients` | `clients.store` | création |
| GET | `/clients/{id}/edit` | `clients.edit` | formulaire de modification |
| PUT | `/clients/{id}` | `clients.update` | modification |
| DELETE | `/clients/{id}` | `clients.destroy` | suppression (cascade) |
| GET | `/clients/{id}/achats` | `clients.purchases` | récapitulatif des achats |
| GET | `/rendez-vous/create?client_id=` | `appointments.create` | formulaire RDV |
| POST | `/rendez-vous` | `appointments.store` | création RDV |
| GET | `/rendez-vous/{id}/edit` | `appointments.edit` | formulaire de modification |
| PUT | `/rendez-vous/{id}` | `appointments.update` | modification |
| DELETE | `/rendez-vous/{id}` | `appointments.destroy` | suppression |
| GET | `/up` | — | supervision : 200 si l'application tourne |

Liste à jour : `php artisan route:list --except-vendor`.

---

## 11. Référence de l'API REST

**Base :** `https://<serveur>/api`

**En-têtes de chaque requête :**
- `Accept: application/json`
- `Content-Type: application/json`
- `Authorization: Bearer <token>`, sauf pour `/login`

**Limites :** `/login` accepte 5 essais par minute (par IP et identifiant), les autres routes 60 requêtes par minute et par utilisateur.

| Méthode | URL | Corps (JSON) | Succès |
|---|---|---|---|
| POST | `/login` | `{username, password}` | 200 `{token, user}` |
| POST | `/logout` | — | 200, jetons révoqués |
| GET | `/me` | — | 200 utilisateur connecté |
| GET | `/products?page=` | — | 200 liste paginée (20) |
| GET | `/clients?page=` | — | 200 liste paginée (20) |
| POST | `/clients` | `{name*, email, phone, company, address, status, user_id (responsable)}` | **201** client |
| GET | `/clients/{id}` | — | 200 |
| PUT | `/clients/{id}` | champs à modifier | 200 |
| DELETE | `/clients/{id}` | — | **204** (supprime aussi ses RDV et achats) |
| GET | `/clients/{id}/purchases` | — | 200 `{client, purchases[], total}` |
| GET | `/appointments` | — | 200 RDV **à venir** (tableau) |
| POST | `/appointments` | `{client_id*, starts_at*, subject*, notes}` | **201** |
| GET | `/appointments/{id}` | — | 200 (avec `client`) |
| PUT | `/appointments/{id}` | `{starts_at, subject, notes}` | 200 |
| DELETE | `/appointments/{id}` | — | **204** |

\* = obligatoire. `starts_at` est au format `YYYY-MM-DD HH:MM:SS` et doit être dans le futur.

### Exemples

Connexion :

```bash
curl -X POST https://crm.infotools.local/api/login -H "Accept: application/json" -H "Content-Type: application/json" -d '{"username":"alice.martin","password":"..."}'
```

```json
{
  "token": "1|HApB4E5mruGDA8LK6MPsMXQG2wmZOvi8hAfC1ZfC3568ebac",
  "user": { "id": 2, "name": "Alice Martin", "email": "alice.martin@corp.local",
            "username": "alice.martin", "role": "commercial", "...": "..." }
}
```

RDV à venir (`GET /api/appointments`), un élément :

```json
{
  "id": 2, "user_id": 2, "client_id": 2,
  "starts_at": "2026-11-20T16:00:00.000000Z",
  "subject": "Découverte des besoins", "notes": null,
  "client": { "id": 2, "name": "Sébastien Chevallier", "company": "Marie Lambert S.A.S." }
}
```

Achats d'un client (`GET /api/clients/3/purchases`), extrait :

```json
{
  "client": { "id": 3, "name": "Hortense Ferrand", "status": "client", "...": "..." },
  "purchases": [
    { "id": 2, "product_id": 2, "quantity": 2, "unit_price": "240.00", "total": 480,
      "purchased_at": "2026-10-17T15:20:54.000000Z",
      "product": { "id": 2, "name": "InfoTools Facturation", "sku": "IT-FACT" } }
  ],
  "total": 6890
}
```

### Codes d'erreur

| Code | Cas | Corps |
|---|---|---|
| 401 | jeton absent ou invalide | `{"message": "Unauthenticated."}` |
| 401 | `/login` : identifiants refusés ou compte hors des groupes AD | `{"message": "Identifiants invalides ou accès réservé aux commerciaux."}` |
| 403 | ressource d'un autre commercial (IDOR) | `{"message": "This action is unauthorized."}` |
| 404 | identifiant inexistant | `{"message": "..."}` |
| 422 | données invalides | `{"message": "...", "errors": {"name": ["Le champ nom contient des caractères interdits (< ou >)."], "status": ["La valeur du champ statut est invalide."]}}` |
| 429 | trop de requêtes | en-tête `Retry-After` (secondes) |

Les dates sont renvoyées en UTC (ISO 8601). Le décalage vers l'heure de Paris se fait côté client, ou en réglant `'timezone'` dans `config/app.php` (actuellement `UTC`).

---

## 12. Sécurité

| Risque | Protection | Fichier | Test |
|---|---|---|---|
| Accès aux données d'un autre (IDOR) | Policies + scopes `visibleTo` + `exists where user_id` | `app/Policies`, modèles, Requests | `IdorTest`, `ManagerAccessTest`, `PortalCrudTest` |
| Injection SQL | Eloquent (requêtes préparées), liste blanche sur l'identifiant | partout | `ValidationTest` |
| Injection LDAP | `ldap_escape()` + liste blanche `[A-Za-z0-9._-]` | `LdapAuthenticator`, `LoginRequest` | `ValidationTest` |
| XSS | `not_regex:/[<>]/` en entrée + échappement Blade `{{ }}` en sortie | Requests, vues | `ValidationTest`, `PortalTest` |
| CSRF | jeton `@csrf` sur chaque formulaire (middleware Laravel) | vues | — |
| Force brute | limitation : 5 connexions/min, API 60/min | `AppServiceProvider` | `ThrottlingTest` |
| Bind LDAP anonyme | mot de passe vide refusé avant tout appel | `LdapAuthenticator` | `LdapRoleTest` |
| Mot de passe en clair sur le réseau | LDAPS ou STARTTLS (échec = refus) | `LdapAuthenticator` | — |
| Fixation de session | `session()->regenerate()` après connexion | `Web\AuthController` | — |
| Traçabilité, répudiation | journal d'audit immuable, connexions tracées | `Auditable`, `AuditLog` | `AuditLogTest` |
| Fuite d'informations | `APP_DEBUG=false` en production ; `password` et `remember_token` cachés du JSON et de l'audit | `.env`, `User::$hidden` | `AuditLogTest` |
| Affectation de masse | `$fillable` sur chaque modèle, `user_id` jamais pris du formulaire d'un commercial | modèles, Requests | `IdorTest` |

---

## 13. Journal d'audit

**Table `audit_logs`**, une ligne par événement :

| Colonne | Contenu |
|---|---|
| `user_id` | auteur de l'action (null si non connecté, ex. échec de connexion) |
| `table_name`, `row_id` | ligne concernée (`clients` / `appointments` / `products` / `purchases`) |
| `action` | `INSERT`, `UPDATE`, `DELETE`, `LOGIN`, `LOGIN_FAILED`, `LOGOUT` |
| `changed` | JSON : `{"after": {...}}` (INSERT), `{"before": {...}, "after": {...}}` (UPDATE, colonnes modifiées seulement), `{"before": {...}}` (DELETE), `{"username": "..."}` (LOGIN_FAILED) |
| `ip` | adresse IP du client |
| `created_at` | horodatage |

Exemple d'UPDATE :

```json
{"before": {"status": "prospect"}, "after": {"status": "client"}}
```

**Fonctionnement :**
- Le trait `App\Models\Concerns\Auditable`, placé sur un modèle, branche les événements Eloquent `created`, `updated` et `deleted` sur `App\Services\AuditLogger`.
- Pour auditer une nouvelle table, il suffit d'ajouter `use Auditable;` dans son modèle.
- Les champs cachés (`$hidden`) et les horodatages ne sont jamais journalisés.
- Le modèle `AuditLog` refuse toute modification ou suppression.

**Limite :** seules les écritures faites **via Eloquent dans cette application** sont tracées. Si l'application C# (mission 1) écrit dans la même base, elle doit journaliser de son côté, ou il faut ajouter des triggers SQL.

**Analyse et export :**
- les 2 requêtes demandées (RDV modifiés plus de 2 fois par semaine, suppressions par utilisateur) sont dans `docs/requetes-audit.sql`, en SQLite avec la variante MySQL ;
- l'export CSV se fait avec `php artisan audit:export` (fichier `storage/app/audit-logs.csv`), ou `php artisan audit:export chemin/fichier.csv`.

---

## 14. Tests et qualité

| Commande | Rôle |
|---|---|
| `php artisan test` | lance les 74 tests (base SQLite en mémoire, AD simulé) |
| `php artisan test --filter=IdorTest` | un seul fichier ou test |
| `composer test:coverage` | couverture (pcov ou Xdebug requis), échoue sous 60 %, rapport HTML dans `docs/rapport/couverture/` |
| `./scripts/run-security-campaign.sh` | campagne complète : produit les logs de preuve dans `docs/rapport/` |
| `vendor/bin/pint` | formate le code au style Laravel |

| Dossier | Contenu |
|---|---|
| `tests/Unit` | `PoliciesTest`, `LdapRoleTest` (sans HTTP ni base) |
| `tests/Feature/Api` | `AuthTest`, `IdorTest`, `ValidationTest`, `ThrottlingTest`, `AuditLogTest`, `ManagerAccessTest`, `ClientAppointmentCrudTest`, `ProductApiTest` |
| `tests/Feature/Web` | `PortalTest`, `PortalCrudTest` |
| `tests/Feature` | `CommercialAuthServiceTest`, `AuditQueriesTest` (requêtes d'analyse + export) |

**Couverture :** 100 % du périmètre API (contrôleurs API, FormRequests, Policies, services). `LdapAuthenticator` est exclu, avec justification dans [couverture.md](couverture.md).

**Règle d'équipe :** toute modification doit garder `php artisan test` au vert. Toute nouvelle fonctionnalité arrive avec ses tests.

---

## 15. Mise en production

Exemple pour un serveur **Debian 13** (PHP 8.4 inclus) avec **Nginx + PHP-FPM**, dans la DMZ. Sous Debian 12, PHP 8.4 s'installe depuis le dépôt `packages.sury.org`.

**1. Paquets**

```bash
apt install nginx git unzip composer php8.4-fpm php8.4-cli php8.4-ldap php8.4-sqlite3 php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip
```

**2. Code et dépendances** (sans les outils de développement)

```bash
git clone https://github.com/mohamed-ali-akir/infotools.git /var/www/infotools
```

```bash
cd /var/www/infotools && composer install --no-dev --optimize-autoloader
```

**3. Configuration**

```bash
cp .env.example .env && php artisan key:generate
```

Puis édite `.env` :
- `APP_ENV=production` et **`APP_DEBUG=false`** ;
- `APP_URL=https://...` ;
- `LDAP_FAKE=false` ;
- les variables `LDAP_*` (de préférence `ldaps://`) ;
- la base de données, voir l'étape 4.

**4. Base de données**

Pour rester en **SQLite** :

```bash
touch database/database.sqlite
```

Pour passer en **MySQL** :

```sql
CREATE DATABASE infotools CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'infotools'@'%' IDENTIFIED BY 'mot-de-passe-fort';
GRANT ALL ON infotools.* TO 'infotools'@'%';
```

puis, dans `.env` :

```
DB_CONNECTION=mysql
DB_HOST=192.168.x.x
DB_PORT=3306
DB_DATABASE=infotools
DB_USERNAME=infotools
DB_PASSWORD=mot-de-passe-fort
```

Ensuite, dans les deux cas :

```bash
php artisan migrate --force
```

Ne lance **pas** le seeder en production : il crée les comptes et les données de test.

**5. Droits sur les fichiers**

```bash
chown -R www-data:www-data storage bootstrap/cache database
```

**6. Optimisation** (à relancer après chaque mise à jour)

```bash
php artisan optimize
```

**7. Nginx** (`/etc/nginx/sites-available/infotools`)

```nginx
server {
    listen 443 ssl;
    server_name crm.infotools.local;
    ssl_certificate     /etc/ssl/certs/crm.crt;
    ssl_certificate_key /etc/ssl/private/crm.key;

    root /var/www/infotools/public;   # SEUL le dossier public est exposé
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known) { deny all; }   # bloque .env, .git...
}
```

```bash
ln -s /etc/nginx/sites-available/infotools /etc/nginx/sites-enabled/ && nginx -t && systemctl reload nginx
```

**8. Pare-feu** (routeur filtrant) : le serveur web doit pouvoir joindre :
- le contrôleur de domaine sur **636** (LDAPS) ou **389** (LDAP + STARTTLS) ;
- MySQL sur **3306** si la base est sur un autre serveur.

**9. Vérification**
- `https://crm.../up` répond 200 ;
- la connexion avec un vrai compte AD fonctionne ;
- `storage/logs/laravel.log` ne contient pas d'erreur.

**Mise à jour d'une installation existante :**

```bash
cd /var/www/infotools && git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan optimize
```

---

## 16. Maintenance et dépannage

**Journaux :**
- erreurs de l'application : `storage/logs/laravel.log` ;
- serveur : `/var/log/nginx/error.log` ;
- actions des utilisateurs : table `audit_logs`.

| Symptôme | Cause probable | Solution |
|---|---|---|
| Tous les utilisateurs refusés à la connexion | AD injoignable, mauvais `LDAP_*`, `LDAP_FAKE` mal réglé | tester avec `ldapsearch` (point 8), vérifier le pare-feu et `.env`, puis `php artisan config:clear` |
| Un utilisateur précis refusé | pas dans le bon groupe AD, ou nom de groupe différent de `LDAP_*_GROUP` | vérifier `memberOf` de son compte |
| `Call to undefined function ldap_connect()` | extension PHP `ldap` absente | installer `php8.4-ldap`, redémarrer PHP-FPM |
| Erreur 500 juste après l'installation | droits sur `storage/` ou `database/`, `APP_KEY` vide | étapes 3 et 5 du point 15 |
| Modification du `.env` sans effet | configuration en cache | `php artisan config:clear` (ou `optimize` en production) |
| « Page expirée » (419) | session expirée (120 min d'inactivité, `SESSION_LIFETIME`) ou cookie bloqué | recharger la page ; vérifier `APP_URL` et HTTPS |
| `Composer detected issues in your platform` | PHP < 8.4 | mettre à jour PHP |
| `Code coverage driver not available` | ni pcov ni Xdebug | installer l'un des deux (uniquement pour mesurer la couverture) |
| `database is locked` (SQLite) | accès concurrents nombreux | passer en MySQL |

**Ajouter une fonctionnalité :** suis l'exercice du [guide Laravel](GUIDE-LARAVEL.md#7-exercice-pour-vérifier-que-tu-as-compris--ajouter-un-champ-ville-aux-clients) : migration, modèle, FormRequest, vue, test. Pense aussi à `use Auditable;` pour toute nouvelle table critique, et à une Policy si les données appartiennent à un utilisateur.

**Sauvegarde :**
- en SQLite, copie le fichier `database/database.sqlite` ;
- en MySQL, utilise `mysqldump infotools`.

Le `.env` doit aussi être sauvegardé, car sans `APP_KEY` les sessions sont perdues. Garde-le dans un coffre de mots de passe, **pas dans git**.

---

## 17. Limites connues et évolutions possibles

| Limite | Évolution proposée |
|---|---|
| Base SQLite (choix de l'équipe pour le développement) ; schéma non encore commun avec l'application C# | passer à MySQL et aligner le schéma avec la mission 1 (`clients`/`customers`, `purchases`/`invoices`) |
| Groupes AD imbriqués non lus (`memberOf` direct seulement) | filtre LDAP `LDAP_MATCHING_RULE_IN_CHAIN` (OID 1.2.840.113556.1.4.1941) |
| Nom du groupe AD des responsables non confirmé par l'équipe SISR | régler `LDAP_MANAGER_GROUP` |
| Audit limité aux écritures faites par cette application | triggers SQL pour couvrir aussi les autres applications |
| Dates de l'API en UTC | régler `'timezone' => 'Europe/Paris'` dans `config/app.php` si les clients le préfèrent |
| Pas de pagination des RDV dans l'API (liste des RDV à venir complète) | ajouter `paginate()` si le volume grandit |
| Pages d'erreur JSON de l'API en anglais (`Unauthenticated.`…) | messages personnalisés dans `bootstrap/app.php` |
