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

# Ensure APP_KEY is a valid 32-byte Laravel cipher key (handles Render generateValue: true)
export APP_KEY="$(php -r '
  $k = getenv("APP_KEY") ?: "";
  if (str_starts_with($k, "base64:") && strlen(base64_decode(substr($k, 7), true) ?: "") === 32) {
    echo $k;
  } elseif (strlen($k) === 32) {
    echo $k;
  } elseif ($k !== "") {
    echo "base64:" . base64_encode(hash("sha256", $k, true));
  } else {
    echo "base64:" . base64_encode(random_bytes(32));
  }
')"

# Prepare Laravel storage link (if missing), caches, and database migrations
[ -L /var/www/html/public/storage ] || php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan migrate --force

exec apache2-foreground
