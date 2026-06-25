FROM php:8.4-zts

RUN apt-get update && apt-get install -y unzip curl git \
    && rm -rf /var/lib/apt/lists/*

RUN curl -Lo /usr/local/bin/pie https://github.com/php/pie/releases/latest/download/pie.phar \
    && chmod +x /usr/local/bin/pie \
    && pie install folk-project/ext-folk

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/laravel/ .

RUN composer require folk/sdk:"^0.3" folk/laravel:"^0.3" \
        --no-interaction --update-no-dev --optimize-autoloader \
    && composer install --no-dev --optimize-autoloader --no-interaction

COPY runners/laravel/folk/folk.toml /app/folk.toml
COPY runners/laravel/folk/docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views \
    && chmod -R 777 storage bootstrap/cache

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
