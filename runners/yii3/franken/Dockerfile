FROM dunglas/frankenphp:1-php8.4

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/yii3/ .

RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY runners/yii3/franken/worker.php /app/worker.php
COPY runners/yii3/franken/docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p public \
    && cp /app/worker.php /app/public/index.php

EXPOSE 8080

HEALTHCHECK --interval=3s --timeout=5s --retries=30 \
    CMD curl -sf http://localhost:8080/ping | grep -q '"status"' || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
