#!/usr/bin/env bash
set -e

cd /var/www/html

# Bind Apache to Render's dynamic $PORT (defaults to 80 locally)
PORT_TO_USE="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT_TO_USE}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT_TO_USE}>/" /etc/apache2/sites-available/000-default.conf

# Ensure runtime directories remain writable
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Prepare Laravel storage link, caches, and database migrations
php artisan storage:link || true
php artisan config:cache
php artisan migrate --force
php artisan route:cache
php artisan view:cache

exec apache2-foreground
