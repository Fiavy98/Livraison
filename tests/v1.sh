#!/usr/bin/env bash
set -euo pipefail

# Lancer le serveur sur une base de demonstration temporaire, puis executer :
# bash tests/v1.sh ../webservice/v1-reference
base="${V1_BASE_URL:-http://localhost:8000}"
dossier="${1:?Indiquer le dossier des reponses de reference}"
mkdir -p "$dossier"
cookies=$(mktemp)
trap 'rm -f -- "$cookies"' EXIT

page=$(curl --silent --show-error --fail --cookie-jar "$cookies" "$base/connexion")
jeton=$(printf '%s\n' "$page" | sed -n '/name="csrf_token"/{n;s/.*value="\([^"]*\)".*/\1/p;}')
test -n "$jeton"
connexion=$(curl --silent --show-error --cookie "$cookies" --cookie-jar "$cookies" \
    --output /dev/null --write-out '%{http_code}' \
    --data-urlencode "csrf_token=$jeton" --data-urlencode 'email=client@test.mg' \
    --data-urlencode 'password=Test1234' "$base/connexion")
test "$connexion" = 303

appel() {
    local nom=$1 attendu=$2 code
    shift 2
    code=$(curl --silent --show-error --cookie "$cookies" \
        --output "$dossier/$nom.json" --write-out '%{http_code}' "$@")
    printf '%s %s\n' "$nom" "$code"
    if [[ "$code" != "$attendu" ]]; then
        cat "$dossier/$nom.json" >&2
        return 1
    fi
}

api="$base/api/v1/livraisons"
donnees='{"adresse_collecte":"Collecte TP","adresse_destination":"Destination TP","nom_destinataire":"Rakoto","telephone_destinataire":"0341234567","description_colis":"Colis TP","poids":2,"date_souhaitee":"2026-12-15"}'
modification='{"adresse_collecte":"Collecte TP","adresse_destination":"Destination modifiee","nom_destinataire":"Rakoto","telephone_destinataire":"0341234567","description_colis":"Colis TP","poids":3}'

appel liste 200 "$api"
appel detail 200 "$api/1"
appel introuvable 404 "$api/999999"
appel creation 201 --header 'Content-Type: application/json' --data "$donnees" "$api"
id=$(sed -n 's/.*"id":[[:space:]]*\([0-9][0-9]*\).*/\1/p' "$dossier/creation.json")
[[ "$id" =~ ^[0-9]+$ ]]
appel modification 200 --request PUT --header 'Content-Type: application/json' \
    --data "$modification" "$api/$id"
appel validation 400 --header 'Content-Type: application/json' \
    --data "${donnees/\"poids\":2/\"poids\":-5}" "$api"
appel suppression 204 --request DELETE "$api/$id"
test ! -s "$dossier/suppression.json"
appel supprimee 404 "$api/$id"
