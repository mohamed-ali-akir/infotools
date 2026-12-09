# Se connecter à l'Active Directory de l'équipe SISR

Ce guide sert à brancher le CRM sur le **vrai AD du groupe** (mission 2 SISR) au lieu de l'annuaire simulé (`LDAP_FAKE=true`). Le CRM ne demande **aucun compte de service** : chaque utilisateur se connecte avec son propre identifiant AD, que l'application vérifie auprès du contrôleur de domaine.

Fonctionnement (détails : [documentation technique § 8](DOC-TECHNIQUE.md#8-authentification-active-directory)) :
1. connexion chiffrée au contrôleur de domaine (LDAPS, port 636 ; ou STARTTLS, port 389) ;
2. `ldap_bind` avec `identifiant@domaine` et le mot de passe tapé : l'AD dit oui ou non ;
3. recherche de la fiche (`sAMAccountName`) : nom, email, **groupes** ;
4. membre du groupe `Commerciaux` → rôle commercial ; du groupe `Responsables` → rôle responsable ; sinon accès refusé.

## 1. Ce qu'il faut demander à l'équipe SISR

| # | Information | Exemple | Variable `.env` |
|---|---|---|---|
| 1 | Nom DNS complet du contrôleur de domaine (celui qui figure dans son certificat) et son adresse IP | `srv-ad01.infotools.local`, `172.1X.1.10` | `LDAP_HOST` |
| 2 | Nom du domaine | `infotools.local` | `LDAP_DOMAIN` |
| 3 | DN de base (le domaine écrit en `DC=`) | `DC=infotools,DC=local` | `LDAP_BASE_DN` |
| 4 | LDAPS activé ? (il faut une autorité de certification AD CS ou un certificat sur le DC) | oui → port 636 | `LDAP_HOST=ldaps://…:636` |
| 5 | Le **certificat de l'autorité racine** (export « Base-64 », fichier `.cer`) | `ca-infotools.cer` | `LDAP_CA_CERT` |
| 6 | Le nom exact des **groupes de sécurité** des commerciaux et des responsables | `Commerciaux`, `Responsables` | `LDAP_COMMERCIAL_GROUP`, `LDAP_MANAGER_GROUP` |
| 7 | Trois comptes de test : un commercial, un responsable, un utilisateur d'un autre service (ex. développeur) | `alice.martin`, `claire.leroy`, `dev.test` | — |
| 8 | Une règle sur le routeur filtrant : serveur web (DMZ) → DC (LAN), TCP 636 (ou 389 pour STARTTLS) | `192.168.1X.10 → 172.1X.1.10:636` | — |
| 9 | Le serveur web doit résoudre le nom du DC (DNS de l'AD, ou une ligne dans `/etc/hosts`) | `nslookup srv-ad01.infotools.local` | — |

**Point d'attention, les groupes :** le CRM lit les **groupes** de l'utilisateur (`memberOf`), pas l'**UO** où il est rangé. Une UO « Commerciaux » ne suffit pas : il faut un groupe de sécurité (par exemple `GG_Commerciaux`) dont les commerciaux sont membres. S'il ne s'appelle pas `Commerciaux`, il suffit d'indiquer son nom dans `.env`. Les sous-groupes sont pris en compte (un groupe « Equipe Lyon » membre de `Commerciaux` donne accès).

**Mots de passe :** ne les écris jamais dans le dépôt ni dans `.env`. Ils se tapent seulement dans le formulaire de connexion, ou dans le terminal pour le test automatique (point 4).

## 2. Préparer le certificat

Le certificat donné par le SISR est souvent au format `.cer` Base-64 : c'est déjà du PEM, il suffit de le copier. S'il est en binaire (DER), le convertir :

```bash
openssl x509 -inform der -in ca-infotools.cer -out /etc/ssl/certs/ca-infotools.pem
```

Sous Windows (Herd), le mettre par exemple dans `C:\certs\ca-infotools.pem`.

## 3. Régler `.env`

```dotenv
LDAP_FAKE=false
LDAP_HOST=ldaps://srv-ad01.infotools.local:636
LDAP_DOMAIN=infotools.local
LDAP_BASE_DN="DC=infotools,DC=local"
LDAP_CA_CERT=/etc/ssl/certs/ca-infotools.pem
LDAP_COMMERCIAL_GROUP=Commerciaux
LDAP_MANAGER_GROUP=Responsables
LDAP_TLS=false
```

Sans LDAPS (port 389 seulement), mettre `LDAP_HOST=ldap://srv-ad01.infotools.local:389` et `LDAP_TLS=true` (STARTTLS). Une connexion **non chiffrée** est refusée par l'application hors `APP_ENV=local`, et par un AD récent dans tous les cas.

Puis, à chaque modification de `.env` :

```bash
php artisan config:clear
```

## 4. Vérifier, dans cet ordre

**a. Le réseau** (depuis la machine qui fait tourner le CRM) :

```bash
nslookup srv-ad01.infotools.local
```

```bash
openssl s_client -connect srv-ad01.infotools.local:636 -CAfile /etc/ssl/certs/ca-infotools.pem </dev/null | grep "Verify return code"
```

Attendu : `Verify return code: 0 (ok)`. Sous Windows : `Test-NetConnection srv-ad01.infotools.local -Port 636`.

**b. L'annuaire** (paquet `ldap-utils`), avec le compte commercial de test :

```bash
LDAPTLS_CACERT=/etc/ssl/certs/ca-infotools.pem ldapsearch -H ldaps://srv-ad01.infotools.local:636 -D "alice.martin@infotools.local" -W -b "DC=infotools,DC=local" "(sAMAccountName=alice.martin)" memberOf
```

Attendu : une ligne `memberOf: CN=Commerciaux,…`.

**c. Le test automatique** contre l'AD réel (5 tests : commercial, responsable, compte refusé, mauvais mot de passe, connexion par l'API). `read -s` évite que les mots de passe restent dans l'historique du terminal :

```bash
read -s -p "Mot de passe commercial : " P1; echo; read -s -p "Mot de passe responsable : " P2; echo; read -s -p "Mot de passe autre compte : " P3; echo
```

```bash
LDAP_TEST_HOST=ldaps://srv-ad01.infotools.local:636 LDAP_TEST_BASE_DN="DC=infotools,DC=local" LDAP_TEST_DOMAIN=infotools.local LDAP_TEST_CA_CERT=/etc/ssl/certs/ca-infotools.pem LDAP_TEST_COMMERCIAL="alice.martin:$P1" LDAP_TEST_MANAGER="claire.leroy:$P2" LDAP_TEST_OTHER="dev.test:$P3" php artisan test --filter=LdapIntegrationTest
```

Attendu : `5 passed`. Garde la sortie : c'est la preuve pour le jury (à joindre à `docs/rapport/`, comme `test-ad-reel.log`).

**d. Le portail** : `php artisan serve`, puis connexion avec le commercial (accueil avec ses RDV), avec le responsable (il voit tout), et avec le compte d'un autre service (refusé). Chaque connexion apparaît dans le journal d'audit (`LOGIN`, `LOGIN_FAILED`).

## 5. Si ça ne marche pas

| Symptôme | Cause probable | Solution |
|---|---|---|
| Tous les comptes refusés, `openssl s_client` ne répond pas | pare-feu ou routage DMZ → LAN | règle du routeur filtrant (point 8 du tableau) |
| `Verify return code: 21` ou `unable to get local issuer certificate` | certificat de l'autorité absent ou mauvais | `LDAP_CA_CERT` vers le bon `.pem` |
| `Verify return code: 0` mais refus, avec une IP dans `LDAP_HOST` | le certificat porte le nom DNS, pas l'IP | mettre le nom DNS dans `LDAP_HOST` |
| `ldapsearch` OK mais le CRM refuse | `.env` pas relu, ou nom du groupe différent | `php artisan config:clear` ; comparer `memberOf` avec `LDAP_*_GROUP` |
| Un seul utilisateur refusé | pas membre du groupe, ou compte désactivé / mot de passe expiré | vérifier dans « Utilisateurs et ordinateurs Active Directory » |
| `Call to undefined function ldap_connect()` | extension PHP `ldap` absente | `php8.4-ldap` (Linux) ; sous Herd, activer `ldap` dans `php.ini` |
| « Transport encryption required » | `ldap://` sans `LDAP_TLS=true` | passer en `ldaps://…:636` ou `LDAP_TLS=true` |

Les erreurs de connexion au DC sont écrites dans `storage/logs/laravel.log`.

## 6. Le jour de l'évaluation

- **AD du groupe disponible** : démonstration avec les vrais comptes (points 4.c et 4.d).
- **AD indisponible** : revenir à l'annuaire simulé (`APP_ENV=local`, `LDAP_FAKE=true`, `php artisan config:clear`), et montrer la preuve sur un AD réel : [`rapport/test-ad-reel.log`](rapport/test-ad-reel.log) et la capture [`images/20-connexion-ad-reel.png`](images/20-connexion-ad-reel.png) (Samba AD, recréable avec `scripts/samba-ad-test.sh`).
