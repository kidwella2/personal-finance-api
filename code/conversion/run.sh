#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CODE_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"

bash "$SCRIPT_DIR/prepare_stage2.sh"
cd "$CODE_DIR/stage2"
exec env APP_ENV=local DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
    DB_DATABASE=finance_stage2 DB_USERNAME=finance_stage2 DB_URL= DB_SOCKET= \
    php artisan serve --host=127.0.0.1 --port=8000
