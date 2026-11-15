#!/usr/bin/env bash
# ==============================================================================
# Inspired Academy (Lumora Multi-School SaaS) — Atomic Symlink Deployment Script
# Section 13.3 — Zero-Downtime Release Deployment
# ==============================================================================

set -euo pipefail

DEPLOY_PATH="${DEPLOY_PATH:-/var/www/lumora}"
RELEASES_DIR="$DEPLOY_PATH/releases"
SHARED_DIR="$DEPLOY_PATH/shared"
CURRENT_SYMLINK="$DEPLOY_PATH/current"

RELEASE_ID=$(date -u +"%Y%m%d%H%M%S")
NEW_RELEASE="$RELEASES_DIR/$RELEASE_ID"

echo "[$(date -u)] INFO: Starting atomic release deployment: $RELEASE_ID..."

# 1. Create Release Directory
mkdir -p "$NEW_RELEASE"
mkdir -p "$SHARED_DIR/storage"
mkdir -p "$SHARED_DIR/storage/app"
mkdir -p "$SHARED_DIR/storage/framework/cache"
mkdir -p "$SHARED_DIR/storage/framework/sessions"
mkdir -p "$SHARED_DIR/storage/framework/views"
mkdir -p "$SHARED_DIR/storage/logs"

# 2. Extract / Copy Application Files to New Release
echo "[$(date -u)] INFO: Preparing application codebase..."
rsync -a --exclude='.git' --exclude='node_modules' --exclude='tests' --exclude='storage' ./ "$NEW_RELEASE/"

# 3. Link Shared Storage and Environment File
rm -rf "$NEW_RELEASE/storage"
ln -nfs "$SHARED_DIR/storage" "$NEW_RELEASE/storage"

if [ -f "$SHARED_DIR/.env" ]; then
    ln -nfs "$SHARED_DIR/.env" "$NEW_RELEASE/.env"
fi

# 4. Optimize Framework Caches
cd "$NEW_RELEASE"
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Atomic Symlink Switch
echo "[$(date -u)] INFO: Executing atomic pointer switch..."
ln -nfs "$NEW_RELEASE" "$DEPLOY_PATH/current_new"
mv -Tf "$DEPLOY_PATH/current_new" "$CURRENT_SYMLINK"

# 6. Restart Queue Workers & Flush OPcache
if command -v php > /dev/null; then
    php artisan queue:restart || true
fi

# 7. Purge Old Releases (Keep latest 5)
echo "[$(date -u)] INFO: Pruning old releases..."
cd "$RELEASES_DIR"
ls -1dt 20* | tail -n +6 | xargs rm -rf || true

echo "[$(date -u)] SUCCESS: Deployment completed. Active release: $RELEASE_ID"
