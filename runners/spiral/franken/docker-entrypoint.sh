#!/bin/sh
set -e
cat > /tmp/Caddyfile << EOF
{
    frankenphp
    admin off
}
:8080 {
    root * /app/public
    php_server {
        worker /app/public/index.php ${WORKERS:-4}
    }
}
EOF
exec frankenphp run --config /tmp/Caddyfile
