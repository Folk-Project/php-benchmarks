FROM phpswoole/swoole:6.0-php8.4

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install sockets pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/spiral/ .

RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY runners/spiral/swoole/server.php /app/server.php
RUN mkdir -p runtime/cache runtime/logs \
    && chmod -R 777 runtime

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

CMD ["php", "-d", "swoole.use_shortname=Off", "server.php"]
