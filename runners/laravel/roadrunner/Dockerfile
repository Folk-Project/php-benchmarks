FROM ghcr.io/roadrunner-server/roadrunner:latest AS roadrunner

FROM php:8.4-cli

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install sockets

COPY --from=roadrunner /usr/bin/rr /usr/local/bin/rr
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/laravel/ .

RUN composer install --no-dev --no-interaction

RUN composer require --no-interaction --update-no-dev -o \
    "spiral/roadrunner-http:^4.0" \
    symfony/psr-http-message-bridge \
    symfony/http-foundation \
    nyholm/psr7

COPY runners/laravel/roadrunner/worker.php /app/worker.php
COPY runners/laravel/roadrunner/.rr.yaml   /app/.rr.yaml
COPY runners/laravel/roadrunner/docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views \
    && chmod -R 777 storage bootstrap/cache

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
