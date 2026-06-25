#!/bin/sh
set -e
exec php artisan octane:start \
    --server=frankenphp \
    --host=0.0.0.0 \
    --port=8080 \
    --workers="${WORKERS:-4}" \
    --log-level=error
