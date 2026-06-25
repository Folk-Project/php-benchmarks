#!/bin/sh
set -e

# Generate Caddyfile with dynamic worker count from ENV
cat > /tmp/Caddyfile << EOF
{
    frankenphp
    admin off
}

:8080 {
    root * /app/public
    php_server {
        worker /app/worker.php ${WORKERS:-4}
    }
}
EOF

exec frankenphp run --config /tmp/Caddyfile
