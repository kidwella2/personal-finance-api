#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CODE_DIR="$(cd "$SCRIPT_DIR/../.." && pwd)"
TEST_DIR="$(mktemp -d "${TMPDIR:-/tmp}/finance-conversion-test.XXXXXX")"
MYSQL_PID=""
HTTP_PID=""
MOUNT_DIR=""
cleanup() {
    if [ -n "$HTTP_PID" ]; then
        kill "$HTTP_PID" 2>/dev/null || true
        wait "$HTTP_PID" 2>/dev/null || true
    fi
    if [ -n "$MYSQL_PID" ]; then
        mysqladmin --no-defaults --protocol=socket --socket="$TEST_DIR/mysql.sock" \
            --user=root shutdown 2>/dev/null || kill "$MYSQL_PID" 2>/dev/null || true
        wait "$MYSQL_PID" 2>/dev/null || true
    fi
    if [ -n "$MOUNT_DIR" ]; then rm -rf -- "$MOUNT_DIR"; fi
    rm -rf -- "$TEST_DIR"
}
trap cleanup EXIT

for command in mysqld mysql mysqladmin php composer openssl unzip python3 node curl; do
    command -v "$command" >/dev/null 2>&1 || { echo "ERROR: $command is required." >&2; exit 1; }
done

mkdir "$TEST_DIR/data"
mysqld --no-defaults --initialize-insecure --datadir="$TEST_DIR/data" --log-error="$TEST_DIR/init.log" || {
    cat "$TEST_DIR/init.log" >&2
    exit 1
}
mysqld --no-defaults --datadir="$TEST_DIR/data" --socket="$TEST_DIR/mysql.sock" \
    --pid-file="$TEST_DIR/mysql.pid" --skip-networking --log-error="$TEST_DIR/mysql.log" &
MYSQL_PID=$!
for i in $(seq 1 60); do
    if mysqladmin --no-defaults --protocol=socket --socket="$TEST_DIR/mysql.sock" --user=root ping >/dev/null 2>&1; then
        break
    fi
    if ! kill -0 "$MYSQL_PID" 2>/dev/null; then cat "$TEST_DIR/mysql.log" >&2; exit 1; fi
    sleep 1
done
ADMIN=(mysql --no-defaults --protocol=socket --socket="$TEST_DIR/mysql.sock" --user=root)
"${ADMIN[@]}" -e 'CREATE DATABASE finance_db; CREATE TABLE finance_db.sentinel (value INT); INSERT INTO finance_db.sentinel VALUES (42)'

make_workspace() {
    mkdir -p "$1/code/stage1"
    cp -R "$CODE_DIR/conversion" "$1/code/conversion"
}

make_workspace "$TEST_DIR/first"
export STAGE2_MYSQL_SOCKET="$TEST_DIR/mysql.sock"
unset STAGE2_DB_PASSWORD
export DB_CONNECTION=mysql DB_DATABASE=finance_db DB_USERNAME=root DB_URL=
bash "$TEST_DIR/first/code/conversion/prepare_stage2.sh"
bash "$TEST_DIR/first/code/conversion/prepare_stage2.sh"
unset DB_CONNECTION DB_DATABASE DB_USERNAME DB_URL
PASSWORD="$(sed -n 's/^DB_PASSWORD=//p' "$TEST_DIR/first/code/stage2/.env")"
[ "$("${ADMIN[@]}" -N -e 'SELECT COUNT(*) FROM finance_stage2.users')" = 2 ]
"${ADMIN[@]}" -e "INSERT INTO finance_stage2.transactions (month, name, amount) VALUES ('2026-11', 'preserve', 5)"

make_workspace "$TEST_DIR/conflict"
if bash "$TEST_DIR/conflict/code/conversion/prepare_stage2.sh" >"$TEST_DIR/conflict.log" 2>&1; then
    echo "ERROR: Existing database was unexpectedly reused without credentials." >&2
    exit 1
fi
grep -q 'already exists' "$TEST_DIR/conflict.log"
[ ! -e "$TEST_DIR/conflict/code/stage2" ]

make_workspace "$TEST_DIR/recovery"
export STAGE2_DB_PASSWORD="$PASSWORD"
bash "$TEST_DIR/recovery/code/conversion/prepare_stage2.sh"
[ "$("${ADMIN[@]}" -N -e 'SELECT COUNT(*) FROM finance_stage2.transactions')" = 1 ]
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' "$TEST_DIR/recovery/code/stage2/.env"
cp "$TEST_DIR/recovery/code/stage2/.env" "$TEST_DIR/expected-env"
cp "$TEST_DIR/expected-env" "$TEST_DIR/recovery/code/stage2/.env.backup"
bash "$TEST_DIR/recovery/code/conversion/prepare_stage2.sh"
cmp "$TEST_DIR/expected-env" "$TEST_DIR/recovery/code/stage2/.env.backup"

cp "$TEST_DIR/recovery/code/stage2/.env" "$TEST_DIR/configured-env"
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' "$TEST_DIR/recovery/code/stage2/.env"
printf '\n# Different configuration\n' >> "$TEST_DIR/recovery/code/stage2/.env"
if bash "$TEST_DIR/recovery/code/conversion/prepare_stage2.sh" >"$TEST_DIR/backup-refusal.log" 2>&1; then
    echo "ERROR: Setup accepted a conflicting configuration backup." >&2
    exit 1
fi
grep -q 'different .env.backup' "$TEST_DIR/backup-refusal.log"
cmp "$TEST_DIR/expected-env" "$TEST_DIR/recovery/code/stage2/.env.backup"
cp "$TEST_DIR/configured-env" "$TEST_DIR/recovery/code/stage2/.env"

MOUNT_DIR="$(mktemp -d "$CODE_DIR/.finance-conversion-test.XXXXXX")"
make_workspace "$MOUNT_DIR"
bash "$MOUNT_DIR/code/conversion/prepare_stage2.sh"
sed 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' "$MOUNT_DIR/code/stage2/.env" > "$TEST_DIR/mounted-env-expected"
cp "$TEST_DIR/mounted-env-expected" "$MOUNT_DIR/code/stage2/.env"
cp "$TEST_DIR/mounted-env-expected" "$MOUNT_DIR/code/stage2/.env.backup"
bash "$MOUNT_DIR/code/conversion/prepare_stage2.sh"
cmp "$TEST_DIR/mounted-env-expected" "$MOUNT_DIR/code/stage2/.env.backup"
grep -q '^DB_CONNECTION=mysql$' "$MOUNT_DIR/code/stage2/.env"
unset STAGE2_DB_PASSWORD

printf '\n// Local change must be preserved.\n' >> "$TEST_DIR/recovery/code/stage2/routes/api.php"
if bash "$TEST_DIR/recovery/code/conversion/prepare_stage2.sh" >"$TEST_DIR/refusal.log" 2>&1; then
    echo "ERROR: Setup overwrote a local application change." >&2
    exit 1
fi
grep -q 'Stage 2 differs from its template' "$TEST_DIR/refusal.log"
grep -q 'Local change must be preserved' "$TEST_DIR/recovery/code/stage2/routes/api.php"
cp "$TEST_DIR/recovery/code/conversion/finance-api/routes/api.php" "$TEST_DIR/recovery/code/stage2/routes/api.php"

cd "$TEST_DIR/recovery/code/stage2"
env DB_CONNECTION=mysql DB_DATABASE=finance_stage2 DB_USERNAME=finance_stage2 \
    DB_PASSWORD="$PASSWORD" DB_SOCKET="$TEST_DIR/mysql.sock" DB_URL= \
    CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync php artisan test
env DB_CONNECTION=mysql DB_DATABASE=finance_stage2 DB_USERNAME=finance_stage2 \
    DB_PASSWORD="$PASSWORD" DB_SOCKET="$TEST_DIR/mysql.sock" DB_URL= php artisan migrate --seed --force

PORT="$(python3 -c 'import socket; s=socket.socket(); s.bind(("127.0.0.1", 0)); print(s.getsockname()[1]); s.close()')"
php -S "127.0.0.1:$PORT" -t public >"$TEST_DIR/http.log" 2>&1 &
HTTP_PID=$!
for i in $(seq 1 60); do
    if curl --silent --fail "http://127.0.0.1:$PORT/" >/dev/null; then break; fi
    if ! kill -0 "$HTTP_PID" 2>/dev/null; then cat "$TEST_DIR/http.log" >&2; exit 1; fi
    sleep 1
done
curl --silent --fail "http://127.0.0.1:$PORT/" >/dev/null
API_BASE_URL="http://127.0.0.1:$PORT" RESULTS_FILE="$TEST_DIR/results.txt" \
    node "$CODE_DIR/tests/javascript/test_runner.js"
[ "$("${ADMIN[@]}" -N -e 'SELECT value FROM finance_db.sentinel')" = 42 ]
echo "Conversion, recovery, overwrite protection, and Stage 1 isolation passed."
