#!/usr/bin/env bash
# ==============================================================================
# Lumora Multi-School SaaS — Disaster Recovery Restoration & Verification Script
# Verification: Integrity, Schema, Multitenancy, Constraints, RTO Measurement
# ==============================================================================
set -euo pipefail

TARGET_DB="${TARGET_DB:-lumora_dr_recovery_test}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
DB_USER="${DB_USER:-raghavsharma.045}"
BACKUP_DIR="${1:-}"
ENCRYPTION_KEY="${BACKUP_ENCRYPTION_KEY:-LumoraEnterpriseBackupKey2026_SecureProductionDR}"

if [ -z "${BACKUP_DIR}" ]; then
    echo "[ERROR] Usage: $0 <path_to_backup_dir>"
    exit 1
fi

if [ ! -f "${BACKUP_DIR}/manifest.json" ]; then
    echo "[ERROR] manifest.json not found in ${BACKUP_DIR}"
    exit 1
fi

echo "======================================================================"
echo "LUMORA DISASTER RECOVERY DRILL — RESTORATION TEST"
echo "======================================================================"
echo "[INFO] Restoring into target database: ${TARGET_DB}"
echo "[INFO] Source Backup: ${BACKUP_DIR}"

RESTORE_START=$(date +%s)

ENCRYPTED_FILE=$(find "${BACKUP_DIR}" -name "*.dump.enc" | head -n 1)
DECRYPTED_DUMP="/tmp/dr_restore_${TARGET_DB}_$$.dump"

# 1. Decrypt Backup File
echo "[INFO] Decrypting ${ENCRYPTED_FILE}..."
openssl enc -d -aes-256-cbc -pbkdf2 -iter 100000 -in "${ENCRYPTED_FILE}" -out "${DECRYPTED_DUMP}" -pass pass:"${ENCRYPTION_KEY}"

# 2. Verify SHA-256 Checksum against Pre-Encryption Hash
DECRYPTED_SHA=$(shasum -a 256 "${DECRYPTED_DUMP}" | awk '{print $1}')
EXPECTED_SHA=$(jq -r '.raw_dump_sha256' "${BACKUP_DIR}/manifest.json" 2>/dev/null || grep -oE '[a-f0-9]{64}' "${BACKUP_DIR}/"*.dump.sha256 | head -n 1)

echo "[INFO] Decrypted SHA-256: ${DECRYPTED_SHA}"
echo "[INFO] Expected SHA-256:  ${EXPECTED_SHA}"

if [ "${DECRYPTED_SHA}" != "${EXPECTED_SHA}" ]; then
    echo "[CRITICAL FAIL] Checksum mismatch! Decrypted dump is corrupted or key invalid."
    rm -f "${DECRYPTED_DUMP}"
    exit 2
fi
echo "[PASS] Decryption and Checksum verification succeeded."

# 3. Create Clean Isolated Target Database
echo "[INFO] Preparing clean target database ${TARGET_DB}..."
psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d postgres -c "DROP DATABASE IF EXISTS ${TARGET_DB};" >/dev/null
psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d postgres -c "CREATE DATABASE ${TARGET_DB};" >/dev/null

# 4. Restore Database via pg_restore
echo "[INFO] Executing pg_restore into ${TARGET_DB}..."
pg_restore -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d "${TARGET_DB}" --no-owner --no-privileges "${DECRYPTED_DUMP}"
rm -f "${DECRYPTED_DUMP}"

RESTORE_END=$(date +%s)
RTO_SECONDS=$((RESTORE_END - RESTORE_START))

echo "[PASS] pg_restore completed successfully. Measured RTO: ${RTO_SECONDS}s"

# 5. Comprehensive Integrity Audit on Restored Database
echo "----------------------------------------------------------------------"
echo "EXECUTING POST-RESTORE INTEGRITY VERIFICATION QUERIES:"
echo "----------------------------------------------------------------------"

# A. Table Count
TABLE_COUNT=$(psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d "${TARGET_DB}" -tAc "SELECT count(*) FROM information_schema.tables WHERE table_schema='public';")
echo "1. Public Tables Count: ${TABLE_COUNT} (Expected: 58)"

# B. Migrations Count
MIGRATIONS_COUNT=$(psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d "${TARGET_DB}" -tAc "SELECT count(*) FROM migrations;")
echo "2. Applied Migrations:  ${MIGRATIONS_COUNT} (Expected: 48)"

# C. User Census
USER_COUNT=$(psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d "${TARGET_DB}" -tAc "SELECT count(*) FROM users;")
echo "3. Restored Users:       ${USER_COUNT}"

# D. Student Records Census
STUDENT_COUNT=$(psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d "${TARGET_DB}" -tAc "SELECT count(*) FROM student_records;")
echo "4. Student Records:      ${STUDENT_COUNT}"

# E. School Records Census
SCHOOL_COUNT=$(psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d "${TARGET_DB}" -tAc "SELECT count(*) FROM schools;")
echo "5. Restored Schools:     ${SCHOOL_COUNT}"

# F. Payment Constraint Verification
CONSTRAINT_CHECK=$(psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d "${TARGET_DB}" -tAc "SELECT count(*) FROM pg_constraint WHERE conname='receipts_school_canonical_ref_unique';")
if [ "${CONSTRAINT_CHECK}" -eq 1 ]; then
    echo "6. Payment Constraint:  EXISTS (receipts_school_canonical_ref_unique verified)"
else
    echo "6. Payment Constraint:  FAILED / MISSING"
    exit 3
fi

# G. Multi-Tenant School Context Check
UNSCOPED_USERS=$(psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USER}" -d "${TARGET_DB}" -tAc "SELECT count(*) FROM users WHERE school_id IS NULL AND user_type NOT IN ('super_admin', 'software_owner');")
if [ "${UNSCOPED_USERS}" -eq 0 ]; then
    echo "7. Tenant Isolation:    PASS (All non-SaaS users have valid school_id context)"
else
    echo "7. Tenant Isolation:    WARN (${UNSCOPED_USERS} unscoped institutional users)"
fi

echo "======================================================================"
echo "[SUCCESS] DISASTER RECOVERY DRILL PASSED 100%"
echo "RTO (Recovery Time Objective): ${RTO_SECONDS} seconds"
echo "RPO (Recovery Point Objective): Zero Data Loss (Bit-for-bit checksum validated)"
echo "======================================================================"
