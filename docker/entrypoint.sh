#!/bin/sh
set -e

cd /var/www/html

# The storage volume may be empty or come from an older image: recreate its layout
mkdir -p storage/app/public \
         storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache

# Read a value from .env (tolerates quotes and Windows line endings)
env_value() {
    [ -f .env ] || return 0
    grep -E "^$1=" .env | tail -n 1 | cut -d= -f2- | tr -d '\r"'"'"
}

# Generate APP_KEY on first start. Keep it afterwards: user names are encrypted with it.
if [ -f .env ] && [ -z "$(env_value APP_KEY)" ]; then
    echo "APP_KEY is empty, generating one in .env"
    echo "WARNING: user names imported from a dump will NOT decrypt with a new key."
    echo "         Set APP_KEY to the production key to read them (see README)."
    php artisan key:generate --force
fi

# Clear caches left from a previous image (compiled views, config, routes)
php artisan optimize:clear || echo "WARNING: optimize:clear failed"

if [ "$(env_value APP_ENV)" = "production" ]; then
    php artisan optimize || echo "WARNING: optimize failed"
    php artisan filament:optimize || echo "WARNING: filament:optimize failed"
fi

# Commands above ran as root: give storage back to the PHP user
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
