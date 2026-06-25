FROM dunglas/frankenphp:1-php8.4

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/spiral/ .

# Ignore ext-sockets: slim FrankenKernel doesn't use RoadRunner bridge (no sockets needed)
RUN composer require nyholm/psr7-server:"^1.0" \
        --no-interaction --update-no-dev --optimize-autoloader \
        --ignore-platform-req=ext-sockets \
    && composer install --no-dev --optimize-autoloader --no-interaction \
        --ignore-platform-req=ext-sockets

COPY runners/spiral/franken/worker.php /app/warmup_worker.php
COPY runners/spiral/franken/warmup.php /app/warmup.php
COPY runners/spiral/franken/docker-entrypoint.sh /docker-entrypoint.sh
# Warm up tokenizer cache, then place worker as public/index.php (FrankenPHP routes to index.php)
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p runtime/cache runtime/logs \
    && chmod -R 777 runtime \
    && php warmup.php \
    && chmod -R 777 runtime \
    && cp /app/warmup_worker.php /app/public/index.php

EXPOSE 8080

HEALTHCHECK --interval=3s --timeout=5s --retries=30 \
    CMD curl -sf http://localhost:8080/ping | grep -q '"status"' || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
