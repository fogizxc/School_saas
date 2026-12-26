#!/usr/bin/env bash
# ==============================================================================
# Inspired Academy (Lumora Multi-School SaaS) — Automated Encrypted Backup
# Section 4 (Phase 19.1) — Authenticated Backup (AES-256-GCM + 128-bit AEAD Tag)
# ==============================================================================

set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/tmp/lumora_backups}"
DB_NAME="${DB_NAME:-lumora_staging}"
DB_USER="${DB_USER:-$(whoami)}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
ENCRYPTION_KEY="${BACKUP_ENCRYPTION_KEY:?BACKUP_ENCRYPTION_KEY must be set before running encrypted backups}"
PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
if [ -z "$PHP_BIN" ]; then
    echo "ERROR: PHP CLI binary not found in PATH. Set PHP_BIN explicitly." >&2
    exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CRYPTO_HELPER="$SCRIPT_DIR/lumora_backup_crypto.php"

TIMESTAMP=$(date -u +"%Y%m%d_%H%M%SZ")
mkdir -p "$BACKUP_DIR"

RAW_BACKUP="$BACKUP_DIR/${DB_NAME}_${TIMESTAMP}.sql.gz"
ENCRYPTED_BACKUP="$BACKUP_DIR/${DB_NAME}_${TIMESTAMP}.enc"

# Secure trap to guarantee plaintext cleanup even on abort
trap 'rm -f "$RAW_BACKUP"' EXIT INT TERM

echo "[$(date -u)] INFO: Initiating PostgreSQL backup for database: $DB_NAME on $DB_HOST:$DB_PORT..."

# 1. Execute compressed PostgreSQL dump
pg_dump -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" \
    --format=plain --no-owner --no-privileges | gzip -9 > "$RAW_BACKUP"

RAW_SIZE=$(wc -c < "$RAW_BACKUP" | tr -d ' ')
RAW_SHA256=$(shasum -a 256 "$RAW_BACKUP" | awk '{print $1}')

echo "[$(date -u)] INFO: Dump completed. Plaintext Size: ${RAW_SIZE} bytes. SHA256: ${RAW_SHA256}"

# 2. Encrypt dump using AES-256-GCM with PBKDF2-SHA256 key derivation & 128-bit AEAD tag
echo "[$(date -u)] INFO: Performing V2 Authenticated Encryption (AES-256-GCM)..."
"$PHP_BIN" "$CRYPTO_HELPER" encrypt "$RAW_BACKUP" "$ENCRYPTED_BACKUP" "$ENCRYPTION_KEY" "$DB_NAME"

# 3. Securely remove raw unencrypted dump
rm -f "$RAW_BACKUP"

ENCRYPTED_SIZE=$(wc -c < "$ENCRYPTED_BACKUP" | tr -d ' ')
ENCRYPTED_SHA256=$(shasum -a 256 "$ENCRYPTED_BACKUP" | awk '{print $1}')

echo "[$(date -u)] SUCCESS: V2 Authenticated backup created at: $ENCRYPTED_BACKUP (${ENCRYPTED_SIZE} bytes)"
echo "[$(date -u)] SUCCESS: Encrypted bundle SHA-256: $ENCRYPTED_SHA256"
