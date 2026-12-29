# syntax=docker/dockerfile:1

# ============================================
# Stage 1: Install PHP dependencies (Composer)
# ============================================
FROM php:8.4-cli-alpine AS vendor

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN install-php-extensions pdo_pgsql pgsql redis intl zip bcmath gd exif

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-scripts \
    --optimize-autoloader

# ============================================
# Stage 2: Build Frontend Assets (Vite + Vue)
# ============================================
FROM node:22-alpine AS frontend

ARG VITE_APP_NAME="SITEMO NPP"
ENV VITE_APP_NAME=${VITE_APP_NAME}

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

# Ziggy diimpor langsung oleh resources/js/app.js dari vendor/tightenco/ziggy
COPY --from=vendor /app/vendor/tightenco/ziggy ./vendor/tightenco/ziggy

COPY resources ./resources
COPY public ./public
COPY vite.config.js tailwind.config.js postcss.config.js jsconfig.json ./

RUN npm run build

# ============================================
# Stage 3: Production Runtime (PHP-FPM + Nginx)
# ============================================
FROM php:8.4-fpm-alpine AS app

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN apk add --no-cache nginx supervisor curl tzdata \
    && install-php-extensions pdo_pgsql pgsql redis intl zip bcmath opcache pcntl gd exif \
    && mkdir -p /run/nginx /etc/supervisor/conf.d

ENV TZ=Asia/Jakarta
WORKDIR /var/www/html

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-sitemo.ini
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/supervisor/queue-worker.conf /etc/supervisor/conf.d/queue-worker.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p \
        storage/app/private/dokumen_sk \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
