#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CODE_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
STAGE1_DIR="$CODE_DIR/stage1"
STAGE2_DIR="$CODE_DIR/stage2"
APP_DIR="${STAGE2_APP_DIR:-$STAGE2_DIR}"

if [ ! -d "$STAGE1_DIR" ]; then
    echo "ERROR: Stage 1 directory not found: $STAGE1_DIR" >&2
    exit 1
fi

if ! command -v php >/dev/null 2>&1 || ! command -v composer >/dev/null 2>&1 || \
   ! command -v unzip >/dev/null 2>&1; then
    echo "ERROR: PHP, Composer, and unzip must be installed in this shell." >&2
    echo "On Ubuntu/WSL, install unzip with: sudo apt-get install unzip" >&2
    exit 1
fi

if ! php -r 'exit(version_compare(PHP_VERSION, "8.4.0", ">=") ? 0 : 1);'; then
    echo "ERROR: Laravel 13 requires PHP 8.4 or newer." >&2
    exit 1
fi

if [ -e "$APP_DIR" ]; then
    echo "ERROR: Refusing to overwrite existing Stage 2 app: $APP_DIR" >&2
    exit 1
fi

if [ -n "${STAGE2_APP_DIR:-}" ]; then
    mkdir -p "$(dirname "$APP_DIR")"
    WORK_APP="$APP_DIR"
else
    WORK_DIR="$(mktemp -d "${TMPDIR:-/tmp}/finance-stage2.XXXXXX")"
    trap 'rm -rf -- "$WORK_DIR"' EXIT
    WORK_APP="$WORK_DIR/laravel-app"
fi

# Adapted from the ASE 230 Module 2 Laravel installation example.
# Build on the WSL filesystem so Composer can apply Unix file permissions.
cd "$(dirname "$WORK_APP")"
composer create-project laravel/laravel "$WORK_APP" "^13.0" --no-scripts

framework_version="$(php "$WORK_APP/artisan" --version)"
case "$framework_version" in
    "Laravel Framework 13."*) ;;
    *)
        echo "ERROR: Expected Laravel 13; found '$framework_version'." >&2
        exit 1
        ;;
esac

if [ "$WORK_APP" != "$APP_DIR" ]; then
    if [ -e "$APP_DIR" ]; then
        echo "ERROR: Refusing to overwrite existing Stage 2 app: $APP_DIR" >&2
        exit 1
    fi
    cp -R "$WORK_APP" "$APP_DIR"
fi

echo "Created Laravel app at: $APP_DIR"
