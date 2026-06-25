#!/bin/sh
set -e
sed -i "s/^count = .*/count = ${WORKERS:-4}/" /app/folk.toml
exec php vendor/folk/spiral/bin/folk-server
