# SecretDrop local-dev image: PHP 8.3 CLI + Laravel extensions + Composer.
# App code is mounted as a volume, so this image only provides the runtime.
# PHP 8.3+ required for Laravel 13.
FROM php:8.3-cli-alpine

# System build deps for PHP extensions
RUN apk add --no-cache $PHPIZE_DEPS git unzip \
    libpq-dev postgresql-dev icu-dev libzip-dev \
    freetype-dev libpng-dev jpeg-dev oniguruma-dev

# Bundled PHP extensions
RUN docker-php-ext-install pdo_pgsql pgsql bcmath intl zip gd exif pcntl opcache

# Redis extension (PECL)
RUN pecl install redis && docker-php-ext-enable redis

# Enable opcache for the CLI SAPI. `php artisan serve` runs under CLI, and the
# codebase lives on a slow cross-OS bind mount (/mnt/d); without CLI opcache
# every request recompiles ~7000 classes (~18s/req). Enabling it caches them.
RUN echo "opcache.enable_cli=1" >> /usr/local/etc/php/conf.d/docker-php-ext-opcache.ini

# Composer (for installing Laravel deps inside the container)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
