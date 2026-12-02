#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CODE_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
STAGE2_DIR="$CODE_DIR/stage2"
APP_DIR="$STAGE2_DIR"

if [ -e "$APP_DIR" ]; then
    echo "ERROR: Refusing to overwrite existing Stage 2 app: $APP_DIR" >&2
    echo "If this app was already created, run 01_prepare_laravel_api.sh separately." >&2
    exit 1
fi

WORK_DIR="$(mktemp -d "${TMPDIR:-/tmp}/finance-stage2-setup.XXXXXX")"
trap 'rm -rf -- "$WORK_DIR"' EXIT
WORK_APP="$WORK_DIR/laravel-app"

STAGE2_APP_DIR="$WORK_APP" bash "$SCRIPT_DIR/00_create_laravel_app.sh"
STAGE2_APP_DIR="$WORK_APP" bash "$SCRIPT_DIR/01_prepare_laravel_api.sh"

if [ -e "$APP_DIR" ]; then
    echo "ERROR: Refusing to overwrite existing Stage 2 app: $APP_DIR" >&2
    exit 1
fi

cp -R "$WORK_APP" "$APP_DIR"
echo "Stage 2 app is ready at: $APP_DIR"
echo "Stage 1 was not modified."
