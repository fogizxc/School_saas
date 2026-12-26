# ==============================================================================
# Lumora Multi-Campus ERP — Standalone Backend Production Container
# Deployable independently from backend/ with runtime DB, Redis, Razorpay,
# Cloudflare R2, and Reverb secrets injected via environment variables.
# ==============================================================================

FROM php:8.5-fpm-alpine

RUN apk add --no-cache \
    curl \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    icu-dev \
    postgresql-dev \
    sqlite-dev \
    oniguruma-dev \
    libxml2-dev \
    nginx \
    supervisor \
    bash \
    openssl

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath ctype curl dom fileinfo filter gd intl mbstring opcache \
        pcntl pdo pdo_pgsql pdo_sqlite pgsql session simplexml tokenizer xml xmlreader xmlwriter zip

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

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

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-scripts --no-autoloader --no-interaction

COPY . .
RUN rm -f .env .env.local .phpunit.result.cache \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /run/nginx \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY deployment/docker/nginx-standalone.conf /etc/nginx/http.d/default.conf
COPY deployment/docker/supervisord.conf /etc/supervisor/conf.d/lumora.conf
COPY deployment/docker/entrypoint.sh /usr/local/bin/lumora-entrypoint.sh
RUN chmod +x /usr/local/bin/lumora-entrypoint.sh

EXPOSE 80 8080

HEALTHCHECK --interval=20s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1/api/v1/health/live || exit 1

ENTRYPOINT ["/usr/local/bin/lumora-entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/lumora.conf"]
