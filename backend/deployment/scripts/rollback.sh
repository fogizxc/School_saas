#!/usr/bin/env bash
# ==============================================================================
# Inspired Academy (Lumora Multi-School SaaS) — Instant Symlink Rollback Script
# Section 13.4 — Instant Deployment Rollback
# ==============================================================================

set -euo pipefail

DEPLOY_PATH="${DEPLOY_PATH:-/var/www/lumora}"
RELEASES_DIR="$DEPLOY_PATH/releases"
CURRENT_SYMLINK="$DEPLOY_PATH/current"

echo "[$(date -u)] INFO: Checking available releases for rollback..."

cd "$RELEASES_DIR"
CURRENT_TARGET=$(readlink -f "$CURRENT_SYMLINK" || true)
PREVIOUS_RELEASE=$(ls -1dt 20* | grep -v "$(basename "$CURRENT_TARGET")" | head -n 1 || true)

if [ -z "$PREVIOUS_RELEASE" ]; then
    echo "ERROR: No previous release found in $RELEASES_DIR to roll back to!"
    exit 1
fi

echo "[$(date -u)] INFO: Rolling back to previous release: $PREVIOUS_RELEASE..."

# Atomic switch to previous release
ln -nfs "$RELEASES_DIR/$PREVIOUS_RELEASE" "$DEPLOY_PATH/current_rollback"
mv -Tf "$DEPLOY_PATH/current_rollback" "$CURRENT_SYMLINK"

# Restart Queue Workers
cd "$CURRENT_SYMLINK"
php artisan queue:restart || true

echo "[$(date -u)] SUCCESS: Rollback completed in < 1 second. Active release is now: $PREVIOUS_RELEASE"
