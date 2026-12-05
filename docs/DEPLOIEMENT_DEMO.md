# Déployer la démonstration sur alwaysdata

Ce guide met en ligne une **instance de démonstration** du CRM, à montrer à un recruteur ou à un jury. Elle est **séparée** de toute vraie installation : elle n'interroge aucun Active Directory et ne contient que des données fictives.

> **État de ce guide.** Il a été écrit à partir de la documentation d'alwaysdata et du code du dépôt, mais n'a **pas été rejoué** sur un compte réel. Les noms des menus de l'interface d'alwaysdata peuvent différer légèrement : en cas d'écart, suis la [documentation d'alwaysdata](https://help.alwaysdata.com/).

## Comment fonctionne la démo

Le CRM authentifie normalement par l'Active Directory et ne stocke jamais de mot de passe. Une démo hébergée n'a pas d'AD. Avec `DEMO_MODE=true` :

- l'annuaire est remplacé par `DemoLdapAuthenticator` : trois comptes `demo.*` existent **en base**, avec les vrais rôles de l'application ;
- chaque compte a un **mot de passe aléatoire** (16 caractères), haché en base, **affiché une seule fois dans la console** quand tu lances le seeder. Il n'est écrit ni dans le code, ni dans un journal, ni dans un fichier ;
- sans `DEMO_MODE=true`, le seeder de démonstration ne crée rien et l'annuaire de démo n'est pas utilisé (testé par `tests/Feature/DemoSeederTest.php`).

| Compte | Rôle |
|---|---|
| `demo.responsable` | responsable : voit toute l'équipe |
| `demo.commercial1`, `demo.commercial2` | commerciaux : chacun avec 3 clients, des rendez-vous et des achats |

`DEMO_MODE` est incompatible avec `LDAP_FAKE=true` (l'application refuse de démarrer la connexion). **Ne jamais mettre `DEMO_MODE=true` sur une vraie installation** : plus personne ne pourrait s'y connecter avec son compte AD.

## Ce qu'il te faut

- un compte alwaysdata (l'offre gratuite suffit : 100 Mo de stockage, accès SSH, PHP) : **à créer toi-même** sur https://www.alwaysdata.com ;
- une clé SSH sur ton poste (`ssh-keygen -t ed25519`) ;
- le dépôt public sur GitHub (le serveur le clone sans identifiant).

Dans la suite, `moncompte` est le nom de ton compte alwaysdata.

## 1. Activer l'accès SSH

Dans l'administration d'alwaysdata (menu **Accès distant > SSH**) :
1. active l'accès SSH pour ton utilisateur ;
2. ajoute ta **clé publique** (`~/.ssh/id_ed25519.pub`) dans les clés autorisées.

Test : `ssh moncompte@ssh-moncompte.alwaysdata.net`. Vérifie dans la console la version de PHP en ligne de commande (`php -v`) : le projet demande **PHP 8.4 ou plus** (`composer.json`).

## 2. Récupérer le code

Sur le serveur, en SSH :

```bash
git clone https://github.com/mohamed-ali-akir/infotools.git ~/infotools
```

```bash
cd ~/infotools && composer install --no-dev --optimize-autoloader
```

Si la commande `composer` n'existe pas, télécharge `composer.phar` depuis https://getcomposer.org/download/ (en vérifiant l'empreinte indiquée sur cette page) et remplace `composer` par `php composer.phar`. Si le quota de 100 Mo est dépassé (`du -sh ~/infotools`), passe à une offre payante.

## 3. Créer le site web

Dans l'administration (menu **Web > Sites > Ajouter un site**) :

| Réglage | Valeur |
|---|---|
| Type | **PHP** |
| Version de PHP | 8.4 ou plus (réglable dans le site, au besoin dans **Web > Configuration**) |
| Adresse | `moncompte.alwaysdata.net` (ou ton domaine) |
| Dossier racine | `/home/moncompte/infotools/public` : **le dossier `public/`, jamais la racine du projet** (sinon `.env` serait téléchargeable) |
| HTTPS | activé, avec redirection de HTTP vers HTTPS (certificat Let's Encrypt automatique sur `*.alwaysdata.net`) |

Le dossier `public/` contient un `.htaccess` qui redirige toutes les requêtes vers `index.php` (réécriture Apache, prise en charge par les sites PHP d'alwaysdata).

## 4. Configurer l'application

```bash
cd ~/infotools && cp .env.example .env && php artisan key:generate
```

```bash
chmod 600 .env && touch database/database.sqlite
```

Édite `.env` (`nano .env`) et règle **ces variables** :

| Variable | Valeur | Remarque |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | à `true`, les erreurs montreraient le code et les chemins |
| `APP_URL` | `https://moncompte.alwaysdata.net` | |
| `DEMO_MODE` | `true` | **la variable qui active la démo** |
| `LDAP_FAKE` | `false` | incompatible avec `DEMO_MODE` |
| `DB_CONNECTION` | `sqlite` | déjà la valeur par défaut |
| `DB_DATABASE` | `/home/moncompte/infotools/database/database.sqlite` | chemin absolu |

`APP_KEY` est rempli par `key:generate` : ne le partage jamais. Aucune autre variable n'est un secret. Le fichier `.env` n'est pas versionné (`.gitignore`).

## 5. Créer la base et les comptes de démonstration

```bash
cd ~/infotools && php artisan migrate --force
```

```bash
php artisan db:seed --class=DemoSeeder --force
```

La console affiche un tableau avec les trois identifiants et leurs mots de passe. **Note-les maintenant** : ils ne seront plus jamais affichés. Relancer la commande les remplace par de nouveaux (les clients et rendez-vous existants sont conservés).

Si tu vois « DEMO_MODE n'est pas à true », corrige `.env`, puis `php artisan config:clear` et relance.

## 6. Vérifier

1. Ouvre `https://moncompte.alwaysdata.net` : la page de connexion s'affiche.
2. Connecte-toi avec `demo.commercial1` et son mot de passe : tu vois 3 clients.
3. Connecte-toi avec `demo.responsable` : tu vois les clients des deux commerciaux.
4. Essaie `demo.commercial1` avec le mot de passe `password` : refusé.

## 7. Mettre à jour

À la main, en SSH :

```bash
cd ~/infotools && git fetch origin main && git checkout --detach origin/main && bash scripts/deploy-demo.sh
```

Après un déploiement par le workflow ci-dessous, le serveur est en **HEAD détaché** (il déploie un SHA précis) : un simple `git pull --ff-only` échouerait. `git fetch origin main && git checkout --detach origin/main` fonctionne dans les deux cas. Si tu préfères suivre la branche : `git checkout main && git pull --ff-only`.

Le script refuse de s'exécuter si `DEMO_MODE=true` est absent de `.env` : il ne peut pas toucher une vraie installation par erreur.

### Automatiquement depuis GitHub (facultatif)

Le workflow `.github/workflows/deploy-demo.yml` fait la même chose en un clic (onglet **Actions > Déploiement démo > Run workflow**). Il reste **inactif tant que les secrets ne sont pas créés** : sans eux, il se termine en vert sans rien déployer.

1. Crée une clé **dédiée** au déploiement : `ssh-keygen -t ed25519 -f demo_key -N ""` ; ajoute `demo_key.pub` aux clés autorisées d'alwaysdata, puis supprime les deux fichiers de ton poste une fois les secrets créés (étape 3).
2. Relève l'empreinte du serveur : `ssh-keyscan -t ed25519 ssh-moncompte.alwaysdata.net` et **compare-la** à celle affichée dans la documentation ou le panneau d'alwaysdata avant de la copier.
3. Dans GitHub : **Settings > Secrets and variables > Actions > New repository secret**, cinq secrets :

| Secret | Contenu |
|---|---|
| `DEMO_SSH_HOST` | `ssh-moncompte.alwaysdata.net` |
| `DEMO_SSH_USER` | `moncompte` |
| `DEMO_SSH_KEY` | contenu du fichier `demo_key` (clé privée) |
| `DEMO_SSH_KNOWN_HOSTS` | la ligne relevée à l'étape 2 |
| `DEMO_PATH` | `/home/moncompte/infotools` |

Le workflow déploie le commit sélectionné au lancement (`git fetch` du SHA exact, puis `scripts/deploy-demo.sh`). Il est volontairement **manuel** : il ne se lance pas à chaque push.

## Limites et précautions

- Les données sont fictives (générées par les factories), mais la démo est accessible à toute personne qui connaît l'adresse : ne mets **jamais** de vraies données dedans.
- La connexion reste limitée à 5 essais par minute et par identifiant (limitation de débit de l'application).
- Les mots de passe de démonstration sont à communiquer à part (message, oral), pas dans le dépôt, le README ni un fichier de la démo.
- Derrière le proxy d'alwaysdata, l'adresse IP vue par l'application peut être celle du proxy (voir « Limites connues » du README : `trustProxies` n'est pas réglé). Pour une démo, la limitation de débit s'applique alors à tous les visiteurs ensemble.
- Pour repartir de zéro : `php artisan migrate:fresh --force` (supprime toutes les données), puis l'étape 5.
