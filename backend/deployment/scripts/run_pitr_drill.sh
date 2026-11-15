#!/usr/bin/env bash
# ==============================================================================
# Inspired Academy (Lumora Multi-School SaaS) — Physical PITR & RPO/RTO Drill
# Executes Section 5 & Section 6 Empirical Point-in-Time Recovery Verification
# ==============================================================================

set -euo pipefail

BASE_BACKUP_DIR="/tmp/lumora_pitr_basebackup"
RECOVERY_CLUSTER_DIR="/tmp/lumora_pitr_recovery_cluster"
WAL_ARCHIVE_DIR="/tmp/lumora_wal_archive"
DB_USER="$(whoami)"
PRIMARY_PORT=5432
RECOVERY_PORT=5433
PG_BIN_DIR="/opt/homebrew/opt/postgresql@16/bin"

echo "=== STEP 0: Preparing Test Environment ==="
rm -rf "$BASE_BACKUP_DIR" "$RECOVERY_CLUSTER_DIR"
mkdir -p "$BASE_BACKUP_DIR" "$RECOVERY_CLUSTER_DIR" "$WAL_ARCHIVE_DIR"

psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -c "TRUNCATE TABLE dr_pitr_canary_ledger;" > /dev/null

T0_START=$(date -u +"%Y-%m-%d %H:%M:%S.%3N%z")
echo "[T0: $T0_START] Creating Physical Base Backup via pg_basebackup..."
"$PG_BIN_DIR/pg_basebackup" -h 127.0.0.1 -p "$PRIMARY_PORT" -U "$DB_USER" -D "$BASE_BACKUP_DIR" -Ft -z -P
T0_END=$(date -u +"%Y-%m-%d %H:%M:%S.%3N%z")
echo "[T0: $T0_END] Physical Base Backup completed at: $BASE_BACKUP_DIR"

sleep 2

# T1: Canary A
echo "=== STEP 1: Committing Canary Transaction A (School Alpha Fee Payment) ==="
psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -c "
INSERT INTO dr_pitr_canary_ledger (canary_id, tenant_school_id, transaction_reference, amount, status)
VALUES ('CANARY-A-TX101', 1, 'FEE-ALPHA-101', 15000.00, 'COMPLETED');
"
T1_TS=$(psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -t -A -c \
    "SELECT committed_at FROM dr_pitr_canary_ledger WHERE canary_id='CANARY-A-TX101';")
echo "[T1] Canary A Committed at: $T1_TS"

sleep 2

# T2: Canary B
echo "=== STEP 2: Committing Canary Transaction B (School Beta Fee Payment) ==="
psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -c "
INSERT INTO dr_pitr_canary_ledger (canary_id, tenant_school_id, transaction_reference, amount, status)
VALUES ('CANARY-B-TX102', 2, 'FEE-BETA-102', 27500.00, 'COMPLETED');
"
T2_TS=$(psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -t -A -c \
    "SELECT committed_at FROM dr_pitr_canary_ledger WHERE canary_id='CANARY-B-TX102';")
echo "[T2] Canary B Committed at: $T2_TS"

sleep 1

# Designate Recovery Target Time (Between T2 and T3)
TARGET_RECOVERY_TIME=$(psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -t -A -c \
    "SELECT clock_timestamp();")
echo ">>> DESIGNATED RECOVERY TARGET TIMESTAMP: $TARGET_RECOVERY_TIME <<<"

sleep 2

# T3: Canary C (Committed AFTER designated recovery target)
echo "=== STEP 3: Committing Canary Transaction C (School Alpha Later Transaction) ==="
psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -c "
INSERT INTO dr_pitr_canary_ledger (canary_id, tenant_school_id, transaction_reference, amount, status)
VALUES ('CANARY-C-TX103', 1, 'FEE-ALPHA-103', 45000.00, 'COMPLETED');
"
T3_TS=$(psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -t -A -c \
    "SELECT committed_at FROM dr_pitr_canary_ledger WHERE canary_id='CANARY-C-TX103';")
echo "[T3] Canary C Committed at: $T3_TS"

sleep 1

# T4: Archive WAL
echo "=== STEP 4: Archiving Write-Ahead Logs ==="
psql -U "$DB_USER" -h 127.0.0.1 -p "$PRIMARY_PORT" -d lumora_staging -c "SELECT pg_switch_wal();"
sleep 1

# T5: Failure Injection / Incident Declaration
INCIDENT_DECLARATION_START=$(python3 -c 'import time; print(time.time())')
INCIDENT_TIME=$(date -u +"%Y-%m-%d %H:%M:%S.%3N%z")
echo "=== STEP 5: Incident Simulated at: $INCIDENT_TIME ==="

# T6: Restore Base Backup into Recovery Cluster
echo "=== STEP 6: Unpacking Base Backup into Recovery Directory ==="
tar -xzf "$BASE_BACKUP_DIR/base.tar.gz" -C "$RECOVERY_CLUSTER_DIR"
chmod 0700 "$RECOVERY_CLUSTER_DIR"
mkdir -p "$RECOVERY_CLUSTER_DIR/pg_wal"
tar -xzf "$BASE_BACKUP_DIR/pg_wal.tar.gz" -C "$RECOVERY_CLUSTER_DIR/pg_wal"
chmod 0700 "$RECOVERY_CLUSTER_DIR/pg_wal"

# Configure Recovery Settings in Recovery Cluster
touch "$RECOVERY_CLUSTER_DIR/recovery.signal"
cat << EOF >> "$RECOVERY_CLUSTER_DIR/postgresql.conf"

# Lumora PITR Recovery Configuration
port = $RECOVERY_PORT
restore_command = 'cp $WAL_ARCHIVE_DIR/%f %p'
recovery_target_time = '$TARGET_RECOVERY_TIME'
recovery_target_action = 'promote'
archive_mode = off
EOF

# T7: Replay WAL to Selected Recovery Target
echo "=== STEP 7: Starting PostgreSQL Recovery Instance on Port $RECOVERY_PORT ==="
"$PG_BIN_DIR/postgres" -D "$RECOVERY_CLUSTER_DIR" -p "$RECOVERY_PORT" > /tmp/pitr_recovery.log 2>&1 &
RECOVERY_PID=$!

echo "Waiting for recovery instance to finish WAL replay and promote..."
for i in {1..30}; do
    if "$PG_BIN_DIR/pg_isready" -h 127.0.0.1 -p "$RECOVERY_PORT" -q; then
        echo "PostgreSQL recovery instance is ready on port $RECOVERY_PORT (after ${i}s)!"
        break
    fi
    sleep 1
done

DB_READY_TIME=$(python3 -c 'import time; print(time.time())')

# T8: Validate Recovered Transactions
echo "=== STEP 8: Validating Recovered Canary Ledger ==="
psql -U "$DB_USER" -h 127.0.0.1 -p "$RECOVERY_PORT" -d lumora_staging -c "
SELECT canary_id, tenant_school_id, transaction_reference, amount, status, committed_at 
FROM dr_pitr_canary_ledger 
ORDER BY id;
"

CANARY_A_COUNT=$(psql -U "$DB_USER" -h 127.0.0.1 -p "$RECOVERY_PORT" -d lumora_staging -t -A -c \
    "SELECT count(*) FROM dr_pitr_canary_ledger WHERE canary_id='CANARY-A-TX101';")
CANARY_B_COUNT=$(psql -U "$DB_USER" -h 127.0.0.1 -p "$RECOVERY_PORT" -d lumora_staging -t -A -c \
    "SELECT count(*) FROM dr_pitr_canary_ledger WHERE canary_id='CANARY-B-TX102';")
CANARY_C_COUNT=$(psql -U "$DB_USER" -h 127.0.0.1 -p "$RECOVERY_PORT" -d lumora_staging -t -A -c \
    "SELECT count(*) FROM dr_pitr_canary_ledger WHERE canary_id='CANARY-C-TX103';")
RECOVERED_TABLE_COUNT=$(psql -U "$DB_USER" -h 127.0.0.1 -p "$RECOVERY_PORT" -d lumora_staging -t -A -c \
    "SELECT count(*) FROM information_schema.tables WHERE table_schema='public';")

echo "--- RESULTS ---"
echo "Canary A Count (Expected 1): $CANARY_A_COUNT"
echo "Canary B Count (Expected 1): $CANARY_B_COUNT"
echo "Canary C Count (Expected 0 - committed after target): $CANARY_C_COUNT"
echo "Recovered Public Tables: $RECOVERED_TABLE_COUNT"

# Verify Application Smoke Test against Recovered DB
SMOKE_RESULT=$(cd backend && DB_PORT=$RECOVERY_PORT /opt/homebrew/opt/php@8.5/bin/php artisan test --filter=ExampleTest 2>&1 || true)
echo "Smoke test on recovered DB: $SMOKE_RESULT"

FULL_SERVICE_TIME=$(python3 -c 'import time; print(time.time())')
DB_RTO=$(python3 -c "print(f'{$DB_READY_TIME - $INCIDENT_DECLARATION_START:.2f}')")
FULL_RTO=$(python3 -c "print(f'{$FULL_SERVICE_TIME - $INCIDENT_DECLARATION_START:.2f}')")

echo "=== RTO / RPO MEASUREMENTS ==="
echo "Database Restoration & WAL Replay Duration: ${DB_RTO}s"
echo "Full Service Readiness Duration (including smoke check): ${FULL_RTO}s"

# Clean up recovery instance
kill "$RECOVERY_PID" 2>/dev/null || true
wait "$RECOVERY_PID" 2>/dev/null || true
echo "Recovery instance stopped cleanly."

if [ "$CANARY_A_COUNT" -eq 1 ] && [ "$CANARY_B_COUNT" -eq 1 ] && [ "$CANARY_C_COUNT" -eq 0 ]; then
    echo "PITR DRILL STATUS: SUCCESSFUL! Canary A & B restored, Canary C excluded per recovery target."
    exit 0
else
    echo "PITR DRILL STATUS: FAILED! Canary ledger parity violation."
    exit 1
fi
