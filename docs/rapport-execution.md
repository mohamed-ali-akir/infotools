# Rapport d'exécution – campagne de tests de sécurité

> À compléter après exécution de `./scripts/run-security-campaign.sh`. Les résultats ci-dessous ne sont PAS pré-remplis : ils doivent provenir des logs réels.

- Date / environnement : voir `docs/rapport/environnement.txt`
- Logs : `docs/rapport/campagne-securite.log`, `tous-les-tests.log`, `couverture.log`, `routes-api.log`

| Contrôle | Tests | Passés | Échecs | Preuve (log / capture) |
|----------|-------|--------|--------|------------------------|
| IDOR | IdorTest | | | |
| Validation (422) | ValidationTest | | | |
| Throttling (429) | ThrottlingTest | | | |
| Journalisation | AuditLogTest | | | |
| Couverture API (≥ 60 %) | `--coverage --min=60` | | | |

## Anomalies constatées / corrections
(néant à ce stade – à renseigner)
