#!/usr/bin/env bash
#
# Manual deployment script for a Sodai server.
#
# Run it on the server as the user that owns the application files:
#   ./deploy.sh
#
# The script pulls the latest `main` from origin, installs the locked PHP and
# Node dependencies, builds the front-end assets, runs migrations and refreshes
# the Laravel caches. It does not touch `.env`, the database or `storage/`.
set -euo pipefail

BRANCH="${DEPLOY_BRANCH:-main}"
REMOTE="${DEPLOY_REMOTE:-origin}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

log() {
    printf '\n==> %s\n' "$1"
}

if [ ! -f artisan ]; then
    echo "deploy.sh: run this script from the Sodai project root." >&2
    exit 1
fi

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    echo "deploy.sh: tracked files have local changes. Commit or discard them first." >&2
    git status --short --untracked-files=no >&2
    exit 1
fi

log "Fetching ${REMOTE}/${BRANCH}"
git fetch "$REMOTE" "$BRANCH"
git checkout "$BRANCH"
# --ff-only refuses to rewrite history or create a merge commit on the server.
git merge --ff-only "${REMOTE}/${BRANCH}"

log "Installing PHP dependencies"
"$COMPOSER_BIN" install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress

log "Installing Node dependencies and building assets"
if [ "${SKIP_ASSETS:-0}" != "1" ]; then
    "$NPM_BIN" ci --no-audit --no-fund
    "$NPM_BIN" run build
fi

log "Putting the application in maintenance mode"
"$PHP_BIN" artisan down --retry=60 --no-interaction || true

# Always bring the site back up, even when a step below fails.
cleanup() {
    status=$?
    if [ "$status" -ne 0 ]; then
        printf '\ndeploy.sh: deployment failed (exit %s). The site stays down until the problem is fixed.\n' "$status" >&2
    fi
    "$PHP_BIN" artisan up --no-interaction || true
    exit "$status"
}
trap cleanup EXIT

log "Refreshing application caches"
"$PHP_BIN" artisan optimize:clear --no-interaction

log "Linking public storage"
rm -rf public/storage
"$PHP_BIN" artisan storage:link --no-interaction

log "Running database migrations"
"$PHP_BIN" artisan migrate --force --no-interaction

log "Caching configuration and views"
"$PHP_BIN" artisan config:cache --no-interaction
"$PHP_BIN" artisan view:cache --no-interaction

log "Restarting queue workers"
"$PHP_BIN" artisan queue:restart --no-interaction

log "Done: ${BRANCH} is at $(git rev-parse --short HEAD)"
