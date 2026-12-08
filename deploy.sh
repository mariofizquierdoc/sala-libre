#!/usr/bin/env bash
#
# Deploy the latest `main` on the production server (see the Lightsail deployment guide).
# Run as the `ubuntu` user:  cd /var/www/sala-libre && ./deploy.sh
#
set -euo pipefail
cd "$(dirname "$0")"

on_error() {
    echo
    echo "Deploy FAILED. The site is in maintenance mode."
    echo "Fix the problem and run ./deploy.sh again, or bring the old version back up with:"
    echo "  sudo -u www-data php artisan up"
}
trap on_error ERR

sudo -u www-data php artisan down --retry=15

git fetch origin main
git reset --hard origin/main

# Drop cached config/routes from the previous release: the frontend build generates its
# route helpers from the app's routes, and a stale route cache would hide new ones.
sudo -u www-data php artisan optimize:clear

composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize
sudo systemctl reload php8.5-fpm

sudo -u www-data php artisan up
trap - ERR

echo
echo "Deployed: $(git log --oneline -1)"
