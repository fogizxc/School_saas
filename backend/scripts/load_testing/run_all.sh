#!/usr/bin/env bash
set -euo pipefail

PORT=8088
HOST="127.0.0.1"
LOG_FILE="/tmp/lumora_loadtest_server.log"

echo "[INFO] Booting multi-worker PHP server on ${HOST}:${PORT}..."
export DB_CONNECTION=pgsql
export DB_HOST=127.0.0.1
export DB_PORT=5432
export DB_DATABASE=lumora_staging
export DB_USERNAME=raghavsharma.045
export DB_PASSWORD=""
export PHP_CLI_SERVER_WORKERS=8

php -S "${HOST}:${PORT}" -t public/ > "${LOG_FILE}" 2>&1 &
SERVER_PID=$!

cleanup() {
    echo "[INFO] Terminating server (PID: ${SERVER_PID})..."
    kill "${SERVER_PID}" 2>/dev/null || true
    wait "${SERVER_PID}" 2>/dev/null || true
    echo "[INFO] Cleaned up."
}
trap cleanup EXIT

# Wait for server to become responsive
for i in {1..20}; do
    if curl -s "http://${HOST}:${PORT}/health/live" >/dev/null 2>&1; then
        echo "[INFO] Server is responsive on attempt $i."
        break
    fi
    sleep 0.5
done

# Run Rigorous Two-Category Load Test Runner
python3 scripts/load_testing/load_test_runner_rigorous.py "http://${HOST}:${PORT}"
