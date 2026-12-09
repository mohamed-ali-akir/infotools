# InfoTools : CRM web des commerciaux (Mission 2 SLAM)

[![Tests](https://github.com/mohamed-ali-akir/infotools/actions/workflows/tests.yml/badge.svg)](https://github.com/mohamed-ali-akir/infotools/actions/workflows/tests.yml)

Application **Laravel** qui permet aux commerciaux d'InfoTools de suivre leurs clients, prospects et rendez-vous, avec une connexion par l'Active Directory de l'entreprise. Projet de BTS SIO SLAM (AP 2e année) :
- un **portail web** pour les commerciaux et leur responsable ;
- une **API REST** pour l'application mobile (mission 4).

![Accueil d'une commerciale : ses prochains rendez-vous](docs/images/03-accueil-commercial.png)

## Ce que fait l'application

- **Connexion par l'Active Directory** (LDAPS ou STARTTLS), réservée aux groupes `Commerciaux` et `Responsables`, sous-groupes compris. Testée sur un vrai contrôleur de domaine (Samba AD).
- **Accueil** avec les rendez-vous à venir, **historique** des rendez-vous passés.
- **Rendez-vous, clients et prospects** : ajout, modification, suppression, recherche et filtre par statut.
- **Catalogue des produits** et **récapitulatif des achats** d'un client.
- **Droits** : le responsable voit tout et attribue chaque client qu'il crée à un commercial ; un commercial ne voit que ses données.
- **Journal d'audit** de chaque création, modification et suppression (qui, quand, quoi, valeurs avant et après), des connexions et des accès refusés, avec 3 requêtes d'analyse et un export CSV.
- **API REST v1** avec jetons Sanctum qui expirent après 8 h.

## Stack

| Couche | Outil | Version |
|---|---|---|
| Langage | PHP | 8.4 (extensions `ldap`, `pdo_sqlite` ou `pdo_mysql`) |
| Framework | Laravel | 13.44 |
| Jetons de l'API | Laravel Sanctum | 4.5 |
| Base de données | SQLite (développement), MySQL 8 ou MariaDB 10.11 | — |
| Annuaire | Active Directory (LDAPS port 636, ou STARTTLS) | — |
| Tests | Pest sur PHPUnit | 5.3 / 13.4 |
| Style du code | Laravel Pint | 1.32 |
| Intégration continue | GitHub Actions | — |

Pas de Node.js : le CSS est écrit directement dans le gabarit Blade.

## Démarrer (Laravel Herd ou `php artisan serve`, SQLite)

```bash
composer install
```

```bash
cp .env.example .env && php artisan key:generate
```

`.env.example` livre les valeurs sûres d'un serveur (`APP_ENV=production`, `LDAP_FAKE=false`). Sur ton poste, mets dans `.env` :

```dotenv
APP_ENV=local
LDAP_FAKE=true
```

```bash
touch database/database.sqlite && php artisan migrate:fresh --seed
```

Sous Windows, `cp` devient `Copy-Item` et `touch` devient `New-Item database\database.sqlite -ItemType File`.

**Se connecter sans Active Directory.** `LDAP_FAKE=true` active l'annuaire simulé. Après toute modification de `.env` :

```bash
php artisan config:clear
```

L'annuaire simulé est refusé hors `APP_ENV=local` (et `testing` pour les tests). Avec lui, le mot de passe est `password` pour :
- `claire.leroy` (responsable) ;
- `alice.martin`, `bob.durand`, `david.moreau` (commerciaux, chacun avec des clients, des rendez-vous et des achats).

Ouvre ensuite `http://infotools.test` avec Herd, ou lance `php artisan serve` et ouvre `http://localhost:8000`. Pour un vrai AD, la configuration et la mise en production, voir la [documentation technique](docs/DOC-TECHNIQUE.md).

## Tests

```bash
php artisan test
```

139 tests : 133 tournent partout, 1 seulement sur MySQL (vues partagées avec l'application C#), 5 seulement contre un AD réel (`tests/Feature/LdapIntegrationTest.php`, à lancer avec les variables `LDAP_TEST_*`, voir `scripts/samba-ad-test.sh`).

Ils couvrent :
- les droits (IDOR, responsable, réattribution d'un client) ;
- la validation (422, injections SQL et LDAP, XSS) ;
- la limitation de débit (429) et le jeton CSRF du portail (419) ;
- l'expiration et la révocation des jetons ;
- les en-têtes de sécurité ;
- le journal d'audit et ses requêtes d'analyse ;
- le retour arrière des migrations (SQLite, et MySQL en CI) ;
- les garde-fous de l'annuaire (TLS obligatoire hors poste local, annuaire simulé interdit hors poste local et tests).

La CI lance aussi les tests sur MySQL 8, `composer audit`, Pint (`pint --test`) et la mesure de couverture. La couverture est mesurée sur le **périmètre API** fixé par le cahier des charges : contrôleurs API, middleware, FormRequests, ressources, Policies et services. Ce périmètre est couvert à **100 %** (exigence : 60 %). Les contrôleurs du portail et les modèles sont hors de cette mesure, mais testés par les tests Feature. Le détail et la justification sont dans [docs/couverture.md](docs/couverture.md).

## Architecture

```
Navigateur ── session ──> routes/web.php ─┐
Appli mobile ─ jeton ───> routes/api.php ─┼─> FormRequests (validation) ─> Policies (droits)
                                          └─> Modèles Eloquent + trait Auditable ─> SQLite / MySQL
                                              CommercialAuthService ─> Active Directory (LDAPS)
```

Le portail et l'API partagent les mêmes règles de validation, de droits, de logique métier et d'audit : seul le format de réponse change (HTML ou JSON). L'annuaire est derrière une interface (`LdapAuthenticatorInterface`) : le vrai AD ou l'annuaire simulé, selon `LDAP_FAKE`. Détails et schémas : [documentation technique](docs/DOC-TECHNIQUE.md).

## Sécurité

- Mot de passe vérifié par l'AD seulement, jamais stocké ; LDAPS ou STARTTLS obligatoire hors `APP_ENV=local`.
- Accès réservé aux groupes AD configurés (nom du groupe ou DN complet).
- Protection IDOR par Policies sur chaque action, et accès refusés à un client ou un RDV existant journalisés (`ACCESS_DENIED`). À la création, un client ou un commercial interdit est refusé par la validation (422), sans ligne d'audit.
- Validation serveur de chaque champ (FormRequests), échappement Blade contre le XSS.
- Limitation de débit : 5 essais de connexion par minute pour un même identifiant depuis une même adresse IP, 20 par minute par adresse IP tous identifiants confondus, 60 requêtes d'API et 120 pages du portail par minute par utilisateur.
- Jetons d'API qui expirent après 8 h, révoqués à la déconnexion, purgés chaque nuit.
- En-têtes HTTP (CSP, HSTS, `X-Frame-Options`…) ; en production, liens générés en HTTPS et cookie de session « secure ». La redirection de HTTP vers HTTPS est à régler sur le serveur web.
- `.env.example` sûr par défaut : `APP_ENV=production`, `APP_DEBUG=false`, `LDAP_FAKE=false`, LDAPS.
- Audit OWASP Top 10 (2025) assisté par IA : [docs/OWASP.md](docs/OWASP.md), revue IA sur chaque PR.

## Conformité au cahier des charges (mission 2)

| Exigence | Réalisation | Preuve |
|---|---|---|
| Authentification par l'AD, accès réservé aux commerciaux | Bind LDAPS/STARTTLS sur l'AD, accès aux seuls membres du groupe `Commerciaux` ; le groupe `Responsables` est aussi admis, car la consigne générale dit que « le responsable a accès à tout ». Tout autre compte de l'AD (développeurs, administrateurs…) est refusé | `AuthTest`, `LdapRoleTest`, `LdapIntegrationTest` (AD réel) ; [connexion à l'AD du groupe](docs/CONNEXION-AD.md) |
| Portail avec accueil personnalisé sur les RDV à venir | Accueil = RDV à venir de l'utilisateur connecté | `PortalTest` |
| Page des produits | `/produits` et `GET /api/v1/products` | `PortalTest`, `ProductApiTest` |
| Récapitulatif des achats d'un client | `/clients/{id}/achats` et `GET /api/v1/clients/{id}/purchases`, avec total | `PortalTest`, `ManagerAccessTest` |
| Tests ≥ 60 % sur le périmètre API (contrôleurs API, FormRequests, Policies, services) | **100 %**. Ces classes ne s'exécutent qu'à travers une requête HTTP : elles sont testées par des tests Feature (ceux que le cahier des charges demande pour la sécurité), et les Policies et règles de l'annuaire aussi par des tests unitaires isolés (`tests/Unit`) | [couverture.md](docs/couverture.md) (classes incluses / exclues) |
| 1. Contrôle d'accès / IDOR | Policies actives sur chaque action, listes filtrées par propriétaire | `IdorTest` (10), `ManagerAccessTest` (8) |
| 2. Validation serveur (422, injection, XSS) | FormRequests sur chaque saisie | `ValidationTest` (10) |
| 3. Limitation de débit | connexion : 5/min par identifiant et IP, 20/min par IP ; API : 60/min ; portail : 120/min | `ThrottlingTest` (4) |
| 4. Logs d'audit en base | table `audit_logs` avec les champs minimum demandés : `user_id`, `table_name`, `row_id`, `action` (INSERT/UPDATE/DELETE), `changed` (avant → après) et `timestamp`, plus `ip`. `timestamp` est une colonne calculée par la base, toujours égale à `created_at` (nom utilisé par Laravel) | `AuditLogTest` (11) |
| Tables critiques (customers, appointments, invoices, products/stock) | Noms Laravel `clients`, `appointments`, `purchases` (lignes facturées), `products` (avec `stock`), toutes journalisées. Pour l'application C#, des vues SQL les exposent sous les noms du cahier des charges (`customers`, `invoice_lines`) | `SharedSchemaTest` (MySQL), [schéma commun](docs/SCHEMA-COMMUN.md) |
| 2 requêtes d'analyse de l'audit | 3 requêtes : RDV modifiés plus de 2 fois par semaine, suppressions par utilisateur, accès refusés par utilisateur | `AuditQueriesTest`, `php artisan audit:analyse` |
| Export des logs d'audit | `php artisan audit:export` (CSV lisible dans Excel) | `AuditQueriesTest` |
| Plan et rapport de tests de sécurité, au moins 3 tests Feature/HTTP | [plan](docs/plan-tests-securite.md), [rapport d'exécution](docs/rapport-execution.md) ; 24 tests dédiés à l'IDOR, la validation et la limitation de débit | `docs/rapport/` |
| Jeu d'essai multi-commerciaux | 1 responsable, 3 commerciaux avec clients, RDV et achats | `DatabaseSeeder`, `database/sql/jeu-essai-mysql.sql` |

## Limites connues

- Le schéma commun avec l'application C# (mission 1) reste à décider en groupe : voir [docs/SCHEMA-COMMUN.md](docs/SCHEMA-COMMUN.md).
- Le journal d'audit ne trace que les écritures faites par cette application.
- Les listes de rendez-vous de l'API sont limitées à 100 éléments, sans pagination.
- Les produits et les achats sont en lecture seule ici : ils sont gérés par l'application C#.
- Derrière un proxy inverse, il faudra déclarer le proxy (`trustProxies`) pour que HTTPS et les adresses IP soient bien détectés.
- Le test contre un vrai AD ne tourne pas en CI : il demande un contrôleur de domaine.

## Langues du code

Les noms de classes, de méthodes, de variables et de tests sont en anglais, comme ceux de Laravel. Les commentaires, les textes affichés, les messages d'erreur et la documentation sont en français.

## Documentation

| Document | Pour qui | Contenu |
|---|---|---|
| [Documentation utilisateur](docs/DOC-UTILISATEUR.md) | commerciaux, responsable | chaque action, écran par écran, avec captures |
| [Audit de performance](docs/AUDIT-PERFORMANCE.md) | moi, jury | mesures, causes de lenteur (OPcache, SQLite, AD injoignable), réglages conseillés |
| [Connexion à l'AD du groupe](docs/CONNEXION-AD.md) | moi, équipe SISR | informations à demander au SISR, `.env`, vérifications, dépannage |
| [Documentation technique](docs/DOC-TECHNIQUE.md) | développeurs, administrateurs | architecture, installation, `.env`, base, AD, API, sécurité, mise en production, dépannage |
| [Guide Laravel pour débutants](docs/GUIDE-LARAVEL.md) | camarades qui découvrent Laravel | trajet d'une requête dans le code, lexique, exercice |
| [Rapport d'exécution des tests](docs/rapport-execution.md) | jury | campagne de sécurité, couverture, preuves (`docs/rapport/`) |
| [Préparation à l'oral](docs/PREPARATION-ORAL.md) et [exercices](docs/EXERCICES.md) | moi, camarades | démonstration, questions du jury, exercices corrigés |
| [Déploiement de la démo](docs/DEPLOIEMENT_DEMO.md) | moi | mettre en ligne une instance de démonstration sur alwaysdata (comptes `demo.*`, mots de passe aléatoires) |
| [Schéma commun](docs/SCHEMA-COMMUN.md) | groupe (missions 1 à 4) | une base partagée, vues pour l'application C#, décisions à prendre |
| [Dossier de projet](docs/dossier-projet/) | groupe | modèles : Gantt, compte rendu de réunion, devis de la mission 2 |

Les versions PDF de ces documents ne sont plus dans le dépôt : elles sont générées à chaque [release](https://github.com/mohamed-ali-akir/infotools/releases/latest) (workflow `release.yml`) et jointes à celle-ci. Pour les régénérer soi-même : `node scripts/docs-pdf.js` (marked, mermaid et playwright, voir l'en-tête du script). Le rapport et les journaux de `docs/rapport/` datent de la campagne de tests du 09/12/2026.

### PDF de la dernière release

La première release, `v1.0.0`, est publiée par la CI (`release.yml`) : le tag est posé juste après la fusion, donc ces liens renvoient une erreur 404 jusqu'à sa publication.

[documentation technique](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/DOC-TECHNIQUE.pdf), [documentation utilisateur](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/DOC-UTILISATEUR.pdf), [rapport d'exécution](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/rapport-execution.pdf), [plan de tests de sécurité](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/plan-tests-securite.pdf), [guide Laravel](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/GUIDE-LARAVEL.pdf), [préparation à l'oral](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/PREPARATION-ORAL.pdf), [exercices](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/EXERCICES.pdf), [schéma commun](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/SCHEMA-COMMUN.pdf), [Gantt](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/GANTT.pdf), [devis](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/DEVIS-MISSION2.pdf), [modèle de compte rendu](https://github.com/mohamed-ali-akir/infotools/releases/latest/download/MODELE-COMPTE-RENDU.pdf).

## Commandes utiles

| Commande | Rôle |
|---|---|
| `php artisan test` | tests |
| `composer test:coverage` | couverture (pcov ou Xdebug) |
| `vendor/bin/pint` | mise en forme du code |
| `./scripts/run-security-campaign.sh` | campagne de tests, logs dans `docs/rapport/` |
| `./scripts/preuves-securite.sh` | attaques réelles contre l'application lancée |
| `php artisan audit:analyse` | résultats des 3 requêtes d'analyse de l'audit |
| `php artisan audit:export` | export CSV du journal d'audit (dans `storage/app/`) |
| `php artisan route:list --except-vendor` | toutes les routes |
