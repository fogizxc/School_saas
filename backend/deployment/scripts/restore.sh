#!/usr/bin/env bash
# ==============================================================================
# Inspired Academy (Lumora Multi-School SaaS) — Automated Disaster Recovery Restore Drill
# Section 4 (Phase 19.1) — Authenticated Restore (AES-256-GCM Verification & Replay)
# ==============================================================================

set -euo pipefail

ENCRYPTED_BACKUP=""
ALLOW_LEGACY_V1=false
TARGET_DB="${TARGET_DB:-lumora_dr_recovery_test}"
DB_USER="${DB_USER:-$(whoami)}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
ENCRYPTION_KEY="${BACKUP_ENCRYPTION_KEY:?BACKUP_ENCRYPTION_KEY must be set before running restore verification}"
PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
if [ -z "$PHP_BIN" ]; then
    echo "ERROR: PHP CLI binary not found in PATH. Set PHP_BIN explicitly." >&2
    exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CRYPTO_HELPER="$SCRIPT_DIR/lumora_backup_crypto.php"

# Parse arguments
while [[ $# -gt 0 ]]; do
    case "$1" in
        --allow-legacy-v1)
            ALLOW_LEGACY_V1=true
            shift
            ;;
        *)
            if [ -z "$ENCRYPTED_BACKUP" ]; then
                ENCRYPTED_BACKUP="$1"
            fi
            shift
            ;;
    esac
done

if [ -z "$ENCRYPTED_BACKUP" ] || [ ! -f "$ENCRYPTED_BACKUP" ]; then
    echo "ERROR: Encrypted backup file not provided or does not exist."
    echo "Usage: $0 [--allow-legacy-v1] <path_to_encrypted_backup.enc>"
    exit 1
fi

MANIFEST_FILE="${ENCRYPTED_BACKUP%.enc}.manifest.json"
RESTORE_TMP="/tmp/lumora_restore_$(date +%s).sql.gz"
trap 'rm -f "$RESTORE_TMP"' EXIT INT TERM

echo "[$(date -u)] INFO: Inspecting backup format for: $ENCRYPTED_BACKUP..."

# Detect format: check for LUMORA_V2_ENC magic header
MAGIC_HEADER=$(head -c 14 "$ENCRYPTED_BACKUP" 2>/dev/null || true)
IS_V2=false
if [[ "$MAGIC_HEADER" == *"LUMORA_V2_ENC"* ]]; then
    IS_V2=true
fi

if [ "$IS_V2" = true ]; then
    echo "[$(date -u)] INFO: Detected V2 Authenticated Backup format (AES-256-GCM AEAD)."
    echo "[$(date -u)] INFO: Verifying cryptographic authentication tag (128-bit) and AAD metadata..."

    # Perform authenticated decryption (fails immediately if tampered, wrong key, or bad tag)
    # The AAD check verifies target database identity matches backup identity or staging source.
    # We inspect the manifest for the source database name
    SOURCE_DB=$(grep '"database"' "$MANIFEST_FILE" | head -n 1 | awk -F'"' '{print $4}')
    if [ -z "$SOURCE_DB" ]; then
        SOURCE_DB="lumora_staging"
    fi

    if ! "$PHP_BIN" "$CRYPTO_HELPER" decrypt "$ENCRYPTED_BACKUP" "$RESTORE_TMP" "$ENCRYPTION_KEY" "$SOURCE_DB"; then
        echo "CRITICAL SECURITY ERROR: Backup integrity authentication failed! Tampered backup or wrong key."
        exit 4
    fi

    echo "[$(date -u)] SUCCESS: Cryptographic authentication tag and payload integrity verified!"
else
    echo "[$(date -u)] WARNING: Legacy V1 format detected (AES-256-CBC)."
    if [ "$ALLOW_LEGACY_V1" != true ]; then
        echo "CRITICAL SECURITY ERROR: Legacy V1 backups are NOT CRYPTOGRAPHICALLY AUTHENTICATED."
        echo "Refusing to restore unauthenticated legacy backup without explicit --allow-legacy-v1 flag."
        exit 10
    fi

    echo "[$(date -u)] NOTICE: Legacy restore authorized with --allow-legacy-v1 flag."
    RAW_SHA=""
    if [ -f "$MANIFEST_FILE" ]; then
        RAW_SHA=$(grep '"raw_sha256"' "$MANIFEST_FILE" | awk -F'"' '{print $4}')
    fi

    "$PHP_BIN" "$CRYPTO_HELPER" decrypt-v1 "$ENCRYPTED_BACKUP" "$RESTORE_TMP" "$ENCRYPTION_KEY" "$RAW_SHA"
fi

# Prepare Target Recovery Database
echo "[$(date -u)] INFO: Preparing target recovery database: $TARGET_DB..."
psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$TARGET_DB" \
    -c "DROP SCHEMA public CASCADE; CREATE SCHEMA public;" > /dev/null

# Replay Database Dump
echo "[$(date -u)] INFO: Replaying verified database dump into $TARGET_DB..."
gunzip -c "$RESTORE_TMP" | psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$TARGET_DB" --quiet

# Post-Restore Verification
TABLE_COUNT=$(psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$TARGET_DB" -t -A -c \
    "SELECT count(*) FROM information_schema.tables WHERE table_schema='public';")

echo "[$(date -u)] SUCCESS: Database restored successfully into $TARGET_DB!"
echo "[$(date -u)] AUDIT: Restored public table count: $TABLE_COUNT tables."
