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

# Only caches that are safe for this codebase:
# - config:cache, route:cache and filament:optimize (also run by `artisan optimize`)
#   fail or cause HTTP 500s: several Filament classes live in folders that don't
#   match their namespace.
# - view:cache fails on resources/views/filament/components/layouts/app.blade.php,
#   an unused view that uses a Filament v2 component. Views compile on first use.
if [ "$(env_value APP_ENV)" = "production" ]; then
    php artisan event:cache || echo "WARNING: event:cache failed"
    php artisan icons:cache || echo "WARNING: icons:cache failed"
fi

# Commands above ran as root: give storage back to the PHP user
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
