#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
if [ -n "${API_BASE_URL:-}" ] && [ -z "${RESULTS_FILE:-}" ]; then
    echo "ERROR: Set RESULTS_FILE when using API_BASE_URL." >&2
    exit 1
fi
bash "$SCRIPT_DIR/../../stage1/api/reset_db.sh"
exec node "$SCRIPT_DIR/test_runner.js" "$@"
