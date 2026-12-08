#!/usr/bin/env bash
# Zero-surprise deploy for an existing installation.
# Run on the server from the project root:   bash deploy/deploy.sh
# First install: follow DEPLOYMENT.md (this script assumes .env, APP_KEY and the database exist).
set -euo pipefail

cd "$(dirname "$0")/.."

PHP=${PHP:-php}
BRANCH=${BRANCH:-main}

echo "==> Maintenance mode"
$PHP artisan down --retry=15 --refresh=15 || true
trap '$PHP artisan up' EXIT   # always come back up, even if a step fails

echo "==> Pull $BRANCH"
git fetch --prune origin
git reset --hard "origin/$BRANCH"

echo "==> PHP dependencies"
composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader

echo "==> Front-end build"
if command -v npm >/dev/null 2>&1; then
  npm ci --no-audit --no-fund
  npm run build
else
  echo "   npm not found: upload public/build from your machine (npm run build)"
fi

echo "==> Database"
$PHP artisan migrate --force

echo "==> Storage link"
$PHP artisan storage:link 2>/dev/null || true

echo "==> Caches"
$PHP artisan optimize:clear
$PHP artisan optimize          # config, routes, views, events
$PHP artisan filament:optimize # components + icons
$PHP artisan queue:restart || true

echo "==> Done"
