#!/usr/bin/env bash
set -euo pipefail

BASE="${V1_BASE:-http://localhost:8000/api/v1}"
OUTPUT_DIR="${V1_OUTPUT_DIR:-/tmp/v1}"
CREATED_ID=''
TEST_DATE="$(php -r 'echo date("Y-m-d");')"

mkdir -p "$OUTPUT_DIR"

cleanup() {
    local exit_status=$?
    trap - EXIT

    if [[ -n "$CREATED_ID" ]]; then
        local cleanup_status
        if ! cleanup_status="$(
            curl -sS \
                -o "$OUTPUT_DIR/nettoyage.json" \
                -w '%{http_code}' \
                -X DELETE "$BASE/commandes/$CREATED_ID"
        )"; then
            printf 'Nettoyage impossible pour la commande %s.\n' "$CREATED_ID" >&2
            exit_status=1
        elif [[ "$cleanup_status" != 204 && "$cleanup_status" != 404 ]]; then
            printf 'Nettoyage: statut HTTP inattendu %s.\n' "$cleanup_status" >&2
            exit_status=1
        fi
    fi
    exit "$exit_status"
}
trap cleanup EXIT

request() {
    local name="$1"
    local method="$2"
    local path="$3"
    local expected_status="$4"
    shift 4

    local actual_status
    actual_status="$(
        curl -sS \
            -X "$method" \
            -D "$OUTPUT_DIR/$name.headers" \
            -o "$OUTPUT_DIR/$name.json" \
            -w '%{http_code}' \
            "$BASE$path" \
            "$@"
    )"
    printf '%s\n' "$actual_status" > "$OUTPUT_DIR/$name.status"

    if [[ "$actual_status" != "$expected_status" ]]; then
        printf '%s: attendu HTTP %s, reçu HTTP %s\n' \
            "$name" "$expected_status" "$actual_status" >&2
        return 1
    fi

    printf '%-24s HTTP %s\n' "$name" "$actual_status"
}

# Lectures et erreurs.
request liste GET /commandes 200
request commande_absente GET /commandes/999999 404
request route_inconnue GET /inconnu 404

# JSON invalide et données refusées par la validation v1.
request json_invalide POST /commandes 400 \
    -H 'Content-Type: application/json' \
    --data-binary '{'
request validation POST /commandes 400 \
    -H 'Content-Type: application/json' \
    --data-binary '{"client":"","montant":-1,"statut":"inconnu","date_cmd":"date-invalide"}'

# Création, lecture, modification, puis nettoyage de la commande de test.
request creation POST /commandes 201 \
    -H 'Content-Type: application/json' \
    --data-binary "{\"client\":\"Test API v1 temporaire\",\"montant\":15000,\"statut\":\"en_attente\",\"date_cmd\":\"$TEST_DATE\"}"

CREATED_ID="$(
    php -r '
        $data = json_decode(file_get_contents($argv[1]), true);
        if (!is_array($data) || !isset($data["id"]) || !is_numeric($data["id"])) {
            fwrite(STDERR, "Réponse de création sans identifiant valide.\n");
            exit(1);
        }
        echo (int) $data["id"];
    ' "$OUTPUT_DIR/creation.json"
)"

request lecture_creation GET "/commandes/$CREATED_ID" 200
request modification PUT "/commandes/$CREATED_ID" 200 \
    -H 'Content-Type: application/json' \
    --data-binary "{\"client\":\"Test API v1 temporaire\",\"montant\":18000,\"statut\":\"payee\",\"date_cmd\":\"$TEST_DATE\"}"
request suppression DELETE "/commandes/$CREATED_ID" 204
CREATED_ID=''

printf '\nRéponses enregistrées dans %s\n' "$OUTPUT_DIR"
