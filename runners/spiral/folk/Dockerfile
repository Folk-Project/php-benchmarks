FROM php:8.4-zts

RUN apt-get update && apt-get install -y unzip curl git \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install sockets

RUN curl -Lo /usr/local/bin/pie https://github.com/php/pie/releases/latest/download/pie.phar \
    && chmod +x /usr/local/bin/pie \
    && pie install folk-project/ext-folk

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY apps/spiral/ .

RUN composer require folk/sdk:"^0.3" folk/spiral:"^0.1" \
        --no-interaction --update-no-dev --optimize-autoloader \
    && composer install --no-dev --optimize-autoloader --no-interaction

COPY runners/spiral/folk/folk.toml /app/folk.toml
COPY runners/spiral/folk/docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh \
    && mkdir -p runtime/cache runtime/logs \
    && chmod -R 777 runtime

EXPOSE 8080

HEALTHCHECK --interval=2s --timeout=3s --retries=15 \
    CMD curl -sf http://localhost:8080/ping || exit 1

ENTRYPOINT ["/docker-entrypoint.sh"]
