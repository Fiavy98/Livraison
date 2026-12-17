#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
COOKIE_JAR="${COOKIE_JAR:-}"
CLIENT_ID="${CLIENT_ID:-}"
CSRF_TOKEN="${CSRF_TOKEN:-}"
DETAIL_ID="${DETAIL_ID:-1}"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

if [[ -z "$COOKIE_JAR" || ! -f "$COOKIE_JAR" ]]; then
	echo 'Définir COOKIE_JAR avec le fichier de cookies d’une session gestionnaire/admin authentifiée.' >&2
	exit 2
fi
if [[ ! "$CLIENT_ID" =~ ^[1-9][0-9]*$ ]]; then
	echo 'Définir CLIENT_ID avec l’identifiant d’un client actif.' >&2
	exit 2
fi
if [[ -z "$CSRF_TOKEN" ]]; then
	echo 'Définir CSRF_TOKEN avec le jeton de la session authentifiée.' >&2
	exit 2
fi

request() {
	local methode="$1" url="$2" expected="$3" body_file="${4:-}" name="$5"
	local args=(-sS -b "$COOKIE_JAR" -c "$COOKIE_JAR" -D "$TMP_DIR/$name.headers" -o "$TMP_DIR/$name.json" -w '%{http_code}')
	if [[ "$methode" != GET ]]; then
		args+=(-X "$methode" -H 'Content-Type: application/json' -H "X-CSRF-Token: $CSRF_TOKEN")
	fi
	if [[ -n "$body_file" ]]; then args+=(-d "@$body_file"); fi
	curl "${args[@]}" "$url" > "$TMP_DIR/$name.status"
	local actual
	actual="$(cat "$TMP_DIR/$name.status")"
	if [[ "$actual" != "$expected" ]]; then
		echo "$name : statut attendu $expected, reçu $actual" >&2
		cat "$TMP_DIR/$name.json" >&2
		exit 1
	fi
	if grep -Eiq '^(Deprecation|Sunset|Link):' "$TMP_DIR/$name.headers"; then
		echo "$name : la v2 ne doit pas porter les en-têtes de dépréciation de la v1." >&2
		cat "$TMP_DIR/$name.headers" >&2
		exit 1
	fi
	echo "$name : HTTP $actual"
}

API_V2="$BASE_URL/api/v2/livraisons"
request GET "$API_V2?page=1&limite=5&etat=EN_ATTENTE" 200 '' list
request GET "$API_V2/$DETAIL_ID" 200 '' detail
request GET "$API_V2/999999999" 404 '' missing
request GET "$API_V2?etat=ETAT_INCONNU" 400 '' invalid-filter
request GET "$API_V2?page=999999999999999999999999&limite=100" 400 '' invalid-pagination

cat > "$TMP_DIR/invalid.json" <<JSON
{"id_client":$CLIENT_ID,"adresse_collecte":"","adresse_destination":"Test","nom_destinataire":"Test","telephone_destinataire":"+261 34 00 000 00","description_colis":"Colis de test"}
JSON
request POST "$API_V2" 400 "$TMP_DIR/invalid.json" validation

cat > "$TMP_DIR/create.request.json" <<JSON
{"id_client":$CLIENT_ID,"adresse_collecte":"Adresse de collecte API","adresse_destination":"Adresse de destination API","nom_destinataire":"Test API","telephone_destinataire":"+261 34 00 000 00","description_colis":"Colis de test API","poids":1.5,"date_souhaitee":"2026-12-15","commentaire":"Créé par tests/v2.sh"}
JSON
request POST "$API_V2" 201 "$TMP_DIR/create.request.json" create
CREATED_ID="$(php -r '$d=json_decode(file_get_contents($argv[1]), true); echo (int)($d["id"] ?? 0);' "$TMP_DIR/create.json")"
if [[ "$CREATED_ID" -lt 1 ]]; then
	echo 'La réponse de création ne contient pas un identifiant valide.' >&2
	exit 1
fi

cat > "$TMP_DIR/update.request.json" <<JSON
{"id_client":$CLIENT_ID,"adresse_collecte":"Adresse de collecte API","adresse_destination":"Adresse de destination API","nom_destinataire":"Test API","telephone_destinataire":"+261 34 00 000 00","description_colis":"Colis de test API modifié","poids":1.5,"date_souhaitee":"2026-12-15","commentaire":"Créé par tests/v2.sh"}
JSON
request PUT "$API_V2/$CREATED_ID" 200 "$TMP_DIR/update.request.json" update
request DELETE "$API_V2/$CREATED_ID" 204 '' delete
