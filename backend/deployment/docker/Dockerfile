# ==============================================================================
# Inspired Academy (Lumora Multi-School SaaS) — Backend Dockerfile
# Production-Hardened PHP 8.5.x FPM Runtime for Laravel 13
# ==============================================================================

FROM php:8.5-fpm-alpine AS base

# Install system dependencies and build libraries
RUN apk add --no-cache \
    curl \
    git \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    icu-dev \
    postgresql-dev \
    sqlite-dev \
    oniguruma-dev \
    libxml2-dev \
    linux-headers \
    nginx \
    supervisor \
    bash \
    openssl

# Configure and install PHP core & PECL extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        ctype \
        curl \
        dom \
        fileinfo \
        filter \
        gd \
        intl \
        mbstring \
        opcache \
        pdo \
        pdo_pgsql \
        pdo_sqlite \
        pgsql \
        session \
        simplexml \
        tokenizer \
        xml \
        xmlreader \
        xmlwriter \
        zip

# Install Redis extension
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

# Copy Composer from official image
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

# Configure OPcache for enterprise high-throughput
RUN { \
        echo 'opcache.memory_consumption=256'; \
        echo 'opcache.interned_strings_buffer=16'; \
        echo 'opcache.max_accelerated_files=20000'; \
        echo 'opcache.revalidate_freq=0'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.enable_cli=1'; \
        echo 'opcache.jit=tracing'; \
        echo 'opcache.jit_buffer_size=64M'; \
    } > /usr/local/etc/php/conf.d/opcache-recommended.ini

# Set working directory
WORKDIR /var/www/html

# Copy application source code
COPY . /var/www/html

# Install production dependencies
RUN composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

# Establish secure permissions
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 9000

USER www-data

CMD ["php-fpm", "-F"]
