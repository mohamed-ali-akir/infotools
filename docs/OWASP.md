# Audit OWASP Top 10 (édition 2025) du CRM InfoTools

| | |
|---|---|
| **Date** | 05/12/2026 |
| **Commit audité** | `5726ddb` (fusion de la PR #14) |
| **Méthode** | audit assisté par IA, relu par l'auteur ; outils : lecture complète du code (routes, contrôleurs, FormRequests, Policies, modèles, services, middleware, vues Blade, configuration, migrations, CI), tests Pest existants, `composer audit` (CI), actionlint 1.7.12, analyse YAML et `bash -n` de chaque bloc `run:` du nouveau workflow, programmes `jq` testés sur une sortie piégée (backticks, apostrophes, `$(`) |
| **Périmètre** | portail web (session), API REST v1 (jetons Sanctum), connexion Active Directory, commandes artisan, CI GitHub Actions |
| **Hors périmètre** | serveur web, proxy inverse, base MySQL de production, contrôleur de domaine, application C# (mission 1) |

Les tests n'ont pas pu être lancés sur le poste de l'audit (PHP absent) : la CI (`tests.yml`) les lance sur SQLite et MySQL 8.

## Synthèse

| Catégorie | Protections principales | Constat le plus grave | Contrôle automatique |
|---|---|---|---|
| A01 Contrôle d'accès défaillant | Policies + scopes `visibleTo`, validation anti-IDOR | faible (CORS par défaut) | `IdorTest`, `ManagerAccessTest`, `PoliciesTest` |
| A02 Mauvaise configuration de sécurité | en-têtes, `.env.example` sûr, garde-fous AD | **élevée, corrigée** (annuaire simulé) puis moyenne (proxy) | `SecurityHeadersTest`, `LdapTlsTest` |
| A03 Chaîne d'approvisionnement logicielle | `composer.lock`, `composer audit`, actions épinglées par SHA, Dependabot | faible (ni Gitleaks ni analyse statique) | `composer audit` (CI), Dependabot |
| A04 Défaillances cryptographiques | LDAPS/STARTTLS obligatoire, HTTPS forcé, jetons hachés | faible (vérification du certificat AD implicite) | `LdapTlsTest` |
| A05 Injection | Eloquent lié, `ldap_escape`, listes blanches, Blade échappé | faible (résiduel) | `ValidationTest`, `ArrayInputTest`, `SearchAndHistoryTest` |
| A06 Conception non sécurisée | droits dans une seule couche, transactions | moyenne (achats supprimés en cascade) | `ClientAppointmentCrudTest` |
| A07 Défaillances d'authentification | AD seul juge, limiteurs, session régénérée, jetons 8 h | moyenne (droits AD non revérifiés) | `AuthTest`, `ThrottlingTest`, `PortalProtectionTest` |
| A08 Intégrité des logiciels ou des données | journal en lecture seule, `$fillable`, CSRF | moyenne (journal effaçable en SQL) | `AuditLogTest` |
| A09 Journalisation et alerte | journal d'audit complet, `ACCESS_DENIED` | moyenne (aucune alerte) | `AuditLogTest`, `AuditQueriesTest` |
| A10 Conditions exceptionnelles | erreurs JSON propres, entrées en tableau, refus par défaut | moyenne (audit hors transaction) | `ApiErrorsTest`, `ArrayInputTest` |

**Constats : 0 critique, 1 élevé (corrigé), 5 moyens, 8 faibles.** Les moyens et faibles restent ouverts, avec une piste chacun.

| Id | Catégorie | Gravité | Constat | État |
|---|---|---|---|---|
| E1 | A02 / A07 | élevée | annuaire simulé accepté hors production (liste noire), et `.env.example` livré en `APP_ENV=local`, autorisé par la liste blanche | **corrigé** |
| M1 | A02 | moyenne | proxy inverse non déclaré | ouvert |
| M2 | A07 | moyenne | retrait d'un groupe AD sans effet avant 8 h | ouvert |
| M3 | A06 | moyenne | un commercial efface les achats d'un client | ouvert |
| M4 | A10 / A09 | moyenne | écritures non transactionnelles avec leur ligne d'audit | ouvert |
| M5 | A09 / A08 | moyenne | aucune alerte, journal effaçable hors application | ouvert |
| F1 | A02 | faible | CSP `style-src 'unsafe-inline'` | ouvert |
| F2 | A02 | faible | `.env.example` en `LOG_LEVEL=debug` (`APP_ENV=local` corrigé avec E1) | ouvert |
| F3 | A04 | faible | vérification du certificat AD non imposée par le code | ouvert |
| F4 | A03 | faible | ni détection de secrets ni analyse statique en CI | ouvert |
| F5 | A10 | faible | échec de recherche LDAP → erreur 500, AD injoignable non journalisé | ouvert |
| F6 | A01 | faible | CORS par défaut (`*`) sur l'API | ouvert |
| F7 | A07 | faible | pas de second facteur | ouvert |
| F8 | A05 | faible | `whereRaw` (sûr aujourd'hui) | à surveiller |

---

## A01 Contrôle d'accès défaillant

**Ce qui protège**
- Policies sur chaque action unitaire : `Gate::authorize` dans `app/Http/Controllers/Api/ClientController.php:52,68,77`, `Api/AppointmentController.php:43,72`, `Web/ClientController.php:56,72`, `Web/AppointmentController.php:53,70`, `Web/PortalController.php:43` ; `authorize()` des modifications dans `app/Http/Requests/UpdateClientRequest.php:16-19` et `UpdateAppointmentRequest.php:11-14`.
- Règle de propriété unique : `app/Policies/ClientPolicy.php:24-44`, `AppointmentPolicy.php:24-44` (le responsable passe par `before()`).
- Listes filtrées par `scopeVisibleTo` : `app/Models/Client.php:69-72`, `Appointment.php:25-28`.
- Anti-IDOR à la création : `client_id` limité aux clients du commercial (`StoreAppointmentRequest.php:25-26`), `user_id` interdit au commercial (`missing`) et limité aux commerciaux pour le responsable (`StoreClientRequest.php:41-43`).
- Pas d'élévation de rôle par formulaire : `role` absent de `$fillable` (`app/Models/User.php:37`), rôle lu dans l'AD (`CommercialAuthService.php:47`).
- Réattribution : les RDV suivent le client (`Client.php:55-60`), l'ancien commercial perd l'accès.

**Ce qui manque**
- **F6 (faible)** : pas de `config/cors.php`, donc la configuration par défaut de Laravel (`*` sur `api/*`). L'API n'utilise pas de cookie, donc un site tiers ne peut rien faire sans jeton. *Piste* : publier `config/cors.php` limité aux origines connues si un client web appelle un jour l'API.

**Contrôle** : `tests/Feature/Api/IdorTest.php` (10 tests), `ManagerAccessTest.php`, `tests/Unit/PoliciesTest.php`, `tests/Feature/Web/PortalTest.php`.

## A02 Mauvaise configuration de sécurité

**Ce qui protège**
- En-têtes sur toutes les réponses : `app/Http/Middleware/SecurityHeaders.php:19-34` (CSP `script-src 'self'`, `frame-ancestors 'none'`, `nosniff`, HSTS en HTTPS), branché dans `bootstrap/app.php:26-29`.
- `.env.example` sûr : `APP_ENV=production`, `APP_DEBUG=false`, `LDAP_FAKE=false`, LDAPS (lignes 4, 7, 73, 62) ; `config/app.php:29,42` : production et debug désactivé par défaut.
- Production : liens en HTTPS (`AppServiceProvider.php:58-60`), cookie `secure` (`config/session.php:174`), `http_only` (187), `same_site=lax` (204).
- JavaScript hors des pages (`public/js/confirm.js`) : la CSP n'a pas besoin de `'unsafe-inline'` pour les scripts.

**Ce qui manquait (corrigé)**
- **E1 (élevée, corrigée)** : l'annuaire simulé (mot de passe `password` pour tous, dont le compte responsable `claire.leroy`) n'était refusé qu'avec `APP_ENV=production`. Un serveur de recette (`staging`), ou un `APP_ENV` mal tapé (`prod`), avec `LDAP_FAKE=true` ouvrait tout le CRM sans mot de passe réel. La règle est maintenant une liste blanche : l'annuaire simulé n'est accepté qu'en `local` et `testing` (`app/Providers/AppServiceProvider.php:42`).
  - Mais `.env.example` livrait `APP_ENV=local`, qui est **dans** cette liste blanche : un serveur installé par copie du modèle et resté en `local` acceptait `LDAP_FAKE=true` (et `ldap://` en clair, `LdapAuthenticator.php:26`). `.env.example` livre donc maintenant `APP_ENV=production` (ligne 4) ; le poste de développement passe à `local` explicitement (README, `docs/DOC-TECHNIQUE.md`). La CI n'en dépend pas : `phpunit.xml` impose `testing` et le job `mysql-dump` lance ses commandes avec `--force`.
  - Tests écrits d'abord : `tests/Unit/LdapTlsTest.php`, `test_fake_directory_is_refused_outside_local_and_testing` (`staging`, `prod`, `recette`) et `test_example_configuration_is_safe` (`APP_ENV=production`, `APP_DEBUG=false`). Le premier constate le refus après le `try` : un `$this->fail()` dans le `try` lèverait `AssertionFailedError`, qui hérite de `RuntimeException` et serait avalée par le `catch` (test toujours vert).
  - Documentation mise à jour : `README.md`, `docs/DOC-TECHNIQUE.md`, `docs/GUIDE-LARAVEL.md`, `scripts/preuves-securite.sh`, commentaires de `.env.example`.

**Ce qui manque encore**
- **M1 (moyenne)** : aucun proxy de confiance déclaré (`trustProxies`). Derrière un proxy inverse : toutes les requêtes ont l'adresse IP du proxy, donc le limiteur de 20 connexions par minute et par IP (`AppServiceProvider.php:84-90`) devient global (un attaquant bloque la connexion de tout le monde), l'IP du journal d'audit est fausse, `isSecure()` est faux (pas de HSTS). Déjà cité dans les limites du README. *Piste* : `$middleware->trustProxies(at: env('TRUSTED_PROXIES'))` dans `bootstrap/app.php`, avec un test qui envoie `X-Forwarded-For` depuis une adresse de confiance et une autre non.
- **F1 (faible)** : CSP `style-src 'self' 'unsafe-inline'` (`SecurityHeaders.php:28`), à cause du CSS écrit dans `layouts/app.blade.php:16-32`. *Piste* : déplacer le CSS dans `public/css/app.css`, retirer `'unsafe-inline'`, adapter `SecurityHeadersTest`.
- **F2 (faible)** : `.env.example` livre `LOG_LEVEL=debug` (ligne 24) : une installation copiée sans relire la checklist de mise en production (`docs/DOC-TECHNIQUE.md`, section 15) journalise au niveau debug. Le volet `APP_ENV=local` de ce constat est corrigé avec E1. *Piste* : commande `php artisan about`/test qui échoue si `APP_ENV=production` et `APP_DEBUG=true` ou `LOG_LEVEL=debug`.

**Contrôle** : `tests/Feature/SecurityHeadersTest.php`, `tests/Unit/LdapTlsTest.php` (dont `test_example_configuration_is_safe`). Pas de scan dynamique (ZAP) : *piste* d'un job ZAP baseline sur `php artisan serve` en CI.

## A03 Défaillances de la chaîne d'approvisionnement logicielle

**Ce qui protège**
- `composer.lock` versionné ; `composer audit` à chaque exécution de la CI (`.github/workflows/tests.yml`, étape « Failles connues dans les dépendances »).
- Actions GitHub et image MySQL épinglées par SHA/empreinte (`tests.yml`), `persist-credentials: false`, `permissions: contents: read`.
- Dependabot hebdomadaire pour Composer et les actions (`.github/dependabot.yml`).
- `allow-plugins` explicite dans `composer.json` ; aucune dépendance front (pas de Node.js à l'exécution).

**Ce qui manque**
- **F4 (faible)** : pas de détection de secrets (Gitleaks) ni d'analyse statique de sécurité (Larastan, Semgrep) en CI. *Piste* : un job Gitleaks épinglé par SHA, puis Larastan niveau 5 ; la revue IA (`audit-ia.yml`) ne remplace pas ces outils déterministes.

**Contrôle** : `composer audit` (CI), Dependabot, revue IA des PR.

## A04 Défaillances cryptographiques

**Ce qui protège**
- Mot de passe jamais stocké : vérifié par l'AD ; colonne `password` remplie d'une valeur aléatoire hachée (`CommercialAuthService.php:48-52`, cast `hashed` dans `User.php:51`).
- Canal chiffré vers l'AD obligatoire hors `local` : `LdapAuthenticator.php:26-30`, refus si STARTTLS échoue (48-52), autorité interne configurable (33-35).
- Jetons Sanctum stockés hachés (SHA-256) par Sanctum, expiration 8 h (`config/sanctum.php:57`).
- HTTPS : `URL::forceScheme('https')` en production, HSTS en HTTPS, cookie `secure`.

**Ce qui manque**
- **F3 (faible)** : le code ne fixe pas `LDAP_OPT_X_TLS_REQUIRE_CERT`. OpenLDAP exige un certificat valide par défaut, mais un `TLS_REQCERT never` dans `/etc/ldap/ldap.conf` du serveur l'annulerait sans bruit. *Piste* : `ldap_set_option(null, LDAP_OPT_X_TLS_REQUIRE_CERT, LDAP_OPT_X_TLS_DEMAND)` avant la connexion, vérifié par `LdapIntegrationTest` contre Samba AD avec un certificat inconnu.

**Contrôle** : `tests/Unit/LdapTlsTest.php`, `tests/Feature/Api/AuthTest.php` (`test_api_token_expires_after_a_working_day`), `tests/Feature/LdapIntegrationTest.php` (AD réel, hors CI).

## A05 Injection

**Ce qui protège**
- SQL : Eloquent et liaisons partout ; la recherche utilise `whereRaw` **avec paramètres** et échappe les jokers LIKE (`Client.php:86-99`).
- LDAP : identifiant en liste blanche `^[A-Za-z0-9._-]+$` (`LoginRequest.php:32`) et `ldap_escape` dans les filtres (`LdapAuthenticator.php:64,112`).
- XSS : Blade échappe tout (`{{ }}`, aucun `{!! !!}` dans `resources/views`), refus de `<` `>` dans les champs texte (`StoreClientRequest.php:25-30`, `StoreAppointmentRequest.php:28-29`), CSP `script-src 'self'`.
- Entrées en tableau (`q[]=`, `username[]=`) neutralisées (`Client.php:89`, `AppServiceProvider.php:84-90`, `bootstrap/app.php:47-60`).
- Export CSV : chemin limité à `storage/` et extension `.csv` (`routes/console.php:16-24`) ; la colonne libre est du JSON (commence par `{`), pas de formule tableur.

**Ce qui manque**
- **F8 (faible, à surveiller)** : `whereRaw` dans `Client.php:95-97` est sûr tant que la valeur reste un paramètre `?`. *Piste* : règle Semgrep qui refuse une variable concaténée dans `whereRaw`/`DB::raw`.

**Contrôle** : `tests/Feature/Api/ValidationTest.php` (injection SQL, LDAP, XSS), `tests/Feature/ArrayInputTest.php`, `tests/Feature/SearchAndHistoryTest.php`.

## A06 Conception non sécurisée

**Ce qui protège**
- Une seule couche de règles pour le portail et l'API (mêmes FormRequests, Policies, modèles).
- Opérations multi-lignes en transaction : réattribution client + RDV (`Client.php:143-146`), suppression en cascade (`Client.php:149-152`).
- Moindre privilège : rôle par défaut `commercial` (`User.php:43`, `CommercialAuthService.php:47`), groupe responsable vérifié par DN complet possible (`LdapAuthenticator.php:136-158`).
- Listes bornées : pagination 20, RDV de l'API limités à 100 (`Api/AppointmentController.php:25`).

**Ce qui manque**
- **M3 (moyenne)** : un commercial qui supprime son client efface aussi ses **achats** (`Client.php:47-50`), alors que les achats sont des données commerciales gérées par l'application C#. La suppression est tracée, mais la donnée est perdue. *Piste* (à décider en groupe, voir `docs/SCHEMA-COMMUN.md`) : refuser la suppression d'un client qui a des achats (409, testé), ou la réserver au responsable dans `ClientPolicy::delete`.

**Contrôle** : `tests/Feature/Api/ClientAppointmentCrudTest.php`, `AuditLogTest::test_client_delete_logs_the_cascade`.

## A07 Défaillances d'authentification

**Ce qui protège**
- L'AD est seul juge du mot de passe ; mot de passe vide refusé (bind anonyme) : `LdapAuthenticator.php:20-22`.
- Accès réservé aux groupes `Commerciaux` / `Responsables`, sous-groupes compris (`LdapAuthenticator.php:78-84`).
- Force brute : 5 essais/min par IP et identifiant, 20/min par IP (`AppServiceProvider.php:84-90`).
- Session régénérée à la connexion (`Web/AuthController.php:42`), invalidée et jeton CSRF renouvelé à la déconnexion (53-54) ; message d'échec identique dans tous les cas (`Api/AuthController.php:32`).
- Jetons d'API : expiration 8 h, révocation à la déconnexion (`Api/AuthController.php:56`), purge nocturne (`routes/console.php:67`).
- Annuaire simulé limité à `local`/`testing` (E1, corrigé).

**Ce qui manque**
- **M2 (moyenne)** : un utilisateur retiré de son groupe AD (départ, changement de poste) garde son accès jusqu'à 8 h avec un jeton d'API et jusqu'à 2 h d'inactivité avec une session : le rôle n'est relu qu'à la connexion. *Piste* : commande planifiée qui relit les groupes des utilisateurs actifs avec un compte de service et supprime jetons et sessions des comptes refusés ; à défaut, documenter la procédure manuelle (`DELETE FROM personal_access_tokens WHERE tokenable_id = …`).
- **F7 (faible)** : pas de second facteur dans l'application ; il dépend de l'AD (ou d'un fournisseur d'identité). *Piste* : à évoquer avec l'équipe SISR.

**Contrôle** : `tests/Feature/Api/AuthTest.php`, `ThrottlingTest.php`, `tests/Feature/Web/PortalProtectionTest.php`, `tests/Unit/LdapRoleTest.php`, `LdapTlsTest.php`.

## A08 Défaillances d'intégrité des logiciels ou des données

**Ce qui protège**
- Affectation de masse limitée par `$fillable` sur chaque modèle, données passées par `validated()` uniquement.
- CSRF sur tous les formulaires du portail (`@csrf`, testé avec un vrai jeton).
- Journal d'audit en lecture seule dans l'application (`app/Models/AuditLog.php:33-39`), `id` et `created_at` non forçables (22).
- Aucune désérialisation de données venues de l'utilisateur ; cookies chiffrés par Laravel.
- CI : actions épinglées par SHA (voir A03).

**Ce qui manque**
- **M5, volet intégrité (moyenne)** : la protection du journal n'existe qu'au niveau d'Eloquent ; un `DELETE FROM audit_logs` direct (application C#, utilisateur SQL partagé) l'efface. *Piste* : en MySQL, compte SQL de l'application avec `INSERT, SELECT` seulement sur `audit_logs` (script dans `docs/SCHEMA-COMMUN.md`), ou déclencheur qui refuse `UPDATE`/`DELETE`.

**Contrôle** : `tests/Feature/Api/AuditLogTest.php` (`test_audit_log_is_read_only`, `test_audit_log_cannot_be_deleted`, `test_id_and_date_of_a_log_line_cannot_be_forced`), `PortalProtectionTest`.

## A09 Défaillances de journalisation et d'alerte

**Ce qui protège**
- Chaque écriture tracée avec avant/après par le trait `Auditable` (`app/Models/Concerns/Auditable.php:19-25`, `app/Services/AuditLogger.php`), champs cachés exclus (69-73).
- Connexions, échecs (identifiant seul, jamais le mot de passe : `CommercialAuthService.php:37`), déconnexions, accès refusés (`AppServiceProvider.php:68-72`).
- Requêtes d'analyse et export (`php artisan audit:analyse`, `audit:export`).

**Ce qui manque**
- **M5, volet alerte (moyenne)** : rien ne prévient quand les `LOGIN_FAILED` ou `ACCESS_DENIED` s'accumulent ; les refus du limiteur (429) et les identifiants refusés par la validation (tentatives d'injection) ne laissent aucune trace. *Piste* : commande planifiée toutes les 15 min qui compte ces lignes et écrit un `Log::warning` (canal mail ou Slack en production), testée avec `Log::fake`/`Mail::fake`.

**Contrôle** : `tests/Feature/Api/AuditLogTest.php`, `tests/Feature/AuditQueriesTest.php`.

## A10 Mauvaise gestion des conditions exceptionnelles

**Ce qui protège**
- Refus par défaut : AD injoignable, STARTTLS impossible, recherche vide → connexion refusée (`LdapAuthenticator.php:38-72`) ; annuaire simulé interdit → exception (fail closed).
- Erreurs de l'API toujours en JSON, messages génériques, `Retry-After` conservé (`bootstrap/app.php:31-75`) ; pages d'erreur du portail sans détail technique (`resources/views/errors/`).
- Entrées malformées (tableaux, `null`) → 422 au lieu de 500 (`StoreClientRequest.php:33`, `bootstrap/app.php:47-60`).

**Ce qui manque**
- **M4 (moyenne)** : la création d'un client (`Client::createFor`, `Client.php:108-112`), d'un RDV (`scheduleAppointment`, 120-124) et la modification ou suppression d'un RDV (`Api/AppointmentController.php:64,73`, `Web/AppointmentController.php:62,71`) ne sont pas en transaction : si l'écriture de la ligne d'audit échoue, la donnée est changée **sans trace** (et l'utilisateur voit une erreur 500). *Piste* : envelopper ces appels dans `DB::transaction`, avec un test qui fait échouer `AuditLogger` (mock) et vérifie que rien n'est écrit.
- **F5 (faible)** : `ldap_get_entries` peut renvoyer `false` (`LdapAuthenticator.php:66,118`) ; l'avertissement PHP devient une erreur 500 (le refus reste sûr). Un AD injoignable est journalisé comme un mauvais mot de passe (`LOGIN_FAILED`), sans `Log::warning` pour l'administrateur. *Piste* : tester `=== false`, journaliser `ldap_errno()` quand le bind échoue pour une autre raison que des identifiants invalides (code 49).

**Contrôle** : `tests/Feature/Api/ApiErrorsTest.php`, `tests/Feature/ArrayInputTest.php`, `tests/Unit/LdapTlsTest.php`.

---

## OWASP Top 10 for LLM Applications (2025)

L'application n'appelle aucun LLM. Seul le workflow de CI `.github/workflows/audit-ia.yml` envoie le diff des PR à Claude ; voici comment il est borné.

### Revue IA des PR : ce que l'agent peut et ne peut pas faire

Le workflow sépare trois rôles :
1. **Préparation (shell, déterministe)** : retire de l'espace de travail toute configuration d'agent apportée par la PR, à toute profondeur (`CLAUDE.md`, `CLAUDE.local.md`, `AGENTS.md`, `.mcp.json`, dossiers `.claude/` avec leurs réglages et hooks), supprime aussi les liens symboliques apportés par la PR (`find . -type l -not -path "./.git/*" -delete`), puis écrit `.audit-ia/pr.diff`, `pr.stat` et `pr.log` avec `git diff`/`git log`. Seuls les SHA de base et de tête passent par l'environnement ; aucun texte de PR (titre, description, nom de branche) n'est interpolé dans un bloc `run:`.
2. **Revue (agent)** : l'agent **peut** lire le dépôt et ces fichiers avec `Read`, `Grep` et `Glob`, et rendre un JSON conforme à un schéma strict (`critical`, `high`, `medium`, `low`, `summary_markdown` ; aucune autre clé). Il **ne peut pas** lancer de commande (`Bash` interdit, donc ni `git` ni `gh`), écrire ou modifier un fichier, aller sur le réseau (`WebFetch`, `WebSearch`), lancer un sous-agent, ni lire `/proc` ni `/sys`. Il ne publie rien.
3. **Publication (shell)** : valide le JSON (sortie vide, invalide, compteur négatif ou non entier, synthèse vide : **le job échoue**), publie ou met à jour **un seul** commentaire repéré par le marqueur `<!-- audit-ia -->` (et écrit par `github-actions[bot]`) via `jq` + `gh api`, le texte passant uniquement par des fichiers et l'environnement ; enfin le job échoue si `critical > 0`.

Le bloc `run:` de préparation a été vérifié avec `bash -n` et le YAML avec `python3 yaml.safe_load` ; le programme `jq` de publication neutralise les mentions (`@` devient `@` suivi d'un espace de largeur nulle, `gsub("@"; "@\u200b")`), testé sur un JSON contenant `@user`.

**Pourquoi `/proc` est interdit.** Les jetons (`CLAUDE_CODE_OAUTH_TOKEN`, `GITHUB_TOKEN`) restent dans l'environnement du processus de l'agent : `Read` de `/proc/self/environ` (ou de l'environnement d'un processus parent) les lirait, puis une PR piégée pourrait les faire recopier dans le commentaire. D'où `--disallowedTools "Read(//proc/**)" "Read(//sys/**)"` (dans les règles de Claude Code, un chemin absolu s'écrit avec deux barres), règle qui vaut aussi pour `Grep` et `Glob`. C'est aussi pourquoi l'agent n'a ni `Bash(git diff:*)` (`git diff --no-index /proc/self/environ …` ou `--output=` permettaient de lire l'environnement ou d'écrire un fichier) ni `gh pr comment` (commentaire possible sur n'importe quelle PR, et un échec de publication laissait le job vert sans commentaire).

| Risque | Mesure dans `audit-ia.yml` | Reste à savoir |
|---|---|---|
| LLM01 Injection de prompt | le prompt déclare le contenu de la PR non fiable ; seuls le dépôt et le numéro de PR sont injectés dans le prompt (jamais le titre ni la description) ; configuration d'agent de la PR retirée avant la revue ; pas de PR de fork, de brouillon ni de bot | un texte piégé peut fausser le commentaire ou les compteurs, pas agir : l'agent n'a aucun outil d'action |
| LLM02 Divulgation d'informations sensibles | aucun `Bash` ; `/proc` interdit en lecture (jetons dans l'environnement) ; `persist-credentials: false` (aucun jeton dans `.git`) ; le secret n'est lu que par l'action | le diff part chez Anthropic : ne jamais committer de secret (voir F4) |
| LLM05 Traitement de sortie non sécurisé | mentions `@` neutralisées dans le commentaire ; sortie structurée à schéma strict, revalidée par `jq` (fail-closed) ; texte publié via `jq --rawfile` et `gh api --input`, jamais collé dans un script ni dans une ligne de commande | le commentaire est du Markdown affiché par GitHub (HTML actif filtré par GitHub) |
| LLM06 Autonomie excessive | outils `Read`, `Grep`, `Glob` seulement ; `--permission-mode dontAsk` explicite (tout ce qui n'est pas autorisé est refusé, sans repli en mode auto) ; `CLAUDE_CODE_SUBPROCESS_ENV_SCRUB=1` (les sous-processus ne reçoivent pas les jetons) ; publication par une étape shell, sur la seule PR courante ; jeton GitHub `contents: read`, `pull-requests: write` | l'étape de publication, elle, détient `pull-requests: write` |
| LLM10 Consommation non bornée | `--max-turns 30`, `timeout-minutes: 20`, une exécution par PR (les précédentes sont annulées), brouillons exclus | chaque revue consomme du quota de l'abonnement du propriétaire |

## Historique

| Date | Commit | Changement |
|---|---|---|
| 05/12/2026 | `5726ddb` | premier audit OWASP Top 10 2025 ; correction de E1 ; ajout de la revue IA des PR (`audit-ia.yml`) |
| 05/12/2026 | `c0f0a82` | revue IA réduite à la lecture (`Read`, `Grep`, `Glob`, `/proc` interdit), diff préparé et commentaire publié par le workflow, sortie validée (fail-closed), configuration d'agent de la PR retirée ; E1 complété (`.env.example` en `APP_ENV=production`) ; test de E1 rendu effectif (`AssertionFailedError` n'est plus avalée) ; F2 réduit à `LOG_LEVEL=debug` |
| 05/12/2026 | (durcissement) | revue IA : règles `Read(//proc/**)` et `Read(//sys/**)` en chemin absolu (deux barres), `--permission-mode dontAsk` explicite, `CLAUDE_CODE_SUBPROCESS_ENV_SCRUB=1`, publication refusée si le commentaire contient un motif de jeton (`sk-ant-`, `ghp_`, `ghs_`, `gho_`, `github_pat_`) |
| 05/12/2026 | (liens et mentions) | revue IA : suppression des liens symboliques de la PR avant la revue, mentions `@` neutralisées dans le commentaire publié |
