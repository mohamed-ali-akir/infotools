# Préparation à l'oral (E5) : CRM web InfoTools, mission 2

Ce document **ne remplace pas** la maîtrise du code. Pour chaque réponse, ouvre le fichier cité et assure-toi de pouvoir l'expliquer **sans notes**. Entraîne-toi à voix haute, idéalement devant un camarade qui joue le jury.

---

## 1. Présentation du projet en 1 minute

> « Pour InfoTools, j'ai développé le CRM web des commerciaux en Laravel.
>
> Les commerciaux se connectent avec leur compte de l'Active Directory. L'application vérifie le mot de passe auprès de l'AD et lit leur groupe pour savoir s'ils sont commerciaux ou responsable.
>
> Le portail affiche leurs prochains rendez-vous. Il permet de gérer les RDV, les clients et prospects, de consulter les produits et les achats d'un client.
>
> La même logique est exposée en API REST pour l'application mobile.
>
> Côté sécurité, chaque commercial n'accède qu'à ses données, ce que garantissent des Policies. Les entrées sont validées, les connexions sont limitées contre la force brute, et chaque modification est tracée dans un journal d'audit.
>
> Le tout est couvert par 130 tests automatisés, avec 100 % de couverture sur l'API, vérifiés à chaque push par l'intégration continue. »

---

## 2. Scénario de démonstration (5 à 7 minutes)

Prépare avant le jury : `php artisan migrate:fresh --seed`, le site ouvert, un terminal ouvert dans le projet.

| # | Action | Ce que tu dis | Durée |
|---|---|---|---|
| 1 | Connexion `alice.martin` | « authentification par l'AD, groupe Commerciaux » | 30 s |
| 2 | Accueil | « RDV à venir de la commerciale uniquement » | 20 s |
| 3 | Nouveau RDV puis Modifier puis Supprimer | « actions CRM de base, validation côté serveur » | 1 min |
| 4 | Mes clients : recherche « garage », filtre statut | « scope `filter()` partagé avec l'API » | 30 s |
| 5 | Nouveau client avec `<script>` dans le nom | « refusé : validation anti-XSS, message en français » | 30 s |
| 6 | Achats d'un client | « récapitulatif avec total » | 20 s |
| 7 | **Changer l'id dans l'URL** `/clients/8/achats` | « IDOR : la Policy renvoie 403 » | 30 s |
| 8 | Déconnexion puis `claire.leroy` | « le responsable voit toute l'équipe, colonne Commercial » | 30 s |
| 9 | Terminal : `php artisan audit:analyse` | « 3 requêtes d'analyse : la 3e montre la tentative d'IDOR que je viens de faire » | 30 s |
| 10 | Terminal : `php artisan test` | « 124 tests au vert en quelques secondes (les 6 autres sont propres à MySQL ou à un AD réel) » | 30 s |
| 11 | GitHub : onglet **Actions** | « intégration continue sur PHP 8.4, SQLite et MySQL, couverture 100 % » | 30 s |
| 12 | `docs/rapport/preuves-http.log` (403, 422, 429) | « campagne de sécurité rejouée contre l'API » | 30 s |

Si le réseau AD du lycée est disponible, remplace l'étape 1 par une connexion réelle (`LDAP_FAKE=false`). Sinon, montre `docs/rapport/test-ad-reel.log` et la capture `docs/images/20-connexion-ad-reel.png`.

---

## 3. Questions probables du jury et éléments de réponse

### Architecture et Laravel

**Q : Pourquoi Laravel ?**
Le cahier des charges le préconise. Le framework apporte un ORM (Eloquent), la validation, les sessions, la protection CSRF, la limitation de débit et les tests intégrés. On ne réécrit pas ces briques de sécurité, déjà éprouvées.

**Q : Explique le trajet d'une requête « créer un RDV ».**
Voir `docs/GUIDE-LARAVEL.md` § 3 :
1. route (`routes/web.php`) ;
2. middleware `auth` ;
3. `StoreAppointmentRequest` (validation et anti-IDOR) ;
4. `AppointmentController::store` ;
5. `Client::scheduleAppointment()` ;
6. INSERT par Eloquent, puis le trait `Auditable` écrit la ligne d'audit ;
7. redirection avec un message.

**Q : Quelle différence entre le portail et l'API ?**
Le portail utilise une **session** (cookie) et renvoie du HTML ; l'API utilise un **jeton Sanctum** et renvoie du JSON. Les deux appellent les mêmes FormRequests, Policies et méthodes du modèle `Client` : une règle n'est écrite qu'une fois.

**Q : À quoi servent les ressources API (`app/Http/Resources`) ?**
Elles définissent exactement les champs renvoyés. On n'expose pas les colonnes techniques, et l'application mobile a un format stable, même si la table change.

**Q : Pourquoi `/api/v1` ?**
C'est le versionnage : si le format change un jour, on crée `/api/v2` sans casser les applications mobiles déjà installées.

### Sécurité

**Q : Qu'est-ce qu'un IDOR et comment l'empêches-tu ?**
Un IDOR, c'est accéder à la donnée d'un autre en changeant un identifiant (`/clients/8`). Trois protections :
1. les **Policies** (`app/Policies`) vérifient `client->user_id === user->id`, sinon 403 ;
2. les listes sont filtrées par le scope `visibleTo()` ;
3. à la création d'un RDV, la règle `exists('clients')->where('user_id', …)` refuse le client d'un collègue.

Tests : `IdorTest` (10 tests) ; preuve HTTP : `preuves-http.log` § 1.

**Q : Pourquoi une Policy plutôt qu'un `if` dans le contrôleur ?**
La règle est centralisée et testable seule (`PoliciesTest`). Elle est réutilisée par le web, l'API et les FormRequests, ce qui évite d'oublier un `if`. La méthode `before()` gère le responsable en une ligne.

**Q : Comment te protèges-tu des injections SQL ?**
Eloquent utilise des **requêtes préparées** : les valeurs ne sont jamais concaténées au SQL. L'identifiant de connexion est aussi limité à une liste blanche de caractères.

**Q : Et de l'injection LDAP ?**
Par la liste blanche dans `LoginRequest`, et par `ldap_escape()` dans `LdapAuthenticator`. Testé avec `*)(uid=*))(|(uid=*`.

**Q : Et du XSS ?**
En entrée, `not_regex:/[<>]/` refuse les balises (code 422). En sortie, Blade `{{ }}` échappe tout. Testé par `ValidationTest` et `PortalTest::test_output_is_escaped_against_xss`.

**Q : Comment fonctionne la limitation de débit ?**
Elle est définie dans `AppServiceProvider` : 5 tentatives par minute par IP et identifiant sur la connexion, 60 requêtes par minute sur l'API. Au-delà, Laravel répond **429** avec `Retry-After`. Elle protège contre la force brute (`ThrottlingTest`).

**Q : Le mot de passe est-il stocké ?**
Non. Il est vérifié par l'AD (`ldap_bind`) à chaque connexion. La colonne `password` contient une valeur aléatoire inutilisée, et le journal n'enregistre jamais le mot de passe (testé).

**Q : Pourquoi LDAPS ?**
Le mot de passe circule vers l'AD : en clair, il serait lisible sur le réseau. Un AD moderne **refuse** d'ailleurs l'authentification sans chiffrement : je l'ai constaté sur Samba AD (« Transport encryption required »). `LDAP_CA_CERT` permet de faire confiance à l'autorité de certification interne du lycée.

**Q : Que se passe-t-il si on retire un commercial du groupe AD ?**
Son rôle est relu à chaque connexion : il est refusé dès la suivante. Un jeton d'API déjà délivré expire au plus tard au bout de 8 heures (`SANCTUM_EXPIRATION`, testé dans `AuthTest`).

### Journal d'audit

**Q : Comment est rempli le journal ?**
Par le trait `Auditable` (`app/Models/Concerns`), branché sur les événements Eloquent `created`, `updated` et `deleted`. Il appelle `AuditLogger`, qui écrit `user_id`, `table_name`, `row_id`, `action`, `changed` (avant/après), l'IP et la date. Aucun contrôleur ne peut l'oublier.

**Q : Pourquoi la suppression en cascade est-elle faite en PHP et pas en SQL ?**
Avec `ON DELETE CASCADE`, la base supprimerait les RDV et achats sans passer par Eloquent : **aucune trace d'audit**. Faite en PHP (`Client::booted`, événement `deleting`), chaque suppression est journalisée. Le tout est dans une transaction : tout est supprimé, ou rien.

**Q : Comment détectes-tu un commercial qui essaie d'accéder aux données des autres ?**
Chaque refus d'une Policy écrit une ligne `ACCESS_DENIED` (via `Gate::after` dans `AppServiceProvider`). La 3e requête d'analyse compte ces refus par utilisateur : celui qui tente des identifiants au hasard ressort en tête. En démo : ouvrir `/clients/8/achats` avec Alice, puis `php artisan audit:analyse`.

**Q : À quoi servent les en-têtes de sécurité (CSP…) ?**
Le middleware `SecurityHeaders` demande au navigateur de :
- n'exécuter que les scripts du site (CSP), ce qui bloque un script injecté ;
- refuser l'affichage dans une iframe (clickjacking) ;
- ne pas deviner le type des fichiers ;
- n'utiliser que HTTPS (HSTS).

C'est pour cela que la confirmation de suppression est dans `public/js/confirm.js` et non dans le HTML.

**Q : Et si l'entreprise range les commerciaux dans des sous-groupes AD ?**
C'est géré : une recherche récursive (`LDAP_MATCHING_RULE_IN_CHAIN`) reconnaît un membre d'« Équipe Lyon » si ce groupe est dans « Commerciaux ». C'est testé sur Samba AD.

**Q : Peut-on falsifier le journal ?**
Pas via l'application : le modèle `AuditLog` lève une exception en cas de modification ou de suppression (testé). Au niveau base, il faudrait restreindre les droits SQL du compte applicatif (évolution possible).

**Q : Explique une des deux requêtes d'analyse.**
« RDV modifiés plus de 2 fois par semaine » : on filtre `table_name='appointments' AND action='UPDATE'`, on groupe par RDV et par semaine (`strftime('%Y-%W')` en SQLite, `YEARWEEK` en MySQL) et on garde `HAVING COUNT(*) > 2`.

### Tests et qualité

**Q : Quelle différence entre un test unitaire et un test Feature ?**
Un test unitaire teste une classe seule, sans HTTP ni base (`PoliciesTest`). Un test Feature simule une vraie requête HTTP et vérifie la réponse et la base (`IdorTest`).

**Q : 100 % de couverture, ce n'est pas suspect ?**
Le périmètre est celui exigé : l'API (contrôleurs, ressources, validations, Policies, services). La vraie connexion LDAP en est exclue, avec justification (`docs/couverture.md`), mais elle est testée à part contre un AD réel. La mesure est refaite par GitHub Actions à chaque push. Et la couverture n'est pas un but en soi : ce qui compte, ce sont les cas testés (accès refusé, injection, limite…).

**Q : Qu'est-ce que l'intégration continue t'a apporté ?**
Elle a détecté un problème réel : sous MySQL 8, le JSON natif réordonne les clés et un test était trop strict (corrigé). Elle garantit que le projet fonctionne sur PHP 8.4, SQLite **et** MySQL.

**Q : Comment as-tu testé l'AD sans le serveur du lycée ?**
J'ai monté un contrôleur de domaine **Samba AD** (même protocole que Windows Server), avec les groupes et les comptes (`scripts/samba-ad-test.sh`). `LdapIntegrationTest` passe en LDAPS et en STARTTLS : bon mot de passe, mauvais mot de passe, compte hors groupes, injection.

### Base de données

**Q : Pourquoi SQLite ?**
C'est le choix de l'équipe pour le développement : un simple fichier, sans serveur. Le code est compatible MySQL, et c'est **prouvé** (suite complète verte sur MySQL 8 et MariaDB). Les scripts `database/sql/` sont fournis pour le groupe.

**Q : Qu'est-ce qu'une migration ?**
Un fichier PHP versionné qui crée ou modifie les tables. Toute l'équipe obtient la même base avec `php artisan migrate`.

---

## 4. Limites à assumer (honnêtement)

Un jury apprécie que tu connaisses les limites de ton travail :
- **Intégration du groupe :** le choix final du schéma commun reste une décision de groupe. Des vues SQL testées (`customers`, `invoice_lines`) permettent déjà à l'application C# d'utiliser ses noms de tables (voir `SCHEMA-COMMUN.md`).
- **Nom du groupe AD des responsables :** à confirmer avec l'équipe SISR (paramètre `.env`).
- **Audit :** seules les écritures faites par cette application sont tracées. Une autre application écrivant dans la base devrait journaliser elle-même, ou il faudrait des triggers SQL.
- **Jetons d'API :** valables 8 h maximum ; un retrait du groupe AD ne coupe donc pas immédiatement un jeton déjà délivré (révocation manuelle possible en supprimant ses jetons).

---

## 5. Ce que tu dois avoir fait toi-même avant l'oral

- [ ] Relire chaque fichier de `app/` et savoir l'expliquer sans notes.
- [ ] Faire seul les exercices de `EXERCICES.md` (corrections repliées), dont « ajouter un champ ville ».
- [ ] Tester la connexion sur l'AD de ton équipe SISR et en faire une capture.
- [ ] Répéter la démonstration du § 2 au moins deux fois, chronomètre en main.
- [ ] Compléter le dossier de groupe à partir des modèles de `docs/dossier-projet/` : Gantt prévisionnel **et** réel, devis (hypothèses à valider), comptes rendus de réunions.
