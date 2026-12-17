#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
COOKIE_JAR="${COOKIE_JAR:-}"
CLIENT_ID="${CLIENT_ID:-}"
CSRF_TOKEN="${CSRF_TOKEN:-}"
DETAIL_ID="${DETAIL_ID:-1}"
MODE="${MODE:-record}"
REFERENCE_DIR="${REFERENCE_DIR:-$(cd "$(dirname "$0")" && pwd)/.v1-reference}"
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
if [[ "$MODE" != record && "$MODE" != compare ]]; then
	echo 'MODE doit valoir record ou compare.' >&2
	exit 2
fi
if [[ "$MODE" == record ]]; then
	mkdir -p "$REFERENCE_DIR"
elif [[ ! -d "$REFERENCE_DIR" ]]; then
	echo 'Référence absente : exécuter une première fois avec MODE=record.' >&2
	exit 2
fi

capture() {
	local nom="$1" methode="$2" url="$3" expected="$4"
	local data_file="${5:-}"
	local args=(-sS -b "$COOKIE_JAR" -c "$COOKIE_JAR" -D "$TMP_DIR/$nom.headers" -o "$TMP_DIR/$nom.json" -w '%{http_code}')
	if [[ "$methode" != GET ]]; then
		args+=(-X "$methode" -H 'Content-Type: application/json' -H "X-CSRF-Token: $CSRF_TOKEN")
	fi
	if [[ -n "$data_file" ]]; then
		args+=(-d "@$data_file")
	fi
	curl "${args[@]}" "$url" > "$TMP_DIR/$nom.status"
	if [[ "$(cat "$TMP_DIR/$nom.status")" != "$expected" ]]; then
		echo "$nom : statut attendu $expected, reçu $(cat "$TMP_DIR/$nom.status")" >&2
		cat "$TMP_DIR/$nom.json" >&2
		exit 1
	fi
	for header in 'X-API-Version: 1' 'Deprecation: true' 'Sunset: Wed, 30 Jun 2027 23:59:59 GMT' 'Link: </api/v2/livraisons>; rel="successor-version"'; do
		if ! grep -Fqi "$header" "$TMP_DIR/$nom.headers"; then
			echo "$nom : en-tête de dépréciation absent ou incorrect : $header" >&2
			cat "$TMP_DIR/$nom.headers" >&2
			exit 1
		fi
	done

	if [[ "$nom" == create || "$nom" == update ]]; then
		php -r '$d=json_decode(file_get_contents($argv[1]), true); if (!is_array($d)) exit(1); foreach (["id", "code_suivi", "date_creation", "date_modification"] as $k) if (array_key_exists($k, $d)) $d[$k]="<variable>"; echo json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE), "\n";' "$TMP_DIR/$nom.json" > "$TMP_DIR/$nom.compare.json"
	else
		cp "$TMP_DIR/$nom.json" "$TMP_DIR/$nom.compare.json"
	fi
	if [[ "$nom" == list || "$nom" == detail || "$nom" == create || "$nom" == update ]]; then
		php -r '
		$data=json_decode(file_get_contents($argv[1]), true);
		$rows=is_array($data) && array_key_exists("id", $data) ? [$data] : $data;
		$expected=["id","code_suivi","id_client","adresse_collecte","adresse_destination","nom_destinataire","telephone_destinataire","description_colis","poids","date_souhaitee","commentaire","etat","date_creation","date_modification","deleted_at"];
		if (!is_array($rows)) exit(1);
		foreach ($rows as $row) {
			if (!is_array($row)) exit(1);
			$keys=array_keys($row); sort($keys); sort($expected);
			if ($keys !== $expected) { fwrite(STDERR, "Contrat v1 modifié : champs inattendus.\n"); exit(1); }
		}
		' "$TMP_DIR/$nom.json"
	fi

	if [[ "$MODE" == record ]]; then
		cp "$TMP_DIR/$nom.compare.json" "$REFERENCE_DIR/$nom.json"
		cp "$TMP_DIR/$nom.status" "$REFERENCE_DIR/$nom.status"
	else
		diff -u "$REFERENCE_DIR/$nom.status" "$TMP_DIR/$nom.status"
		diff -u "$REFERENCE_DIR/$nom.json" "$TMP_DIR/$nom.compare.json"
	fi
}

API_V1="$BASE_URL/api/v1/livraisons"
UNKNOWN_STATUS="$(curl -sS -o "$TMP_DIR/unknown-version.json" -w '%{http_code}' "$BASE_URL/api/v9/livraisons")"
if [[ "$UNKNOWN_STATUS" != 404 ]] || ! php -r '$body=json_decode(file_get_contents($argv[1]), true); exit(is_array($body) && isset($body["erreur"]) ? 0 : 1);' "$TMP_DIR/unknown-version.json"; then
	echo 'Une version inconnue doit répondre 404 avec un corps JSON contenant erreur.' >&2
	cat "$TMP_DIR/unknown-version.json" >&2
	exit 1
fi
echo 'version inconnue : HTTP 404 JSON'
NEGOCIATION_V1_STATUS="$(curl -sS -b "$COOKIE_JAR" -H 'Accept: application/vnd.livraison.v1+json' -D "$TMP_DIR/negocie-v1.headers" -o "$TMP_DIR/negocie-v1.json" -w '%{http_code}' "$BASE_URL/api/livraisons")"
if [[ "$NEGOCIATION_V1_STATUS" != 200 ]] || ! grep -Fqi 'X-API-Version: 1' "$TMP_DIR/negocie-v1.headers" || ! grep -Fqi 'Deprecation: true' "$TMP_DIR/negocie-v1.headers"; then
	echo 'La négociation v1 par Accept doit conserver le format v1 et annoncer sa dépréciation.' >&2
	cat "$TMP_DIR/negocie-v1.headers" "$TMP_DIR/negocie-v1.json" >&2
	exit 1
fi
capture list GET "$API_V1" 200
capture detail GET "$API_V1/$DETAIL_ID" 200
capture missing GET "$API_V1/999999999" 404

cat > "$TMP_DIR/invalid.json" <<'JSON'
{"id_client":1,"adresse_collecte":"","adresse_destination":"Test","nom_destinataire":"Test","telephone_destinataire":"+261 34 00 000 00","description_colis":"Colis de test"}
JSON
sed "s/\"id_client\":1/\"id_client\":$CLIENT_ID/" "$TMP_DIR/invalid.json" > "$TMP_DIR/invalid-client.json"
capture validation POST "$API_V1" 400 "$TMP_DIR/invalid-client.json"

cat > "$TMP_DIR/create.request.json" <<JSON
{"id_client":$CLIENT_ID,"adresse_collecte":"Adresse de collecte API","adresse_destination":"Adresse de destination API","nom_destinataire":"Test API","telephone_destinataire":"+261 34 00 000 00","description_colis":"Colis de test API","poids":1.5,"date_souhaitee":"2026-12-15","commentaire":"Créé par tests/v1.sh"}
JSON
capture create POST "$API_V1" 201 "$TMP_DIR/create.request.json"
CREATED_ID="$(php -r '$d=json_decode(file_get_contents($argv[1]), true); echo (int)($d["id"] ?? 0);' "$TMP_DIR/create.json")"
if [[ "$CREATED_ID" -lt 1 ]]; then
	echo 'La réponse de création ne contient pas un identifiant valide.' >&2
	exit 1
fi

sed "s/Colis de test API/Colis de test API modifié/" "$TMP_DIR/create.request.json" > "$TMP_DIR/update.request.json"
capture update PUT "$API_V1/$CREATED_ID" 200 "$TMP_DIR/update.request.json"
capture delete DELETE "$API_V1/$CREATED_ID" 204
