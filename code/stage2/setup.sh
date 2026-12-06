#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="$SCRIPT_DIR/.env.docker"

fail() { echo "ERROR: $*" >&2; exit 1; }

command -v docker >/dev/null 2>&1 || fail "Docker is required."
command -v openssl >/dev/null 2>&1 || fail "OpenSSL is required."
docker compose version >/dev/null 2>&1 || fail "Docker Compose v2 is required."
docker info >/dev/null 2>&1 || fail "The Docker engine is not available."

if [ ! -e "$ENV_FILE" ]; then
    APP_KEY="base64:$(openssl rand -base64 32 | tr -d '\n')"
    DB_PASSWORD="$(openssl rand -hex 32)"
    DB_ROOT_PASSWORD="$(openssl rand -hex 32)"
    (umask 077; set -o noclobber; printf 'APP_KEY=%s\nDB_PASSWORD=%s\nDB_ROOT_PASSWORD=%s\n' \
        "$APP_KEY" "$DB_PASSWORD" "$DB_ROOT_PASSWORD" > "$ENV_FILE") \
        || fail "Could not create .env.docker without overwriting an existing file."
fi

for key in APP_KEY DB_PASSWORD DB_ROOT_PASSWORD; do
    grep -q "^${key}=." "$ENV_FILE" || fail "$ENV_FILE is missing $key."
done

COMPOSE=(docker compose --project-directory "$SCRIPT_DIR" --env-file "$ENV_FILE" -f "$SCRIPT_DIR/compose.yaml")
"${COMPOSE[@]}" up --build --detach
"${COMPOSE[@]}" exec -T app php artisan migrate --seed --force
"${COMPOSE[@]}" exec -T app php artisan route:list

echo "Stage 2 is ready at http://127.0.0.1:8001"
echo "Database data is stored in the Stage 2 Docker volume."
