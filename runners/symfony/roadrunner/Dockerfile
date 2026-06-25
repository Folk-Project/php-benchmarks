FROM ghcr.io/roadrunner-server/roadrunner:latest AS roadrunner

FROM php:8.4-cli

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install sockets

COPY --from=roadrunner /usr/bin/rr /usr/local/bin/rr
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/symfony/ .

RUN composer install --no-dev --no-interaction

# Add RoadRunner PSR-7 bridge on top of the base Symfony app
RUN composer require --no-interaction --update-no-dev -o \
    "spiral/roadrunner-http:^4.0" \
    symfony/psr-http-message-bridge \
    nyholm/psr7

COPY runners/symfony/roadrunner/worker.php /app/worker.php
COPY runners/symfony/roadrunner/.rr.yaml   /app/.rr.yaml
COPY runners/symfony/roadrunner/docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p var/cache var/log \
    && chmod -R 777 var/

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
