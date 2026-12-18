#!/usr/bin/env bash
# Runs on the Hostinger server after GitHub Actions has uploaded the code
# (.github/workflows/deploy.yml). Shared hosting: PHP's proc_open/exec are disabled,
# so every step is a plain artisan or composer call, and links are made with ln.
set -euo pipefail
cd "$(dirname "$0")/.."

# The site stays up: students answering MCQs during a deploy got 503 pages when the whole
# release ran in maintenance mode. It goes down only while database migrations run, and
# only when there are any (a few seconds).
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts
php artisan package:discover --ansi
php artisan filament:assets

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public
[ -e public/storage ] || ln -s ../storage/app/public public/storage

if php artisan migrate:status --pending --no-ansi 2>/dev/null | grep -q 'Pending'; then
    php artisan down --retry=10 --refresh=10 || true
    # Whatever happens below, the site comes back up.
    trap 'php artisan up || true' EXIT
    php artisan migrate --force
    php artisan up || true
fi
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize
# Workers started by the cron job pick up the new code.
php artisan queue:restart

echo "Release finished: $(date -u '+%Y-%m-%d %H:%M UTC')"
