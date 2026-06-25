FROM dunglas/frankenphp:1-php8.4

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/laravel/ .

RUN composer require laravel/octane:"^2.0" \
        --no-interaction --update-no-dev --optimize-autoloader \
    && composer install --no-dev --optimize-autoloader --no-interaction \
    && php artisan octane:install --server=frankenphp --no-interaction || true

COPY runners/laravel/franken/docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views \
    && chmod -R 777 storage bootstrap/cache

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
