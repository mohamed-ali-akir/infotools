# CRM InfoTools : documentation utilisateur

Ce guide s'adresse aux **commerciaux** et au **responsable** qui utilisent le CRM web au quotidien. Il explique, écran par écran, comment faire chaque action.

Dans les captures, l'élément sur lequel cliquer est **entouré en rouge**.

---

## Sommaire

1. [Se connecter](#1-se-connecter)
2. [L'écran d'accueil](#2-lécran-daccueil)
3. [Ajouter un rendez-vous](#3-ajouter-un-rendez-vous)
4. [Modifier un rendez-vous](#4-modifier-un-rendez-vous)
5. [Supprimer un rendez-vous](#5-supprimer-un-rendez-vous)
5 bis. [Consulter l'historique des rendez-vous](#5-bis-consulter-lhistorique-des-rendez-vous)
6. [Consulter et rechercher ses clients et prospects](#6-consulter-et-rechercher-ses-clients-et-prospects)
7. [Ajouter un client ou un prospect](#7-ajouter-un-client-ou-un-prospect)
8. [Modifier un client (transformer un prospect en client)](#8-modifier-un-client-transformer-un-prospect-en-client)
9. [Supprimer un client, prendre un RDV depuis la liste](#9-supprimer-un-client-prendre-un-rdv-depuis-la-liste)
10. [Consulter les achats d'un client](#10-consulter-les-achats-dun-client)
11. [Consulter le catalogue des produits](#11-consulter-le-catalogue-des-produits)
12. [Se déconnecter](#12-se-déconnecter)
12 bis. [Utiliser le CRM sur téléphone](#12-bis-utiliser-le-crm-sur-téléphone)
13. [Fonctions du responsable](#13-fonctions-du-responsable)
14. [Messages d'erreur et solutions](#14-messages-derreur-et-solutions)

---

## Qui peut faire quoi ?

| Action | Commercial | Responsable |
|---|:---:|:---:|
| Voir ses rendez-vous et ses clients | ✅ | ✅ |
| Voir les rendez-vous et clients **des autres commerciaux** | ❌ | ✅ |
| Ajouter, modifier, supprimer un RDV ou un client | ✅ (les siens) | ✅ (tous) |
| Attribuer un client à un commercial | ❌ | ✅ |
| Consulter le catalogue des produits | ✅ | ✅ |

---

## 1. Se connecter

1. Ouvre le CRM dans ton navigateur. L'adresse est fournie par le service informatique, par exemple `http://infotools.test`.
2. Saisis ton **identifiant Windows** (ton compte Active Directory, par exemple `alice.martin`) et ton **mot de passe Windows**.
3. Clique sur **Se connecter**.

![Page de connexion](images/01-connexion.png)

Si l'identifiant ou le mot de passe est faux, un message rouge s'affiche. Le même message apparaît si ton compte n'appartient pas au groupe des commerciaux ou des responsables.

![Erreur de connexion](images/02-erreur-connexion.png)

> 🔒 Après **5 essais ratés en une minute**, la connexion est bloquée pendant une minute. Patiente, puis réessaie.

---

## 2. L'écran d'accueil

Après la connexion, tu arrives sur l'accueil, qui liste **tes prochains rendez-vous**, du plus proche au plus lointain. Les rendez-vous passés n'apparaissent plus.

![Accueil d'un commercial](images/03-accueil-commercial.png)

Le menu en haut permet d'aller partout :

| Menu | Rôle |
|---|---|
| **Accueil** | tes prochains rendez-vous |
| **Mes clients** | tes clients et prospects |
| **Historique** | tes rendez-vous passés |
| **Produits** | le catalogue InfoTools |
| **Déconnexion** | quitter le CRM |

Ton nom et ton rôle (commercial ou responsable) sont affichés en haut à droite.

---

## 3. Ajouter un rendez-vous

1. Sur l'accueil, clique sur **Nouveau RDV** (voir la capture du point 2).
2. Remplis le formulaire :
   - **Client** : choisis-le dans la liste. Seuls tes clients et prospects y apparaissent.
   - **Date et heure** : obligatoire, et forcément dans le futur.
   - **Objet** : obligatoire, 150 caractères maximum.
   - **Notes** : facultatives.
3. Clique sur **Enregistrer**.

![Formulaire nouveau rendez-vous](images/04-nouveau-rdv.png)

Le message **« Rendez-vous créé. »** confirme l'enregistrement, et le RDV apparaît dans la liste.

![Rendez-vous créé](images/05-rdv-cree.png)

> 💡 Tu peux aussi créer un RDV directement depuis la liste des clients, avec le lien **RDV** (voir le point 9). Le client est alors déjà sélectionné.

---

## 4. Modifier un rendez-vous

1. Sur l'accueil, clique sur **Modifier** sur la ligne du rendez-vous.
2. Change la date, l'heure, l'objet ou les notes. Le client d'un RDV existant ne peut pas être changé : supprime le RDV et crée-en un nouveau.
3. Clique sur **Enregistrer**. Le message **« Rendez-vous modifié. »** s'affiche.

![Modifier un rendez-vous](images/06-modifier-rdv.png)

---

## 5. Supprimer un rendez-vous

1. Sur l'accueil, clique sur **Supprimer** sur la ligne du rendez-vous.
2. Une fenêtre demande de confirmer. Clique sur **OK**.
3. Le message **« Rendez-vous supprimé. »** s'affiche.

![Supprimer un rendez-vous](images/07-supprimer-rdv.png)

> ⚠️ La suppression est définitive. Elle est enregistrée dans le journal d'audit : on sait qui a supprimé quoi, et quand.

---

## 5 bis. Consulter l'historique des rendez-vous

Clique sur **Historique** dans le menu. Tu vois tes rendez-vous **passés**, du plus récent au plus ancien, avec leurs notes. Les pages se suivent avec **« Précédent »** et **« Suivant »**, 20 rendez-vous par page.

![Historique des rendez-vous](images/22-historique.png)

---

## 6. Consulter et rechercher ses clients et prospects

Clique sur **Mes clients** dans le menu. La liste affiche le nom, la société, l'email et le **statut** de chaque contact :
- **prospect** : un futur client, qui n'a encore rien acheté ;
- **client** : un client actif.

![Liste des clients](images/08-liste-clients.png)

**Rechercher :** en haut de la liste, tape une partie du nom, de la société ou de l'email, choisis éventuellement un statut (*prospect* ou *client*), puis clique sur **Filtrer**. Le lien **Effacer** réaffiche toute la liste.

![Rechercher un client](images/21-recherche-clients.png)

Les liens de chaque ligne :

| Lien | Action |
|---|---|
| **Achats** | voir ce que le client a acheté (point 10) |
| **RDV** | créer un rendez-vous avec ce client |
| **Modifier** | modifier la fiche |
| **Supprimer** | supprimer le client |

---

## 7. Ajouter un client ou un prospect

1. Dans **Mes clients**, clique sur **Nouveau client**.
2. Remplis la fiche. Seul le **nom** est obligatoire.
   - **Email** : une adresse valide (ex. `contact@societe.fr`).
   - **Téléphone** : chiffres, espaces, `+`, `.`, `-`, `(` `)` acceptés.
   - **Statut** : *prospect* par défaut.
3. Clique sur **Enregistrer**.

![Nouveau client](images/09-nouveau-client.png)

Si un champ est mal rempli, le formulaire est réaffiché avec un message rouge qui indique le problème. Ce que tu avais tapé est conservé. Corrige, puis clique de nouveau sur **Enregistrer**.

![Erreur dans le formulaire](images/10-erreur-formulaire.png)

> 🔒 Pour des raisons de sécurité, les caractères `<` et `>` sont interdits dans les textes.

Une fois le client créé, le message **« Client créé. »** s'affiche et il apparaît dans la liste.

![Client créé](images/11-client-cree.png)

---

## 8. Modifier un client (transformer un prospect en client)

1. Dans **Mes clients**, clique sur **Modifier** sur la ligne du client.
2. Change les informations voulues. Par exemple, quand un prospect signe, passe son **Statut** de *prospect* à *client*.
3. Clique sur **Enregistrer**.

![Modifier un client](images/12-modifier-client.png)

---

## 9. Supprimer un client, prendre un RDV depuis la liste

Dans **Mes clients** :
- le lien **RDV** (en rouge) ouvre le formulaire de rendez-vous avec ce client déjà choisi ;
- le bouton **Supprimer** (en bleu) supprime le client, après confirmation.

![Actions sur un client](images/13-actions-client.png)

> ⚠️ **Supprimer un client supprime aussi tous ses rendez-vous et tous ses achats.** Chaque suppression est enregistrée dans le journal d'audit. Si le client est seulement inactif, mieux vaut le garder.

---

## 10. Consulter les achats d'un client

Dans **Mes clients**, clique sur **Achats** sur la ligne du client. Tu vois :
- chaque achat : date, produit, quantité, prix unitaire et total ;
- le **total général** dépensé par le client (entouré en rouge).

![Achats d'un client](images/14-achats-client.png)

Les achats sont enregistrés par la facturation (application de gestion des managers). Le CRM web les affiche, mais ne permet pas de les modifier.

---

## 11. Consulter le catalogue des produits

Clique sur **Produits** dans le menu. Pour chaque produit, tu vois sa référence, sa description, son prix HT et le stock disponible.

![Catalogue des produits](images/15-produits.png)

---

## 12. Se déconnecter

Clique sur **Déconnexion** en haut à droite. Pense à te déconnecter sur un ordinateur partagé.

![Déconnexion](images/17-deconnexion.png)

---

## 12 bis. Utiliser le CRM sur téléphone

Le CRM s'utilise aussi depuis le navigateur d'un téléphone. Le menu passe sur deux lignes, et les tableaux larges défilent horizontalement avec le doigt.

<img src="images/23-telephone.png" alt="Le CRM sur téléphone" width="300">

---

## 13. Fonctions du responsable

Le responsable se connecte de la même façon (point 1). Son compte doit faire partie du groupe AD des responsables.

**Accueil et historique :** il voit les rendez-vous de **toute l'équipe**, avec une colonne **Commercial** en plus. Il peut les modifier ou les supprimer.

![Accueil du responsable](images/18-accueil-responsable.png)

**Clients :** le menu s'appelle **Clients** (et non « Mes clients »). Il liste les clients de tous les commerciaux.

**Attribuer un client :** dans le formulaire **Nouveau client** ou **Modifier**, une liste **Commercial** permet de choisir le commercial qui suivra le client.

![Le responsable attribue un client](images/19-responsable-attribue-client.png)

**Rendez-vous :** quand le responsable crée un RDV pour un client, ce RDV apparaît automatiquement dans l'agenda du commercial qui suit ce client.

---

## 14. Messages d'erreur et solutions

| Message | Cause | Solution |
|---|---|---|
| « Identifiants invalides ou accès réservé aux commerciaux. » | mot de passe faux, ou compte pas dans le bon groupe AD | vérifie ton mot de passe Windows ; sinon contacte le service informatique |
| **Trop de tentatives** | 5 tentatives ratées en une minute | attends une minute |
| **Accès refusé** | tu as ouvert la fiche d'un client ou d'un RDV qui ne t'appartient pas | clique sur « Retour à l'accueil » ; seuls tes propres clients te sont accessibles |
| **Page introuvable** | l'élément a été supprimé, ou l'adresse est fausse | reviens à l'accueil |
| **Page expirée** | tu es resté longtemps inactif sur un formulaire | reviens en arrière, recharge la page (F5) puis recommence |
| « Le champ … est obligatoire. » | un champ obligatoire est vide | remplis-le |
| « Le champ date et heure doit être une date postérieure à maintenant. » | la date du RDV est dans le passé | choisis une date future |
| « Le champ … contient des caractères interdits (< ou >). » | présence de `<` ou `>` | retire ces caractères |

![Accès refusé](images/16-acces-refuse.png)

En cas de problème non listé ici, contacte le service informatique en précisant l'heure et l'action que tu faisais. Toutes les actions sont tracées dans le journal d'audit, ce qui permet de retrouver ce qui s'est passé.
