FROM ghcr.io/roadrunner-server/roadrunner:latest AS roadrunner

FROM php:8.4-cli

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install sockets

COPY --from=roadrunner /usr/bin/rr /usr/local/bin/rr
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/spiral/ .

RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY runners/spiral/roadrunner/.rr.yaml /app/.rr.yaml
COPY runners/spiral/roadrunner/docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p runtime/cache runtime/logs \
    && chmod -R 777 runtime

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
