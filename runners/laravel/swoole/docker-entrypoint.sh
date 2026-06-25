#!/bin/sh
set -e
exec php artisan octane:start \
    --server=swoole \
    --host=0.0.0.0 \
    --port=8080 \
    --workers="${WORKERS:-4}" \
    --task-workers=0 \
    --log-level=error
