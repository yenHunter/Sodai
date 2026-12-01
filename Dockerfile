# syntax=docker/dockerfile:1

# ── 1. Front-end assets ──────────────────────────────────────────────────────
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# ── 2. Runtime ───────────────────────────────────────────────────────────────
FROM php:8.3-apache

# GD (Intervention Image / WebP), zip (CSV exports), SQLite, opcache.
# pdo_sqlite links against the system SQLite, so it needs the headers too.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev \
        libsqlite3-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd zip pdo_sqlite exif opcache \
    && rm -rf /var/lib/apt/lists/*

# Composer runs in this stage rather than a separate composer:2 stage, so its
# platform check sees exactly the extensions the application will run with.
ENV COMPOSER_ALLOW_SUPERUSER=1

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Vendors first, keyed on the lock file only, so editing application code does
# not reinstall them. --no-autoloader because app/ is not in the image yet and
# the helpers file composer.json autoloads would be missing.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress \
        --no-scripts --no-autoloader

COPY . .
COPY --from=assets /app/public/build ./public/build

COPY docker/apache-demo.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/sodai-entrypoint

RUN composer dump-autoload --no-dev --optimize --no-interaction --no-scripts \
    && chmod +x /usr/local/bin/sodai-entrypoint \
    && rm -rf storage/app/public \
    && mkdir -p storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Railway routes to the port in $PORT; the entrypoint rewrites Apache to use it.
EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/sodai-entrypoint"]
CMD ["apache2-foreground"]
