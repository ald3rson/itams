# syntax=docker/dockerfile:1
#
# ITAMS application image: nginx + PHP-FPM (+ queue worker & scheduler)
# in a single container, managed by supervisord.

############################################
# Base: PHP 8.3 FPM + nginx + supervisor
############################################
FROM php:8.3-fpm-alpine AS base

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# imagick: simple-qrcode needs it for PNG QR codes (only "suggested" by composer)
RUN apk add --no-cache nginx supervisor \
    && install-php-extensions pdo_mysql gd intl zip bcmath exif opcache pcntl imagick \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /var/www/html
ENV COMPOSER_ALLOW_SUPERUSER=1

############################################
# App: composer dependencies + source code
############################################
FROM base AS app

# Install dependencies first so this layer is cached between code changes.
# The cache mount keeps downloads out of the image and reuses them on rebuilds.
COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/root/.composer/cache \
    composer install --no-dev --no-scripts --no-autoloader \
        --no-interaction --prefer-dist --no-progress

COPY . .

# Runs package:discover and filament:upgrade (publishes Filament assets)
RUN mkdir -p bootstrap/cache \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && composer dump-autoload --optimize --no-dev --no-interaction

############################################
# Assets: build Vite / Filament theme
############################################
FROM node:20-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json ./
RUN --mount=type=cache,target=/root/.npm \
    npm ci --no-audit --no-fund

COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
# Only what Tailwind scans, so other code changes don't trigger an asset rebuild
COPY app/Filament ./app/Filament
# The Filament theme imports CSS and the Tailwind preset from vendor/filament
COPY --from=app /var/www/html/vendor/filament ./vendor/filament
RUN npm run build

############################################
# Final runtime image
############################################
FROM app AS runtime

COPY --from=assets /app/public/build ./public/build

COPY docker/php/php.ini      /usr/local/etc/php/conf.d/zz-itams.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-itams.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh    /usr/local/bin/entrypoint

# public/storage is a symlink in git; on Windows checkouts it becomes a text file
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint \
    && chmod +x /usr/local/bin/entrypoint \
    && rm -rf public/storage \
    && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
