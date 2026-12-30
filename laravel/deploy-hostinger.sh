#!/usr/bin/env bash
# Safe Hostinger redeploy script for Academics Laravel ERP.
# Run from the server inside ~/academics_release_20261220/laravel after taking a DB backup.
# Usage: bash deploy-hostinger.sh --backup-done

set -euo pipefail

if [[ "${1:-}" != "--backup-done" ]]; then
  echo "ERROR: Take a database backup first (e.g. mysqldump), then re-run with:"
  echo "  bash deploy-hostinger.sh --backup-done"
  exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

if [[ ! -f "artisan" ]]; then
  echo "ERROR: artisan not found in $SCRIPT_DIR. Run inside the laravel/ directory."
  exit 1
fi

echo "==> 1/7 Pulling latest code from origin/main..."
git pull --ff-only origin main

echo "==> 2/7 Installing production PHP dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction --no-progress

echo "==> 3/7 Building frontend Vite assets..."
if command -v npm >/dev/null 2>&1; then
  npm ci --no-audit --no-fund
  npm run build
else
  echo "WARN: npm not available on this host. Ensure laravel/public/build/ is uploaded from a local 'npm run build'."
fi

if [[ ! -f "public/build/manifest.json" ]]; then
  echo "ERROR: public/build/manifest.json missing. Upload or build Vite assets before finishing."
  exit 1
fi

echo "==> 4/7 Running additive database migrations..."
php artisan migrate --force

echo "==> 5/7 Rebuilding Laravel production caches..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> 6/7 Running read-only deployment preflight check..."
if ! php artisan academics:preflight; then
  echo "WARN: academics:preflight reported issue(s). Review output above before announcing live readiness."
  echo "      (For the approved temporary demo host only, run: php artisan academics:demo-preflight)"
fi

echo "==> 7/7 Ensuring application is live..."
php artisan up || true

echo "DONE: Deploy sequence finished. Verify /up, /login, and /verify-certificate in a browser."
