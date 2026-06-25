#!/bin/sh
set -e

# Inject worker count from ENV into folk.toml before start
sed -i "s/^count = .*/count = ${WORKERS:-4}/" /app/folk.toml

exec php vendor/folk/symfony/bin/folk-server
