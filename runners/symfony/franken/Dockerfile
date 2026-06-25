FROM dunglas/frankenphp:1-php8.4

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/symfony/ .

RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY runners/symfony/franken/worker.php /app/worker.php
COPY runners/symfony/franken/docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p var/cache var/log \
    && chmod -R 777 var/

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
