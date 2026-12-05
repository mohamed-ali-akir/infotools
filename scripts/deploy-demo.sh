#!/usr/bin/env bash
# Mise à jour de l'instance de DÉMONSTRATION, à lancer SUR LE SERVEUR (alwaysdata) depuis le dossier du dépôt,
# à la main ou par le workflow .github/workflows/deploy-demo.yml. Pas à pas : docs/DEPLOIEMENT_DEMO.md
set -euo pipefail
cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
  echo ".env absent : le créer d'abord (docs/DEPLOIEMENT_DEMO.md, étape 4)" >&2
  exit 1
fi
# Garde-fou : ce script ne met à jour qu'une instance de démonstration, jamais une vraie production
if ! grep -qx 'DEMO_MODE=true' .env; then
  echo "DEMO_MODE=true absent de .env : ce script est réservé à l'instance de démonstration" >&2
  exit 1
fi

composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
echo "Démo à jour."
