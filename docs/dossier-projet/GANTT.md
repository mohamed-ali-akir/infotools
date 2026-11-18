# Diagramme de Gantt : mission 2 (CRM web)

Le cahier des charges demande un Gantt **prévisionnel** (rendu le 30/09/2026) **et** un Gantt **réel** (rendu le 02/12/2026). Ce modèle s'affiche sur GitHub. Remplace chaque `__` par vos vraies dates, ou reprends la structure dans l'outil de ton choix (GanttProject, Excel…).

## Gantt réel : jalons vérifiables (historique git)

| Date | Jalon | Source |
|---|---|---|
| 14/10/2026 | Initialisation du projet Laravel (installation, Pest, Boost) | commits `abc0c18` à `3ab07ff` |
| __/10/2026 → __/11/2026 | Développement initial : AD, portail, API, Policies, tests | travail local, poussé le 18/11 (commit `de4a9a3`) |
| 18/11/2026 | Mise en conformité : audit au format du CdC, CRUD, rôle responsable | commit `12da5c4` |
| 18/11/2026 | Tests : couverture 100 %, intégration continue, MySQL, AD réel (Samba) | commits `f341361` à `10c593e` |
| 18/11/2026 | Documentation technique et utilisateur, préparation de l'oral | commits `4b91230`, `595ed95` |
| 02/12/2026 | Rendu : rapports de réunion, Gantt réel, documentations | calendrier du CdC |
| 09/12/2026 | Évaluation | calendrier du CdC |

L'historique complet, daté, s'obtient avec `git log --format='%ad %h %s' --date=short`.

## Jalons réels connus (diagramme)

```mermaid
gantt
    title Mission 2 – jalons réels (historique git et calendrier du CdC)
    dateFormat  YYYY-MM-DD
    axisFormat  %d/%m
    section Jalons
    Initialisation Laravel           :milestone, 2026-10-14, 0d
    Conformité, tests, AD, docs      :milestone, 2026-11-18, 0d
    Rendu du dossier                 :milestone, 2026-12-02, 0d
    Évaluation                       :milestone, 2026-12-09, 0d
```

## Gantt prévisionnel et réel à compléter

| Tâche | Prévu : début | Prévu : fin | Réel : début | Réel : fin | Écart / explication |
|---|---|---|---|---|---|
| Analyse du CdC, maquettes | __/09 | __/09 | | | |
| Gantt prévisionnel + devis (rendu 30/09) | | 30/09 | | | |
| Base de données (migrations) | | | 14/10 | | |
| Authentification AD | | | | | |
| Portail : accueil, produits, achats | | | | | |
| API REST + Policies | | | | | |
| Tests, campagne de sécurité | | | | 18/11 | |
| Logs d'audit + requêtes d'analyse | | | | 18/11 | |
| Documentations | | | | 18/11 | |
| Rendu (02/12) | | 02/12 | | | |

> Si une date réelle est inconnue, ne l'invente pas : indique « non suivi » et explique-le dans le compte rendu. Le jury valorise l'honnêteté sur l'écart entre prévisionnel et réel. Pour un diagramme complet, reprends ce tableau dans GanttProject ou Excel.
