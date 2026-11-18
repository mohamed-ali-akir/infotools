# InfoTools – CRM web des commerciaux (Mission 2 SLAM)

> 📘 **Documentation :** [technique](docs/DOC-TECHNIQUE.md) (installation, architecture, API, déploiement, dépannage) · [utilisateur](docs/DOC-UTILISATEUR.md) (chaque écran en capture).
>
> **Tu découvres Laravel ?** Commence par le [guide de révision](docs/GUIDE-LARAVEL.md) : il explique le trajet d'une requête dans le code, où se trouve chaque exigence du cahier des charges, et propose un exercice. Tout le code est commenté en français.

Application Laravel du projet InfoTools (BTS SIO, AP 2e année) :
- portail web pour les commerciaux et le responsable ;
- API REST, réutilisable par l'application mobile (mission 4).

## Fonctionnalités

- **Connexion par l'Active Directory** (extension PHP `ldap`).
  - Seuls les membres des groupes `Commerciaux` et `Responsables` ont accès. Les noms des groupes se règlent dans `.env`.
- **Accueil personnalisé** : les rendez-vous à venir.
  - Un commercial voit les siens, le responsable voit ceux de toute l'équipe.
- **Actions CRM de base** : ajout, modification et suppression des rendez-vous, des clients et des prospects.
  - Supprimer un client supprime aussi ses RDV et ses achats.
- **Page des produits**, avec prix et stock.
- **Récapitulatif des achats d'un client**, avec le total.
- **Droits**
  - Le **responsable** a accès à tout.
  - Chaque **commercial** n'accède qu'à ses propres données.

## Sécurité

| Mesure | Implémentation |
|--------|----------------|
| Contrôle d'accès / IDOR | `app/Policies`, scopes `visibleTo()` |
| Validation serveur (422) | `app/Http/Requests` |
| Limitation de débit | `AppServiceProvider` : connexion 5/min, API 60/min |
| Journal d'audit | Trait `Auditable` → table `audit_logs` |

Dans le journal d'audit, chaque INSERT, UPDATE et DELETE sur `clients`, `appointments`, `products` et `purchases` est tracé avec :
- l'utilisateur, la table et la ligne ;
- les valeurs avant et après ;
- la date.

Les connexions sont aussi enregistrées (`LOGIN`, `LOGIN_FAILED`, `LOGOUT`). Le journal est en lecture seule.

Les deux requêtes d'analyse sont dans [`docs/requetes-audit.sql`](docs/requetes-audit.sql).

Documents liés :
- [plan de tests de sécurité](docs/plan-tests-securite.md) ;
- [rapport d'exécution](docs/rapport-execution.md) ;
- [couverture](docs/couverture.md).

## Installation (Laravel Herd, SQLite)

Prérequis :
- PHP 8.4 avec les extensions `ldap` et `pdo_sqlite` ;
- Composer.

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

Sous Windows, remplace `cp` par `copy` et `touch database/database.sqlite` par `type nul > database\database.sqlite`.

Avec Herd, le site est disponible sur `http://infotools.test`.

### Comptes de test

Ces comptes fonctionnent quand `LDAP_FAKE=true` (annuaire simulé). Le mot de passe est `password` pour tous.

| Identifiant | Rôle |
|-------------|------|
| `claire.leroy` | responsable |
| `alice.martin` | commercial |
| `bob.durand` | commercial |
| `david.moreau` | commercial |

### Connexion à l'AD réel

Dans `.env` :
1. Mets `LDAP_FAKE=false`.
2. Renseigne `LDAP_HOST`, `LDAP_BASE_DN` et `LDAP_DOMAIN`.
3. Renseigne `LDAP_COMMERCIAL_GROUP` et `LDAP_MANAGER_GROUP`, avec les noms de groupes fournis par l'équipe SISR.

En production, utilise de préférence `ldaps://…:636`, ou bien `LDAP_TLS=true`. Si TLS échoue, la connexion est refusée.

## API (jeton Sanctum)

| Méthode | Route | Rôle |
|---------|-------|------|
| POST | `/api/login` | `{username, password}` → `{token, user}` |
| POST | `/api/logout` | révoque les jetons |
| GET | `/api/me` | utilisateur connecté |
| GET | `/api/products` | catalogue |
| GET, POST | `/api/clients` | liste, création |
| GET, PUT, DELETE | `/api/clients/{id}` | détail, modification, suppression (cascade) |
| GET | `/api/clients/{id}/purchases` | achats et total |
| GET, POST | `/api/appointments` | RDV à venir, création |
| GET, PUT, DELETE | `/api/appointments/{id}` | détail, modification, suppression |

Pour chaque appel, envoie l'en-tête `Authorization: Bearer <token>` et l'en-tête `Accept: application/json`.

## Tests

```bash
php artisan test
```

Pour la couverture (pcov ou Xdebug requis) :

```bash
composer test:coverage
```

La campagne complète, qui génère les preuves dans `docs/rapport/` :

```bash
./scripts/run-security-campaign.sh
```

Pour exporter le journal d'audit en CSV :

```bash
php artisan audit:export
```

## Organisation du code

```
app/Http/Controllers/Api   API JSON (mobile, intégrations)
app/Http/Controllers/Web   portail Blade
app/Http/Requests          règles de validation (partagées API / web)
app/Policies               droits (commercial propriétaire, responsable)
app/Models/Concerns        trait Auditable
app/Services               authentification AD, journal d'audit
docs/                      plan et rapport de tests, couverture, requêtes d'audit
```
