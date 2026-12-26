#!/usr/bin/env bash
# ==============================================================================
# Lumora Multi-School SaaS — Authenticated Backup Engine (Encrypt-then-MAC)
# Security: AES-256-CBC + HMAC-SHA256 (RFC 7366 / ASVS V6 AEAD Design)
# ==============================================================================
set -euo pipefail

TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
DB_NAME="${DB_NAME:-lumora_staging}"
DB_USER="${DB_USER:-raghavsharma.045}"
BACKUP_ROOT="${BACKUP_ROOT:-/tmp/lumora_backups}"
BACKUP_DIR="${BACKUP_ROOT}/${TIMESTAMP}"
ENCRYPTION_KEY="${BACKUP_ENCRYPTION_KEY:-LumoraEnterpriseBackupKey2026_SecureProductionDR}"
HMAC_KEY="${BACKUP_HMAC_KEY:-LumoraEnterpriseHMACAuthKey2026_IntegrityVerification}"

mkdir -p "${BACKUP_DIR}"

START_MS=$(python3 -c 'import time; print(int(time.time() * 1000))')

# 1. PostgreSQL Custom Format Dump with pg_dump (-Fc)
DUMP_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.dump"
pg_dump -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -Fc "${DB_NAME}" > "${DUMP_FILE}"

DUMP_SIZE=$(stat -f%z "${DUMP_FILE}" 2>/dev/null || stat -c%s "${DUMP_FILE}")
RAW_SHA256=$(shasum -a 256 "${DUMP_FILE}" | awk '{print $1}')

# 2. Encrypt Dump with OpenSSL AES-256-CBC (PBKDF2 100,000 Iterations)
CIPHERTEXT_FILE="${DUMP_FILE}.enc"
openssl enc -aes-256-cbc -salt -pbkdf2 -iter 100000 -in "${DUMP_FILE}" -out "${CIPHERTEXT_FILE}" -pass pass:"${ENCRYPTION_KEY}"

# 3. Compute Cryptographic HMAC-SHA256 Authentication Tag over Ciphertext (Encrypt-then-MAC)
HMAC_TAG=$(openssl dgst -sha256 -hmac "${HMAC_KEY}" "${CIPHERTEXT_FILE}" | awk '{print $2}')
echo "${HMAC_TAG}" > "${CIPHERTEXT_FILE}.hmac"

# 4. Archive Application Storage
STORAGE_SRC="${STORAGE_SRC:-storage/app/public}"
STORAGE_ARCHIVE="${BACKUP_DIR}/storage_public_${TIMESTAMP}.tar.gz"
if [ -d "${STORAGE_SRC}" ]; then
    tar -czf "${STORAGE_ARCHIVE}" -C "${STORAGE_SRC}" .
    STORAGE_SHA=$(shasum -a 256 "${STORAGE_ARCHIVE}" | awk '{print $1}')
else
    touch "${STORAGE_ARCHIVE}"
    STORAGE_SHA="none"
fi

END_MS=$(python3 -c 'import time; print(int(time.time() * 1000))')
DURATION_MS=$((END_MS - START_MS))

cat <<EOF > "${BACKUP_DIR}/manifest.json"
{
  "timestamp": "${TIMESTAMP}",
  "database": "${DB_NAME}",
  "host": "${DB_HOST}",
  "port": ${DB_PORT},
  "raw_dump_file": "$(basename "${DUMP_FILE}")",
  "raw_dump_size_bytes": ${DUMP_SIZE},
  "raw_dump_sha256": "${RAW_SHA256}",
  "encrypted_file": "$(basename "${CIPHERTEXT_FILE}")",
  "hmac_sha256_tag": "${HMAC_TAG}",
  "encryption_mode": "AES-256-CBC-HMAC-SHA256-EtM",
  "storage_archive": "$(basename "${STORAGE_ARCHIVE}")",
  "storage_sha256": "${STORAGE_SHA}",
  "duration_ms": ${DURATION_MS},
  "status": "SUCCESS"
}
EOF

echo "BACKUP_DIR=${BACKUP_DIR}"
echo "HMAC_TAG=${HMAC_TAG}"
echo "DURATION_MS=${DURATION_MS}"
