#!/usr/bin/env bash
set -euo pipefail

echo "==> Pulling latest changes from main..."
git pull origin main

echo "==> Installing Composer dependencies (production)..."
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Running database migrations..."
php artisan migrate --force

echo "==> Clearing and rebuilding Laravel caches..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Deployment completed successfully."
