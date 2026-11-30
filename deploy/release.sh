#!/usr/bin/env bash
# Runs on the Hostinger server after GitHub Actions has uploaded the code
# (.github/workflows/deploy.yml). Shared hosting: PHP's proc_open/exec are disabled,
# so every step is a plain artisan or composer call, and links are made with ln.
set -euo pipefail
cd "$(dirname "$0")/.."

php artisan down --retry=15 --refresh=15 || true
# Whatever happens below, the site comes back up.
trap 'php artisan up || true' EXIT

composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts
php artisan package:discover --ansi
php artisan filament:assets

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public
[ -e public/storage ] || ln -s ../storage/app/public public/storage

php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize
# Workers started by the cron job pick up the new code.
php artisan queue:restart

echo "Release finished: $(date -u '+%Y-%m-%d %H:%M UTC')"
