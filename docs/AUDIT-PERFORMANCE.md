# Audit de performance : pourquoi le CRM paraît lent

Audit du 09/12/2026, sur le commit `456c497`. Question posée : « pourquoi le projet est-il aussi lent ? ».

**Conclusion :** le code de l'application est rapide. Sur un environnement sain, une page s'affiche en **15 à 25 ms**, et en **20 à 35 ms** avec 20 000 clients et 100 000 rendez-vous. La lenteur ressentie vient de **l'environnement d'exécution** : PHP sans OPcache, base SQLite qui écrit sur le disque à chaque page (sessions et cache stockés dedans), et Active Directory injoignable. Une seule lenteur vient du code, et seulement avec des milliers de clients (point 5).

## 1. Méthode

- Copie du projet avec le jeu d'essai (`migrate:fresh --seed`), puis un gros jeu de données : 51 commerciaux, 20 000 clients, 100 000 RDV, 100 000 achats, 300 000 lignes d'audit (84 Mo).
- Parcours d'un utilisateur rejoué avec `curl` : connexion, accueil, clients, historique, produits, formulaires, recherche, achats. 11 requêtes, 3 fois par scénario, pour une commerciale et pour la responsable.
- Sonde temporaire (hors dépôt) : nombre, durée et type de chaque requête SQL par page.
- `strace` : nombre d'écritures forcées sur le disque (`fsync`) par page, et simulation d'un disque lent (10 ms par `fsync`, ordre de grandeur d'un PC Windows avec antivirus).
- PHP 8.3.6, SQLite. Les comparaisons de scénarios sont faites sous `strace`, qui ajoute environ 40 ms à chaque page : seuls les écarts entre scénarios comptent.

## 2. Résultats

| Scénario (parcours de 11 pages, moyenne) | Temps par page | Connexion | `fsync` par page |
|---|---:|---:|---:|
| Configuration par défaut (`.env.example`) | 69 ms | 98 ms | 11,0 |
| **OPcache désactivé** | **286 ms** | 304 ms | 11,0 |
| Xdebug chargé (`xdebug.mode=debug`) | 77 ms | 107 ms | 11,0 |
| Xdebug chargé (`develop,debug`) | 83 ms | 113 ms | 11,0 |
| `php artisan optimize` (caches de Laravel) | 57 ms | 100 ms | 11,0 |
| **Disque lent** : configuration par défaut | **172 ms** | **387 ms** | 11,0 |
| Disque lent : SQLite en mode WAL | 103 ms | 132 ms | 5,0 |
| Disque lent : sessions et cache en fichiers | **64 ms** | 124 ms | 0,4 |

| Autre mesure | Résultat |
|---|---|
| Connexion quand l'AD ne répond pas (paquets ignorés, ou serveur bloqué) | **5,0 s** par tentative, puis refus |
| Pages avec 20 000 clients et 100 000 RDV (commerciale et responsable) | 20 à 35 ms |
| « Nouveau RDV » pour la responsable avec 20 000 clients | **688 ms** (SQL : 15 ms) |
| `php artisan audit:analyse` sur 300 000 lignes d'audit | 0,4 s |
| `php artisan audit:export` de 300 000 lignes | 15 s |
| Suite de tests (139 tests) | 3,9 s ; 4,4 s avec Xdebug |
| Couverture | 3,8 s avec pcov ; 8,3 s avec Xdebug |

## 3. Causes, de la plus probable à la moins probable

### Cause 1 : PHP sans OPcache (pages 4 à 5 fois plus lentes)
Sans OPcache, PHP relit et recompile à chaque page les centaines de fichiers de Laravel : 286 ms par page au lieu de 69 ms. **Sous Windows, le PHP téléchargé sur php.net n'active pas OPcache par défaut** (`zend_extension=opcache` est en commentaire dans `php.ini`). Les caches de Laravel (`php artisan optimize`) ne compensent pas : 252 ms sans OPcache.

**Vérifier :** `php -i | findstr /i "opcache.enable"` (Windows) ou `php -i | grep opcache.enable`. Il faut `opcache.enable => On`.
**Corriger :** dans le `php.ini` indiqué par `php --ini`, décommenter `zend_extension=opcache` et mettre `opcache.enable=1`, puis relancer le serveur.

### Cause 2 : SQLite écrit sur le disque à chaque page (×2,5 sur un disque lent)
`.env.example` reprend les réglages par défaut de Laravel : `SESSION_DRIVER=database` et `CACHE_STORE=database`. La session et le compteur de la limitation de débit sont donc stockés **dans le fichier SQLite**. Résultat sur une page :
- 10 à 15 requêtes SQL, dont seulement 2 à 4 pour le CRM lui-même ; les autres servent la session et la limitation de débit ;
- au moins 2 écritures (mise à jour de la session, compteur du limiteur), 9 à la connexion ;
- **11 `fsync` par page**, et un fichier journal créé puis supprimé à chaque écriture (mode `DELETE` de SQLite).

Sur un disque rapide, cela ne coûte presque rien. Sur un PC Windows, chaque `fsync` coûte plusieurs millisecondes, et l'antivirus analyse chaque fichier journal créé. Avec 10 ms par `fsync`, la page passe de 61 à **172 ms**, et la connexion à **387 ms**. Avec sessions et cache en fichiers, on revient à 64 ms : il ne reste que 0,4 `fsync` par page.

**Corriger (poste de développement et démonstration) :** dans `.env`, puis `php artisan config:clear` :
```dotenv
SESSION_DRIVER=file
CACHE_STORE=file
```
Optionnel : exclure le dossier du projet de l'analyse en temps réel de Windows Defender.

### Cause 3 : Active Directory injoignable (5 secondes par connexion)
Avec `LDAP_FAKE=false` (la valeur de `.env.example`) et un AD absent, chaque tentative de connexion attend **5 secondes** (`LDAP_OPT_NETWORK_TIMEOUT` dans `LdapAuthenticator`), puis échoue. C'est le cas tant que l'équipe SISR n'a pas d'AD. Avec `php artisan serve` sous Windows, le serveur ne traite qu'une requête à la fois : pendant ces 5 secondes, **toutes les autres pages attendent aussi**.

**Corriger :** sans AD, `APP_ENV=local` et `LDAP_FAKE=true` dans `.env`, puis `php artisan config:clear`. Avec un AD, vérifier qu'il répond (voir [CONNEXION-AD.md](CONNEXION-AD.md), point 4).

### Cause 4 : Xdebug chargé (+10 à 20 %)
Xdebug ajoute 8 à 14 ms par page, et double le temps de la couverture de code (8,3 s au lieu de 3,8 s avec pcov). C'est mineur, mais ça s'ajoute aux causes précédentes.

**Vérifier :** `php -m | findstr /i xdebug`. **Corriger :** désactiver Xdebug quand on ne débogue pas (dans Herd : Settings, PHP, Xdebug), et utiliser pcov pour la couverture.

### Cause 5 (code) : liste déroulante de « Nouveau RDV » avec beaucoup de clients
Le formulaire charge **tous** les clients visibles dans une liste déroulante (`Web\AppointmentController::create`). Pour la responsable, avec 20 000 clients, la page met 688 ms et pèse plusieurs mégaoctets, alors que le SQL ne prend que 15 ms. Le temps part dans la création de 20 000 objets Eloquent et l'affichage de 20 000 `<option>`. Sortir `old('client_id')` de la boucle ne gagne qu'environ 100 ms.

Ce n'est **pas** visible avec le jeu d'essai (14 clients). Évolution possible si le volume grandit : un champ de recherche avec suggestions, à la place de la liste complète.

## 4. Ce qui n'est pas en cause

- **Requêtes N+1** : aucune. Les relations sont chargées en une requête (`with()`), et le nombre de requêtes par page ne dépend pas du volume.
- **Index** : les listes, recherches et filtres restent entre 20 et 35 ms avec 100 000 RDV (index composites ajoutés le 29/11, le 01/12 et le 05/12).
- **Pagination** : toutes les listes du portail sont paginées ; les listes de l'API sont limitées (20 par page, 100 RDV au plus).
- **Journal d'audit** : une écriture par modification seulement, et les requêtes d'analyse restent rapides avec 300 000 lignes.
- **Démarrage de Laravel** : 131 ms pour une commande artisan, normal.

## 5. Réglages recommandés pour la démonstration

```dotenv
APP_ENV=local
LDAP_FAKE=true
SESSION_DRIVER=file
CACHE_STORE=file
```

```bash
php artisan config:clear
```

Plus OPcache activé dans `php.ini` (cause 1), et Xdebug désactivé (cause 4).

En production (serveur Linux, MySQL), garder une base serveur et OPcache. `SESSION_DRIVER=database` y reste un choix correct : MySQL ne crée pas un fichier par écriture comme SQLite.
