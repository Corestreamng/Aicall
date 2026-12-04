#!/bin/sh
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
  echo "ERROR: APP_KEY is not set. Generate one with: php -r \"echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;\"" >&2
  exit 1
fi

# Persistent storage volume may start empty
mkdir -p storage/app/public/tts storage/app/consent \
         storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link --force >/dev/null 2>&1 || true

echo "Running database migrations..."
php artisan migrate --force

echo "Seeding roles, organisation, administrator and default settings..."
php artisan db:seed --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec /usr/bin/supervisord -c /etc/supervisord.conf
