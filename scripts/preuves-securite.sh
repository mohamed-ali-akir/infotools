#!/usr/bin/env bash
# Rejoue les attaques de la campagne de sécurité contre l'application LANCÉE et enregistre
# les vraies réponses HTTP (preuves du rapport d'exécution).
#
# Prérequis : base de test remplie et annuaire simulé
#   php artisan migrate:fresh --seed      (APP_ENV=local et LDAP_FAKE=true dans .env)
#   php artisan serve                     (dans un autre terminal)
# Utilisation : ./scripts/preuves-securite.sh [URL]   (par défaut http://127.0.0.1:8000)
set -uo pipefail
cd "$(dirname "$0")/.."
BASE="${1:-http://127.0.0.1:8000}/api/v1"
OUT=docs/rapport/preuves-http.log
mkdir -p docs/rapport

# Envoie une requête et affiche : méthode, URL, corps envoyé, code HTTP, en-têtes utiles, réponse
call() { # call METHODE URL [JETON] [CORPS_JSON]
  local method=$1 url=$2 token=${3:-} body=${4:-}
  echo "> $method $url ${body:+  $body}"
  curl -s -i -X "$method" "$BASE$url" -H 'Accept: application/json' -H 'Content-Type: application/json' \
    ${token:+-H "Authorization: Bearer $token"} ${body:+-d "$body"} \
    | tr -d '\r' | grep -E '^HTTP/|^Retry-After|^X-RateLimit|^\{|^\[' \
    | php -r 'while (($l = fgets(STDIN)) !== false) { $j = json_decode($l); echo "< ", $j === null ? $l : json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL; }'
  echo
}
login() { curl -s "$BASE/login" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d "{\"username\":\"$1\",\"password\":\"password\"}" | php -r 'echo json_decode(stream_get_contents(STDIN))->token;'; }

ALICE=$(login alice.martin)
# Sans jeton (application arrêtée, annuaire simulé désactivé), toutes les « preuves » seraient
# de simples 401 : on s'arrête avant d'écraser le journal.
if [ -z "$ALICE" ]; then
  echo "Connexion d'alice.martin impossible sur $BASE : application lancée ? LDAP_FAKE=true ?" >&2
  exit 1
fi
BOB_CLIENT=$(php artisan tinker --execute 'echo App\Models\Client::whereHas("user", fn ($q) => $q->where("username", "bob.durand"))->value("id");')
BOB_RDV=$(php artisan tinker --execute 'echo App\Models\Appointment::whereHas("user", fn ($q) => $q->where("username", "bob.durand"))->value("id");')
ALICE_CLIENT=$(php artisan tinker --execute 'echo App\Models\Client::whereHas("user", fn ($q) => $q->where("username", "alice.martin"))->value("id");')

{
echo "CAMPAGNE DE TESTS DE SÉCURITÉ – échanges HTTP réels avec l'API ($BASE)"
echo "Date : $(date -Iseconds)"
echo "Attaquant : alice.martin (commerciale). Cible : données de bob.durand (client $BOB_CLIENT, RDV $BOB_RDV)."
echo
echo "=== 1. CONTRÔLE D'ACCÈS / IDOR : attendu 403, données inchangées ==="
call GET "/clients/$BOB_CLIENT" "$ALICE"
call PUT "/clients/$BOB_CLIENT" "$ALICE" '{"name":"Piraté"}'
call DELETE "/clients/$BOB_CLIENT" "$ALICE"
call GET "/clients/$BOB_CLIENT/purchases" "$ALICE"
call PUT "/appointments/$BOB_RDV" "$ALICE" '{"subject":"Piraté"}'
echo "Création d'un RDV sur le client de Bob (attendu 422 : client refusé) :"
call POST "/appointments" "$ALICE" "{\"client_id\":$BOB_CLIENT,\"starts_at\":\"2030-01-01 10:00:00\",\"subject\":\"Intrusion\"}"
echo "Vérification en base : nom du client de Bob = $(php artisan tinker --execute "echo App\Models\Client::find($BOB_CLIENT)->name;")"
echo
echo "=== 2. VALIDATION SERVEUR : attendu 422 avec messages ==="
call POST "/clients" "$ALICE" '{"name":"<script>alert(1)</script>","email":"pas-un-email","status":"vip"}'
call PUT "/clients/$ALICE_CLIENT" "$ALICE" '{"phone":"abc; DROP TABLE clients"}'
call POST "/appointments" "$ALICE" "{\"client_id\":$ALICE_CLIENT,\"starts_at\":\"2020-01-01 10:00:00\",\"subject\":\"Dans le passé\"}"
call POST "/login" "" '{"username":"*)(uid=*))(|(uid=*","password":"x"}'
call POST "/login" "" "{\"username\":\"' OR 1=1 --\",\"password\":\"x\"}"
echo "=== 3. AUTHENTIFICATION : sans jeton, attendu 401 ==="
call GET "/clients"
echo "=== 4. LIMITATION DE DÉBIT : 5 essais par minute, le 6e est refusé (429 + Retry-After) ==="
for i in 1 2 3 4 5 6; do echo "Essai $i"; call POST "/login" "" '{"username":"bob.durand","password":"mauvais"}'; done
echo "=== 5. JOURNALISATION : dernières lignes d'audit (dont les échecs de connexion ci-dessus) ==="
php artisan tinker --execute 'foreach (App\Models\AuditLog::latest("id")->limit(8)->get()->reverse() as $l) { echo $l->created_at, " | user=", $l->user_id ?? "-", " | ", $l->action, " | ", $l->table_name ?? "-", "#", $l->row_id ?? "-", " | ", json_encode($l->changed, JSON_UNESCAPED_UNICODE), PHP_EOL; }'
echo
echo "Aucune ligne UPDATE/DELETE sur le client $BOB_CLIENT n'a été écrite par les tentatives refusées :"
php artisan tinker --execute "echo App\Models\AuditLog::where(['table_name' => 'clients', 'row_id' => $BOB_CLIENT])->whereIn('action', ['UPDATE', 'DELETE'])->count(), ' ligne(s)', PHP_EOL;"
echo
echo "Tentatives refusées d'alice.martin enregistrées (ACCESS_DENIED) :"
php artisan tinker --execute 'foreach (App\Models\AuditLog::where("action", "ACCESS_DENIED")->whereHas("user", fn ($q) => $q->where("username", "alice.martin"))->get() as $l) { echo $l->created_at, " | ", $l->table_name, "#", $l->row_id, " | ", json_encode($l->changed), PHP_EOL; }'
echo
echo "=== 6. REQUÊTES D'ANALYSE DU JOURNAL ==="
php artisan audit:analyse
} 2>&1 | tee "$OUT"
echo "Preuves enregistrées dans $OUT"
