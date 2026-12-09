# Journal des modifications

Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/). Les versions suivent le [versionnage sémantique](https://semver.org/lang/fr/).

Le workflow `release.yml` publie la section `## [x.y.z]` correspondant au tag `vx.y.z` comme notes de la release. Avant de poser un tag, renommer la section en cours en `[x.y.z] - AAAA-MM-JJ`.

## [Non publié]

### Ajouté
- Colonne `timestamp` dans `audit_logs`, au nom exact du cahier des charges : colonne générée par la base, égale à `created_at` (migration `2026_12_09_000001`), et son test.
- Guide `docs/CONNEXION-AD.md` : se connecter à l'AD de l'équipe SISR (informations à demander, `.env`, vérifications, dépannage).
- Section « Conformité au cahier des charges » dans le README.
- Audit de performance `docs/AUDIT-PERFORMANCE.md` : mesures et causes de lenteur, réglages conseillés.
- Thème sombre automatique du portail (réglage du système) et section « Charte graphique » dans `docs/DOC-TECHNIQUE.md`, avec captures avant/après dans `docs/rapport/charte-graphique/`.

### Modifié
- Rapport d'exécution et journaux de `docs/rapport/` mis à jour (même nombre de tests que le README).
- `MigrationRollbackTest` revient de 4 migrations en arrière (une migration de plus).
- Portail web passé dans la charte du site vitrine (orange terracotta et anthracite sur blanc chaud, plus aucun bleu ni violet) : palette en variables CSS dans `layouts/app.blade.php`, contrastes WCAG AA vérifiés. HTML des pages, routes, comportement et CSP inchangés.

## [1.0.0] - 2026-12-05

### Ajouté
- CRM InfoTools : portail web et API REST v1 (clients, rendez-vous, produits, achats) avec authentification par Active Directory (LDAPS ou STARTTLS), rôles commercial et responsable.
- Droits par Policies (protection IDOR), validation serveur, limitation de débit, en-têtes de sécurité, journal d'audit et requêtes d'analyse.
- Intégration continue : tests Pest sur SQLite (couverture mesurée sur le périmètre API) et MySQL 8, `composer audit`, Pint.
- Revue de sécurité assistée par IA sur chaque PR (`audit-ia.yml`) et audit OWASP Top 10 (`docs/OWASP.md`).
- Release : `release.yml` génère les PDF de la documentation et les joint à la release GitHub.
- Démo hébergée : `DEMO_MODE=true`, annuaire de démo (`DemoLdapAuthenticator`), `DemoSeeder` (comptes `demo.*`, mots de passe aléatoires affichés une seule fois au seed), guide `docs/DEPLOIEMENT_DEMO.md` et workflow manuel `deploy-demo.yml` (inactif sans secrets).

### Modifié
- Les PDF de `docs/pdf/` ne sont plus versionnés : ils se régénèrent avec `scripts/docs-pdf.js` et sont joints à chaque release.
- Nombre de tests mis à jour dans la documentation.

[1.0.0]: https://github.com/mohamed-ali-akir/infotools/compare/abc0c18...v1.0.0
