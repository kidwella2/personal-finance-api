#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STAGE2_DIR="$(cd "$SCRIPT_DIR/../../stage2" && pwd)"

command -v node >/dev/null 2>&1 || { echo "ERROR: Node.js is required." >&2; exit 1; }

mode=docker
if [ "${1:-}" = "--local" ]; then
    mode=local
    shift
elif [ "${1:-}" = "--docker" ]; then
    shift
fi
for arg in "$@"; do
    if [ "$arg" != "--verbose" ]; then
        echo "ERROR: Unknown argument: $arg" >&2
        exit 1
    fi
done

if [ "$mode" = docker ]; then
    COMPOSE=(docker compose --project-directory "$STAGE2_DIR" --env-file "$STAGE2_DIR/.env.docker" -f "$STAGE2_DIR/compose.yaml")
    if ! "${COMPOSE[@]}" exec -T app sh -c 'test ! -f bootstrap/cache/config.php'; then
        echo "ERROR: Ensure the Docker app is running and its configuration is not cached." >&2
        exit 1
    fi
    "${COMPOSE[@]}" exec -T app php artisan migrate:fresh --seed --force
    export API_BASE_URL=http://127.0.0.1:8001
    export RESULTS_FILE=code/tests/javascript/stage2_test_results.txt
else
    if [ -f "$STAGE2_DIR/bootstrap/cache/config.php" ]; then
        echo "ERROR: Clear the cached Laravel configuration before running tests." >&2
        exit 1
    fi
    cd "$STAGE2_DIR"
    env APP_ENV=local DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
        DB_DATABASE=finance_stage2 DB_USERNAME=finance_stage2 DB_URL= DB_SOCKET= \
        php artisan migrate:fresh --seed --force
    export API_BASE_URL=http://127.0.0.1:8000
    export RESULTS_FILE=code/tests/javascript/stage2_local_test_results.txt
fi

cd "$STAGE2_DIR/../.."
exec node "$SCRIPT_DIR/test_runner.js" "$@"
