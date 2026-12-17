# Stage 1: Install PHP production dependencies
FROM composer:2 AS composer_deps
WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts

# Stage 2: Build Vite + Tailwind v4 frontend bundle
FROM node:22-alpine AS frontend_build
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
RUN npm ci
COPY resources ./resources
COPY app ./app
COPY --from=composer_deps /app/vendor ./vendor
RUN mkdir -p storage/framework/views && npm run build

# Stage 3: Final Apache + PHP 8.3 runtime (Non-root UID 1000 for Hugging Face Spaces)
FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    libicu-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql gd zip mbstring bcmath intl opcache \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers

RUN useradd -m -u 1000 user

ENV APACHE_RUN_USER=user \
    APACHE_RUN_GROUP=user \
    APACHE_PID_FILE=/tmp/apache2.pid \
    APACHE_RUN_DIR=/tmp/apache2 \
    APACHE_LOCK_DIR=/tmp/apache2-lock \
    APACHE_LOG_DIR=/tmp/apache2-log

WORKDIR /var/www/html

COPY . .
COPY --from=composer_deps /app/vendor ./vendor
COPY --from=frontend_build /app/public/build ./public/build

RUN cp docker/php.ini /usr/local/etc/php/conf.d/99-kms.ini \
    && cp docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf \
    && cp docker/entrypoint.sh /usr/local/bin/entrypoint.sh \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && printf "Listen 7860\n" > /etc/apache2/ports.conf \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private bootstrap/cache /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && php artisan package:discover --ansi \
    && chown -R user:user /var/www/html/storage /var/www/html/bootstrap/cache /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf /var/run/apache2 /var/lock/apache2 /var/log/apache2

USER 1000

EXPOSE 7860

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
