# Guide de révision : comprendre le projet sans connaître Laravel

Ce guide explique comment fonctionne le CRM web de la mission 2, pour quelqu'un qui n'a jamais fait de Laravel. Lis-le dans l'ordre, en ouvrant les fichiers cités à côté. Tout le code est commenté en français.

---

## 1. Laravel en 2 minutes

Laravel est un **framework PHP** : une boîte à outils qui évite de tout réécrire (connexion à la base, sessions, validation des formulaires, sécurité…). Il suit le modèle **MVC** :

| Lettre | Rôle | Dans le projet |
|---|---|---|
| **M**odèle | une classe PHP = une table de la base | `app/Models/` (`Client`, `Appointment`…) |
| **V**ue | le HTML affiché | `resources/views/` (fichiers `.blade.php`) |
| **C**ontrôleur | reçoit la requête, appelle les modèles, renvoie la vue ou du JSON | `app/Http/Controllers/` |

Autour de ces trois couches, Laravel ajoute des « gardiens » qui passent **avant** le contrôleur : les **middlewares** (es-tu connecté ?), les **FormRequests** (les données sont-elles valides ?) et les **Policies** (as-tu le droit ?).

---

## 2. Carte des dossiers (ce qui compte vraiment)

```
app/
  Models/                 tables de la base (Eloquent)
    Concerns/Auditable.php  journalisation automatique INSERT/UPDATE/DELETE
  Http/
    Controllers/Api/      contrôleurs qui renvoient du JSON (application mobile)
    Controllers/Web/      contrôleurs qui renvoient des pages HTML (portail)
    Requests/             règles de validation des formulaires
    Resources/            format JSON renvoyé par l'API (champs exposés)
  Policies/               droits d'accès (qui peut voir / modifier / supprimer quoi)
  Services/               logique métier : connexion AD, journal d'audit
  Providers/AppServiceProvider.php   réglages au démarrage (AD réel ou simulé, limites de débit)
routes/
  web.php                 URL du portail → contrôleur
  api.php                 URL de l'API (/api/v1/...) → contrôleur
  console.php             commandes « php artisan ... » perso (export de l'audit)
resources/views/          pages HTML (Blade)
database/
  migrations/             création des tables (le « script SQL » du projet)
  factories/              générateurs de fausses données
  seeders/                jeu d'essai
config/ldap.php           paramètres Active Directory (lus dans .env)
tests/                    tests automatisés (Unit = une classe seule, Feature = vraies requêtes HTTP)
.env                      configuration locale (base, AD, clé) : jamais envoyé sur GitHub
```

Le reste (`vendor/`, `storage/`, `bootstrap/cache`…) est géré par Laravel : on n'y touche pas.

---

## 3. Le trajet d'une requête, pas à pas

**Exemple :** Alice, commerciale, crée un rendez-vous depuis le portail.

1. **Le navigateur envoie** `POST /rendez-vous` avec le formulaire (client, date, objet).
2. **La route** — `routes/web.php`
   `Route::resource('rendez-vous', AppointmentController::class)` associe `POST /rendez-vous` à la méthode `store()`.
3. **Le middleware `auth`** — `routes/web.php`
   Alice n'est pas connectée ? Elle est redirigée vers `/login`.
4. **Le FormRequest** — `app/Http/Requests/StoreAppointmentRequest.php`
   Laravel vérifie les règles :
   - le client existe et **appartient à Alice** (anti-IDOR) ;
   - la date est dans le futur ;
   - l'objet ne contient pas de `<` ni de `>` (anti-XSS).

   Si une règle échoue, Alice revient au formulaire avec les erreurs, et le contrôleur n'est **jamais** exécuté.
5. **Le contrôleur** — `app/Http/Controllers/Web/AppointmentController.php`, méthode `store()`
   Il appelle `$client->scheduleAppointment(...)` (`app/Models/Client.php`), qui crée le RDV et l'attribue au commercial du client. La règle métier est dans le modèle, partagée avec l'API.
6. **Le modèle et l'audit** — `app/Models/Appointment.php` et `app/Models/Concerns/Auditable.php`
   Eloquent fait l'`INSERT` en base. Le trait `Auditable` écrit automatiquement une ligne `INSERT` dans `audit_logs`, avec l'utilisateur, la date et les valeurs.
7. **La réponse**
   Le contrôleur redirige vers `/dashboard` avec le message « Rendez-vous créé. ». La vue `resources/views/dashboard.blade.php` affiche la liste à jour.

**Même chose via l'API (application mobile) :** `POST /api/v1/appointments` avec un jeton.

| Étape | Portail web | API |
|---|---|---|
| Route | `routes/web.php` | `routes/api.php` |
| Middleware | `auth` (session) | `auth:sanctum` (jeton) + `throttle:api` |
| FormRequest | `StoreAppointmentRequest` | **le même** |
| Contrôleur | `Web\AppointmentController` | `Api\AppointmentController` |
| Réponse | redirection vers une page | JSON (`AppointmentResource`) + code 201 |

Validation, droits et audit sont **partagés** entre le web et l'API : ils sont écrits une seule fois.

---

## 4. Où se trouve chaque exigence du cahier des charges

| Exigence | Fichier(s) |
|---|---|
| Connexion via l'Active Directory | `app/Services/Ldap/LdapAuthenticator.php`, `app/Services/CommercialAuthService.php` |
| Accès réservé aux commerciaux et au responsable | `LdapAuthenticator::roleFromGroups()` (groupes AD) |
| Accueil avec les RDV à venir | `Web/PortalController::dashboard()`, `views/dashboard.blade.php` |
| Page des produits | `PortalController::products()`, `views/products.blade.php` |
| Récapitulatif des achats d'un client | `PortalController::purchases()`, `views/clients/purchases.blade.php` |
| Le commercial ne voit que ses données (IDOR) | `app/Policies/*`, scopes `visibleTo()` dans les modèles |
| Le responsable a accès à tout | méthode `before()` des Policies |
| Validation serveur (422) | `app/Http/Requests/*` |
| Limitation de débit (429) | `AppServiceProvider::boot()` et `throttle:` dans les routes |
| Journal d'audit | `Models/Concerns/Auditable.php`, `Services/AuditLogger.php`, table `audit_logs` |
| Requêtes d'analyse de l'audit | `docs/requetes-audit.sql` |
| Tests de sécurité | `tests/Feature/Api/IdorTest.php`, `ValidationTest.php`, `ThrottlingTest.php`, `AuditLogTest.php` |

---

## 5. Lexique

| Mot | Explication |
|---|---|
| **Artisan** | l'outil en ligne de commande de Laravel : `php artisan ...` |
| **Eloquent** | l'ORM : on manipule la base avec des objets PHP au lieu d'écrire du SQL |
| **Migration** | fichier PHP qui crée ou modifie une table, partagé par toute l'équipe via git |
| **Seeder / Factory** | remplissent la base avec des données de test |
| **Route** | association URL + méthode HTTP → méthode de contrôleur |
| **Middleware** | filtre exécuté avant le contrôleur (`auth`, `guest`, `throttle`…) |
| **FormRequest** | classe de validation ; en cas d'erreur, renvoie 422 (API) ou revient au formulaire (web) |
| **Policy** | règles de droits ; `Gate::authorize()` renvoie 403 si refusé |
| **Route model binding** | `{client}` dans l'URL donne directement l'objet `Client` au contrôleur (404 s'il n'existe pas) |
| **Scope** | filtre réutilisable sur un modèle, ex. `Client::visibleTo($user)` |
| **Ressource API** | classe qui choisit les champs renvoyés en JSON (`app/Http/Resources`) |
| **Trait** | bout de code partagé entre classes (`use Auditable;`) |
| **Relation** | lien entre modèles : `hasMany` (un → plusieurs), `belongsTo` (appartient à) |
| **Blade** | moteur de templates : `{{ $x }}` affiche en échappant le HTML (anti-XSS) |
| **CSRF** | attaque par formulaire piégé ; `@csrf` dans chaque formulaire l'empêche |
| **Sanctum** | jetons d'authentification de l'API |
| **Injection de dépendances** | on déclare un paramètre typé, Laravel fournit l'objet tout seul |
| **IDOR** | accéder aux données d'un autre en changeant un identifiant dans l'URL |
| **`.env`** | configuration propre à chaque machine (base, AD…) ; lue avec `env()` dans `config/` |

---

## 6. Commandes utiles

```bash
php artisan migrate:fresh --seed   # recrée la base avec le jeu d'essai
```

```bash
php artisan test                   # lance les tests (SQLite ; + MySQL et AD réel s'ils sont disponibles)
```

```bash
php artisan test --filter=IdorTest # un seul fichier de tests
```

```bash
php artisan route:list             # toutes les URL et leur contrôleur
```

```bash
php artisan tinker                 # console PHP pour tester du code (ex. App\Models\Client::count())
```

```bash
php artisan audit:export           # export CSV du journal d'audit
```

```bash
php artisan audit:analyse          # résultats des 3 requêtes d'analyse du journal
```

```bash
php artisan config:clear           # à lancer après une modification du .env
```

Comptes de test (annuaire simulé : `APP_ENV=local` et `LDAP_FAKE=true` dans `.env`), mot de passe `password` : `claire.leroy` (responsable), `alice.martin`, `bob.durand`, `david.moreau` (commerciaux).

---

## 7. Exercice pour vérifier que tu as compris : ajouter un champ « ville » aux clients

1. **Migration** — crée une **nouvelle** migration (`php artisan make:migration add_city_to_clients_table --table=clients`), ajoute `$table->string('city')->nullable();` dans son `up()` et `$table->dropColumn('city');` dans son `down()`, puis lance `php artisan migrate`. Ne modifie jamais une migration déjà jouée.
2. **Modèle** — ajoute `'city'` dans `$fillable` de `app/Models/Client.php`. Sans ça, la valeur est ignorée.
3. **Validation** — ajoute `'city' => ['nullable', 'string', 'max:100', 'not_regex:/[<>]/'],` dans `StoreClientRequest`. La modification en hérite toute seule.
4. **Vue** — ajoute un `<label>Ville <input name="city" ...></label>` dans `resources/views/clients/form.blade.php`, et une colonne dans `clients/index.blade.php`.
5. **Test** — dans `tests/Feature/Api/ClientAppointmentCrudTest.php`, crée un client avec une ville et vérifie qu'elle est enregistrée. Lance `php artisan test`.

Tu n'as rien à faire côté sécurité ni côté audit : les Policies protègent déjà la ligne, et le trait `Auditable` journalisera la nouvelle colonne automatiquement.
