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

php artisan config:clear -q
php artisan test --filter='IdorTest|ValidationTest|ThrottlingTest|AuditLogTest|ManagerAccessTest|ApiErrorsTest|AuditQueriesTest|SecurityHeadersTest|LdapTlsTest|LdapRoleTest|PortalProtectionTest|ArrayInputTest' 2>&1 | tee "$OUT/campagne-securite.log"
php artisan test 2>&1 | tee "$OUT/tous-les-tests.log"
php artisan test --coverage --min=60 --coverage-html "$OUT/couverture" 2>&1 | tee "$OUT/couverture.log"
php artisan route:list --path=api 2>&1 | tee "$OUT/routes-api.log"
echo "Preuves générées dans $OUT/. Échanges HTTP réels : ./scripts/preuves-securite.sh (application lancée)."
