#!/usr/bin/env bash
# Exécute la campagne de tests et produit les preuves dans docs/rapport/
# Prérequis : PHP 8.4 + pcov ou xdebug (pour la couverture), dépendances installées.
set -uo pipefail
cd "$(dirname "$0")/.."
OUT=docs/rapport
mkdir -p "$OUT"

{
  echo "Date : $(date -Iseconds)"; php -v | head -1; php artisan --version
} > "$OUT/environnement.txt"

# Chaque étape tourne même si la précédente échoue (toutes les preuves sont produites),
# mais le script se termine en erreur si un test ou le seuil de couverture a échoué.
echec=0
php artisan config:clear -q
php artisan test --filter='IdorTest|ValidationTest|ThrottlingTest|AuditLogTest|ManagerAccessTest|ApiErrorsTest|AuditQueriesTest|SecurityHeadersTest|LdapTlsTest|LdapRoleTest|PortalProtectionTest|ArrayInputTest' 2>&1 | tee "$OUT/campagne-securite.log" || echec=1
php artisan test 2>&1 | tee "$OUT/tous-les-tests.log" || echec=1
php artisan test --coverage --min=60 --coverage-html "$OUT/couverture" 2>&1 | tee "$OUT/couverture.log" || echec=1
php artisan route:list --path=api 2>&1 | tee "$OUT/routes-api.log" || echec=1
echo "Preuves générées dans $OUT/. Échanges HTTP réels : ./scripts/preuves-securite.sh (application lancée)."
if [ "$echec" -ne 0 ]; then
  echo "ÉCHEC : au moins une étape a échoué, voir les journaux dans $OUT/." >&2
fi
exit "$echec"
