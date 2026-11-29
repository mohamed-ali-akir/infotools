# InfoTools : CRM web des commerciaux (Mission 2 SLAM)

[![Tests](https://github.com/mohamed-ali-akir/infotools/actions/workflows/tests.yml/badge.svg)](https://github.com/mohamed-ali-akir/infotools/actions/workflows/tests.yml)

Application **Laravel** du projet InfoTools (BTS SIO, AP 2e année) :
- un **portail web** pour les commerciaux et leur responsable ;
- une **API REST** pour l'application mobile (mission 4).

## Documentation

| Document | Pour qui | Contenu |
|---|---|---|
| [Documentation utilisateur](docs/DOC-UTILISATEUR.md) | commerciaux, responsable | chaque action, écran par écran, avec captures |
| [Documentation technique](docs/DOC-TECHNIQUE.md) | développeurs, administrateurs | architecture, installation, `.env`, base, AD, API, sécurité, mise en production, dépannage |
| [Guide Laravel pour débutants](docs/GUIDE-LARAVEL.md) | camarades qui découvrent Laravel | trajet d'une requête dans le code, lexique, exercice |
| [Rapport d'exécution des tests](docs/rapport-execution.md) | jury | campagne de sécurité, couverture, preuves (`docs/rapport/`) |
| [Préparation à l'oral](docs/PREPARATION-ORAL.md) et [exercices](docs/EXERCICES.md) | moi, camarades | démonstration, questions du jury, exercices corrigés |
| [Schéma commun](docs/SCHEMA-COMMUN.md) | groupe (missions 1 à 4) | une base partagée, vues pour l'application C#, décisions à prendre |
| [Dossier de projet](docs/dossier-projet/) | groupe | modèles : Gantt, compte rendu de réunion, devis de la mission 2 |

Les versions PDF de ces documents sont dans [`docs/pdf/`](docs/pdf/). Tout le code est commenté en français.

## Fonctionnalités

- **Connexion par l'Active Directory** (LDAPS / STARTTLS), réservée aux groupes `Commerciaux` et `Responsables`, sous-groupes compris. Testée sur un vrai contrôleur de domaine.
- **Accueil** avec les rendez-vous à venir, **historique** des rendez-vous passés.
- **Rendez-vous, clients et prospects** : ajout, modification, suppression, recherche et filtre.
- **Catalogue des produits** et **récapitulatif des achats** d'un client.
- **Droits :** le responsable voit tout, un commercial uniquement ses données.
- **Sécurité :**
  - protection IDOR par Policies ;
  - validation serveur ;
  - limitation de débit ;
  - jetons d'API expirant après 8 h ;
  - en-têtes de sécurité HTTP (CSP…) ;
  - **journal d'audit** de chaque création, modification et suppression (avec les valeurs avant/après) et de chaque tentative d'accès refusée.

## Démarrage rapide (Laravel Herd, SQLite)

Prérequis : PHP 8.4 ou plus (extensions `ldap`, `pdo_sqlite`) et Composer.

```bash
composer install
```

```bash
cp .env.example .env && php artisan key:generate
```

```bash
touch database/database.sqlite && php artisan migrate:fresh --seed
```

```bash
php artisan test
```

Sous Windows, `cp` devient `Copy-Item` et `touch` devient `New-Item database\database.sqlite -ItemType File`.

`.env.example` livre `LDAP_FAKE=false`, la valeur sûre. Pour tester sans Active Directory sur ton poste, mets `LDAP_FAKE=true` dans `.env` puis lance `php artisan config:clear` (l'annuaire simulé est refusé si `APP_ENV=production`).

Ouvre ensuite `http://infotools.test`. Avec l'annuaire simulé, le mot de passe est `password` pour :
- `claire.leroy` (responsable) ;
- `alice.martin`, `bob.durand`, `david.moreau` (commerciaux).

Pour le vrai AD, la configuration et la mise en production, voir la [documentation technique](docs/DOC-TECHNIQUE.md).

## Qualité

| Indicateur | Valeur |
|---|---|
| Tests automatisés | 94 : 88 partout, 1 sur MySQL (vues partagées), 5 sur un AD réel |
| Couverture du périmètre API | **100 %** (exigence : 60 %) |
| Bases de données vérifiées | SQLite, MySQL 8, MariaDB 10.11 |
| Intégration continue | GitHub Actions à chaque push (PHP 8.4, Pest, SQLite + MySQL) |

## Commandes utiles

| Commande | Rôle |
|---|---|
| `php artisan test` | tests |
| `composer test:coverage` | couverture (pcov ou Xdebug) |
| `./scripts/run-security-campaign.sh` | campagne de tests, logs dans `docs/rapport/` |
| `./scripts/preuves-securite.sh` | attaques réelles contre l'application lancée |
| `php artisan audit:analyse` | résultats des 3 requêtes d'analyse de l'audit |
| `php artisan audit:export` | export CSV du journal d'audit |
| `php artisan route:list --except-vendor` | toutes les routes |
