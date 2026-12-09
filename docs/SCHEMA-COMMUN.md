# Proposition de schéma commun (missions 1 à 4)

**À discuter en réunion de groupe.** Ce document propose comment les quatre applications partagent **une seule base MySQL** sans se gêner. Rien n'est imposé aux autres missions : il faut une décision collective, à consigner dans le compte rendu de réunion.

## 1. Constat

| Besoin (cahier des charges) | Mission 1 (C#) | Mission 2 (Laravel, existant) | Missions 3 / 4 |
|---|---|---|---|
| Clients et prospects | `customers` | `clients` (`status` : prospect / client) | demande de RDV (site), RDV (mobile) |
| Rendez-vous | `appointments` | `appointments` | mobile : via l'API `/api/v1/appointments` |
| Produits et stock | `products` / stock | `products` (`stock`) | site : produits phares |
| Facturation | `invoices` | `purchases` (lignes d'achat) | — |
| Journal d'audit | obligatoire | `audit_logs` (format du cahier des charges) | obligatoire (mission 3) |

## 2. Proposition retenue par défaut : une base, des vues

1. **Une seule base MySQL**, dont le schéma est créé par les **migrations Laravel**. Le script équivalent est `database/sql/schema-mysql.sql`.
2. **L'application C# utilise des vues** aux noms de son cahier des charges (`database/sql/vues-compatibilite-mission1.sql`) :

| Vue | Table réelle | Accès |
|---|---|---|
| `customers` | `clients` (`user_id` exposé sous le nom `sales_rep_id`) | lecture **et écriture** (vue simple, vérifié) |
| `invoice_lines` | `purchases` + `products` (avec `total` calculé) | lecture |
| `customer_revenue` | chiffre d'affaires par client | lecture |
| `appointments`, `products` | mêmes noms | lecture et écriture directes |

Cette solution est vérifiée automatiquement par `tests/Feature/SharedSchemaTest.php`, exécuté sur MySQL 8 dans l'intégration continue : lecture, calculs et insertion via la vue.

3. **L'application mobile n'accède pas à la base** : elle passe par l'API REST (`/api/v1`), qui applique déjà les droits, la validation et l'audit.
4. **Le site vitrine** lit les produits (`products`) et enregistre les demandes de RDV. Il est conseillé de les écrire dans une table dédiée, par exemple `appointment_requests`, plutôt que directement dans `appointments` : le responsable les assigne ensuite à un commercial.

## 3. Règles communes à respecter

- **Journal d'audit unique** : chaque application écrit dans `audit_logs` avec le même format. Exemple pour l'application C# après une modification :

  ```sql
  INSERT INTO audit_logs (user_id, table_name, row_id, action, changed, ip, created_at)
  VALUES (@user_id, 'clients', 42, 'UPDATE',
          '{"before":{"status":"prospect"},"after":{"status":"client"}}', @ip, NOW());
  ```

  Ne pas écrire la colonne `timestamp` : elle est calculée par la base à partir de `created_at` (une valeur envoyée est refusée par MySQL).

  La valeur de `table_name` est celle de la **table réelle** (`clients`), pas celle de la vue : ainsi les requêtes d'analyse (`docs/requetes-audit-mysql.sql`) couvrent toutes les applications.
- **Un compte MySQL par application, avec les droits minimum** :
  - CRM web : droits complets sur ses tables (il gère les migrations) ;
  - application C# : `SELECT`, `INSERT`, `UPDATE`, `DELETE` sur les vues et les tables utiles ;
  - site vitrine : `SELECT` sur `products`, `INSERT` sur `appointment_requests` et `audit_logs`.
- **Toute évolution du schéma** passe par une migration Laravel, puis on régénère `database/sql/schema-mysql.sql`. Pas de modification « à la main » en production.
- **Mots de passe** des comptes MySQL : dans le fichier de mots de passe SISR, jamais dans git.

## 4. Option B : renommer les tables du CRM

Si le groupe préfère que les tables portent directement les noms de la mission 1, une migration Laravel renommerait `clients` en `customers`, avec deux autres changements :
- les modèles indiqueraient `protected $table = 'customers';` ;
- les noms de tables dans les requêtes d'analyse et l'audit changeraient.

**Coût :** une migration, quelques lignes de code, et tous les tests à relancer, puisqu'ils vérifient l'audit. **Avantage :** pas de vues. À décider en réunion ; l'option A fonctionne déjà sans rien changer.

## 5. Décisions à prendre en réunion (à reporter dans le compte rendu)

- [ ] Option A (vues) ou B (renommage) ?
- [ ] Nom exact du groupe AD des responsables (équipe SISR) : à reporter dans `LDAP_MANAGER_GROUP`.
- [ ] Serveur MySQL commun : adresse, comptes et droits par application.
- [ ] Format des demandes de RDV du site vitrine (table `appointment_requests` ?).
- [ ] L'application C# écrit-elle bien dans `audit_logs` au même format ?
