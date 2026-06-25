FROM phpswoole/swoole:6.0-php8.4

RUN apt-get update && apt-get install -y curl unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/symfony/ .

RUN composer install --no-dev --optimize-autoloader --no-interaction

# Put server script where autoload can see it (app root)
COPY runners/symfony/swoole/server.php /app/server.php

RUN mkdir -p var/cache var/log && chmod -R 777 var/

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

CMD ["php", "-d", "swoole.use_shortname=Off", "server.php"]
