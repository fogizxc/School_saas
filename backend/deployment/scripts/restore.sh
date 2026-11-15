#!/usr/bin/env bash
# ==============================================================================
# Inspired Academy (Lumora Multi-School SaaS) — Automated Disaster Recovery Restore Drill
# Section 10.4 & 10.5 — Decrypt, Verify SHA-256 Checksum, Restore into Target DB
# ==============================================================================

set -euo pipefail

ENCRYPTED_BACKUP="${1:-}"
TARGET_DB="${TARGET_DB:-lumora_dr_recovery_test}"
DB_USER="${DB_USER:-$(whoami)}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
ENCRYPTION_KEY="${BACKUP_ENCRYPTION_KEY:-LumoraSecretBackupKey2026!Protected}"

if [ -z "$ENCRYPTED_BACKUP" ] || [ ! -f "$ENCRYPTED_BACKUP" ]; then
    echo "ERROR: Encrypted backup file not provided or does not exist."
    echo "Usage: $0 <path_to_encrypted_backup.enc>"
    exit 1
fi

MANIFEST_FILE="${ENCRYPTED_BACKUP%.enc}.manifest.json"
RESTORE_TMP="/tmp/lumora_restore_$(date +%s).sql.gz"

echo "[$(date -u)] INFO: Starting recovery drill into target database: $TARGET_DB..."

# 1. Verify Encrypted File SHA-256 Checksum against Manifest
if [ -f "$MANIFEST_FILE" ]; then
    EXPECTED_ENC_SHA=$(grep '"encrypted_sha256"' "$MANIFEST_FILE" | awk -F'"' '{print $4}')
    ACTUAL_ENC_SHA=$(shasum -a 256 "$ENCRYPTED_BACKUP" | awk '{print $1}')
    if [ "$EXPECTED_ENC_SHA" != "$ACTUAL_ENC_SHA" ]; then
        echo "CRITICAL ERROR: Encrypted file checksum mismatch! Tampering detected."
        exit 2
    fi
    echo "[$(date -u)] INFO: Encrypted backup SHA-256 checksum verified."
fi

# 2. Decrypt Backup using AES-256-CBC
echo "[$(date -u)] INFO: Decrypting backup payload..."
openssl enc -d -aes-256-cbc -pbkdf2 -iter 100000 \
    -in "$ENCRYPTED_BACKUP" \
    -out "$RESTORE_TMP" \
    -pass pass:"$ENCRYPTION_KEY"

# 3. Verify Decrypted Payload SHA-256 Checksum
if [ -f "$MANIFEST_FILE" ]; then
    EXPECTED_RAW_SHA=$(grep '"raw_sha256"' "$MANIFEST_FILE" | awk -F'"' '{print $4}')
    ACTUAL_RAW_SHA=$(shasum -a 256 "$RESTORE_TMP" | awk '{print $1}')
    if [ "$EXPECTED_RAW_SHA" != "$ACTUAL_RAW_SHA" ]; then
        echo "CRITICAL ERROR: Decrypted raw checksum mismatch! Data corrupt."
        rm -f "$RESTORE_TMP"
        exit 3
    fi
    echo "[$(date -u)] INFO: Decrypted payload SHA-256 verified."
fi

# 4. Prepare Target Recovery Database (Disposable / Test Isolation)
echo "[$(date -u)] INFO: Resetting schema on target recovery database: $TARGET_DB..."
psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$TARGET_DB" \
    -c "DROP SCHEMA public CASCADE; CREATE SCHEMA public;" > /dev/null

# 5. Restore Payload into Target Database
echo "[$(date -u)] INFO: Replaying database dump..."
gunzip -c "$RESTORE_TMP" | psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$TARGET_DB" --quiet

# 6. Cleanup Temporary Decrypted File
rm -f "$RESTORE_TMP"

# 7. Post-Restore Verification Checks
TABLE_COUNT=$(psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$TARGET_DB" -t -A -c \
    "SELECT count(*) FROM information_schema.tables WHERE table_schema='public';")

echo "[$(date -u)] SUCCESS: Database restored successfully into $TARGET_DB!"
echo "[$(date -u)] AUDIT: Restored public table count: $TABLE_COUNT tables."
