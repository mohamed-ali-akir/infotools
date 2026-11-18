#!/usr/bin/env bash
# Exécute la campagne de tests et produit les preuves dans docs/rapport/
set -uo pipefail
OUT=docs/rapport
mkdir -p "$OUT"

{
  echo "Date : $(date -Iseconds)"; php -v | head -1; php artisan --version
} > "$OUT/environnement.txt"

php artisan test --testsuite=Feature --filter='IdorTest|ValidationTest|ThrottlingTest|AuditLogTest' 2>&1 | tee "$OUT/campagne-securite.log"
php artisan test 2>&1 | tee "$OUT/tous-les-tests.log"
php artisan test --coverage --min=60 2>&1 | tee "$OUT/couverture.log"   # nécessite pcov ou xdebug
php artisan route:list --path=api 2>&1 | tee "$OUT/routes-api.log"
echo "Preuves générées dans $OUT/ (joindre les captures d'écran/logs au rapport)."
