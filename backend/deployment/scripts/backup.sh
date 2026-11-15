#!/usr/bin/env bash
# ==============================================================================
# Inspired Academy (Lumora Multi-School SaaS) — Automated Encrypted Backup
# Section 10 — PostgreSQL Backup with AES-256 Encryption & SHA-256 Checksum
# ==============================================================================

set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/tmp/lumora_backups}"
DB_NAME="${DB_NAME:-lumora_staging}"
DB_USER="${DB_USER:-$(whoami)}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
ENCRYPTION_KEY="${BACKUP_ENCRYPTION_KEY:-LumoraSecretBackupKey2026!Protected}"

TIMESTAMP=$(date -u +"%Y%m%d_%H%M%SZ")
mkdir -p "$BACKUP_DIR"

RAW_BACKUP="$BACKUP_DIR/${DB_NAME}_${TIMESTAMP}.sql.gz"
ENCRYPTED_BACKUP="$BACKUP_DIR/${DB_NAME}_${TIMESTAMP}.enc"
MANIFEST_FILE="$BACKUP_DIR/${DB_NAME}_${TIMESTAMP}.manifest.json"

echo "[$(date -u)] INFO: Initiating PostgreSQL backup for database: $DB_NAME on $DB_HOST:$DB_PORT..."

# 1. Execute compressed PostgreSQL dump
pg_dump -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" \
    --format=plain --no-owner --no-privileges | gzip -9 > "$RAW_BACKUP"

RAW_SIZE=$(wc -c < "$RAW_BACKUP" | tr -d ' ')
RAW_SHA256=$(shasum -a 256 "$RAW_BACKUP" | awk '{print $1}')

echo "[$(date -u)] INFO: Dump completed. Size: ${RAW_SIZE} bytes. SHA256: ${RAW_SHA256}"

# 2. Encrypt dump using AES-256-CBC with PBKDF2 key derivation
openssl enc -aes-256-cbc -salt -pbkdf2 -iter 100000 \
    -in "$RAW_BACKUP" \
    -out "$ENCRYPTED_BACKUP" \
    -pass pass:"$ENCRYPTION_KEY"

ENCRYPTED_SIZE=$(wc -c < "$ENCRYPTED_BACKUP" | tr -d ' ')
ENCRYPTED_SHA256=$(shasum -a 256 "$ENCRYPTED_BACKUP" | awk '{print $1}')

# 3. Securely remove raw unencrypted dump
rm -f "$RAW_BACKUP"

# 4. Generate metadata manifest
cat <<EOF > "$MANIFEST_FILE"
{
  "database": "$DB_NAME",
  "timestamp": "$TIMESTAMP",
  "raw_sha256": "$RAW_SHA256",
  "raw_size_bytes": $RAW_SIZE,
  "encrypted_file": "$(basename "$ENCRYPTED_BACKUP")",
  "encrypted_sha256": "$ENCRYPTED_SHA256",
  "encrypted_size_bytes": $ENCRYPTED_SIZE,
  "cipher": "aes-256-cbc",
  "kdf": "pbkdf2",
  "iterations": 100000
}
EOF

echo "[$(date -u)] SUCCESS: Encrypted backup created at: $ENCRYPTED_BACKUP"
echo "[$(date -u)] SUCCESS: Manifest written to: $MANIFEST_FILE"
