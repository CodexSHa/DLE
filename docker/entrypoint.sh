#!/usr/bin/env bash
set -e

# Bind Apache to Render's dynamic $PORT (defaults to 8080 locally)
PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Link public storage and discover packages using live Render env vars
php artisan storage:link --force
php artisan package:discover --ansi

# Run database migrations against AWS RDS PostgreSQL and cache configs
php artisan migrate --force
php artisan tinker --execute="App\Models\User::where('email', 'admin@dle.test')->update(['role' => 'admin', 'verification_status' => 'verified', 'kyc_status' => 'completed']);"
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground