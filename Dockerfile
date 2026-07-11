# SecretDrop local-dev image: PHP 8.2 CLI + Laravel extensions + Composer.
# App code is mounted as a volume, so this image only provides the runtime.
FROM php:8.2-cli-alpine

# System build deps for PHP extensions
RUN apk add --no-cache $PHPIZE_DEPS git unzip \
    libpq-dev postgresql-dev icu-dev libzip-dev \
    freetype-dev libpng-dev jpeg-dev oniguruma-dev

# Bundled PHP extensions
RUN docker-php-ext-install pdo_pgsql pgsql bcmath intl zip gd exif pcntl opcache

# Redis extension (PECL)
RUN pecl install redis && docker-php-ext-enable redis

# Composer (for installing Laravel deps inside the container)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
