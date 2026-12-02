#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CODE_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
APP_DIR="${STAGE2_APP_DIR:-$CODE_DIR/stage2}"

if [ ! -f "$APP_DIR/artisan" ]; then
    echo "ERROR: Stage 2 Laravel app not found. Run 00_create_laravel_app.sh first." >&2
    exit 1
fi

if [ -n "${STAGE2_APP_DIR:-}" ]; then
    WORK_APP="$APP_DIR"
else
    WORK_DIR="$(mktemp -d "${TMPDIR:-/tmp}/finance-stage2-api.XXXXXX")"
    trap 'rm -rf -- "$WORK_DIR"' EXIT
    WORK_APP="$WORK_DIR/laravel-app"
    cp -R "$APP_DIR" "$WORK_APP"
fi

cd "$WORK_APP"

if [ ! -f .env ]; then
    if [ ! -f .env.example ]; then
        echo "ERROR: Laravel .env.example is missing." >&2
        exit 1
    fi
    cp .env.example .env
fi

# Adapted from the ASE 230 Module 2 API/Sanctum setup examples.
if [ ! -f routes/api.php ] || ! grep -Fq '"laravel/sanctum"' composer.json; then
    php artisan install:api --no-interaction --without-migration-prompt
fi

if ! grep -q '^APP_KEY=[^[:space:]]' .env; then
    php artisan key:generate
fi

if ! grep -Fq '"laravel/sanctum"' composer.json; then
    echo "ERROR: Laravel Sanctum was not added to composer.json." >&2
    exit 1
fi

if [ -z "${STAGE2_APP_DIR:-}" ]; then
    cp -R "$WORK_APP"/. "$APP_DIR"/
fi

echo "Prepared Laravel API routes and Sanctum."
echo "No database was created or migrated; configure Stage 2's separate database before migrations."
