# SecretDrop local-dev image: PHP 8.3 FPM + Caddy + Laravel extensions + Composer.
# App code is mounted as a volume, so this image only provides the runtime.
# PHP 8.3+ required for Laravel 13.
FROM php:8.3-fpm-alpine

# System build deps for PHP extensions
RUN apk add --no-cache $PHPIZE_DEPS git unzip \
    libpq-dev postgresql-dev icu-dev libzip-dev \
    freetype-dev libpng-dev jpeg-dev oniguruma-dev

# Bundled PHP extensions
RUN docker-php-ext-install pdo_pgsql pgsql bcmath intl zip gd exif pcntl opcache

# Redis extension (PECL)
RUN pecl install redis && docker-php-ext-enable redis

# Opcache for both CLI (artisan) and FPM. The codebase lives on a slow
# cross-OS bind mount (/mnt/d); opcache caches compiled classes.
RUN echo "opcache.enable_cli=1" >> /usr/local/etc/php/conf.d/docker-php-ext-opcache.ini

# Composer (for installing Laravel deps inside the container)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node.js (for the Vite dev server, run alongside PHP via supervisord)
COPY --from=node:20-alpine /usr/local/bin/node /usr/local/bin/node
COPY --from=node:20-alpine /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

# Caddy — the lightweight web server that proxies PHP via FastCGI.
COPY --from=caddy:2-alpine /usr/bin/caddy /usr/bin/caddy

# supervisord runs php-fpm + caddy + vite as supervised processes.
RUN apk add --no-cache supervisor

# Replace the default FPM pool: listen on TCP 9000 and run as root (dev only,
# avoids bind-mount permission headaches). Clear env so Laravel vars pass through.
RUN rm -f /usr/local/etc/php-fpm.d/www.conf
COPY docker/php-fpm-pool.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Opcache file cache directory (dev-tuned WSL performance fix)
RUN mkdir -p /tmp/opcache-file-cache && chmod 777 /tmp/opcache-file-cache
COPY docker/opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini

WORKDIR /var/www/html
