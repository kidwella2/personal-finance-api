#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
bash "$SCRIPT_DIR/../../stage1/api/reset_db.sh"
exec node "$SCRIPT_DIR/test_runner.js" "$@"
