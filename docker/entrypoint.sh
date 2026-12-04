#!/usr/bin/env bash
set -e

# Configure Apache to listen on Render's dynamic $PORT (defaults to 8080)
PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80:/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Ensure storage directories and public symlink exits
mkdir -p storage/framework/{sessions,views,cache} storage/logs storage/app/public/kyc-documents storage/app/public/book-covers
chown -R www-data:www-data storage bootstrap/cache
php artisan storage:link --force || true

# Run database migrations and optimize caches
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground