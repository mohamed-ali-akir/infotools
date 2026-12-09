# Devis : mission 2 (CRM web des commerciaux)

> **Estimation à valider par le groupe.** Les volumes horaires et le taux horaire ci-dessous sont des **hypothèses**, pas des mesures : remplace-les par vos chiffres réels (temps passé noté dans les comptes rendus) et par le taux retenu par le groupe. Les montants se recalculent simplement : heures × taux.

## 1. Hypothèses

| Hypothèse | Valeur | Justification |
|---|---|---|
| Taux horaire d'un développeur junior | **35 € HT/h** (à valider) | ordre de grandeur d'un coût junior ; à aligner avec le devis du groupe |
| Licences logicielles | **0 €** | tout est open source : PHP (licence PHP), Laravel (MIT), MySQL Community / MariaDB (GPL), Samba (GPL), Pest (MIT) |
| Hébergement | VM sur le cluster ESXi existant | chiffré dans le devis SISR (pas de coût propre à la mission 2) |
| Intégration continue | 0 € | GitHub Actions, inclus dans l'offre gratuite |

## 2. Main d'œuvre (heures estimées, à remplacer par le réel)

| Lot | Contenu | Heures (hyp.) | Montant HT |
|---|---|---:|---:|
| Analyse | lecture du CdC, modèle de données, maquettes | 6 | 210 € |
| Base de données | migrations, modèles, jeu d'essai | 6 | 210 € |
| Authentification AD | LDAP, groupes, rôles, tests sur AD | 8 | 280 € |
| Portail web | accueil, RDV, clients, produits, achats, historique | 14 | 490 € |
| API REST | routes v1, ressources, erreurs, Sanctum | 8 | 280 € |
| Sécurité | Policies, validation, limitation, en-têtes, audit | 10 | 350 € |
| Tests | 139 tests, campagne de sécurité, intégration continue | 12 | 420 € |
| Documentation | technique, utilisateur, rapports | 10 | 350 € |
| Gestion de projet | réunions, Gantt, suivi | 6 | 210 € |
| **Total main d'œuvre** | | **80 h** | **2 800 € HT** |

## 3. Récapitulatif

| Poste | Montant HT |
|---|---:|
| Main d'œuvre (80 h × 35 €) | 2 800 € |
| Licences | 0 € |
| Matériel / hébergement (voir devis SISR) | — |
| **Total mission 2** | **2 800 € HT** |
| TVA 20 % | 560 € |
| **Total TTC** | **3 360 €** |

> À reporter dans le devis global du groupe (missions SLAM + infrastructure SISR).
