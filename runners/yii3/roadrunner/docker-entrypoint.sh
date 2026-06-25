#!/bin/sh
set -e

sed -i "s/num_workers: .*/num_workers: ${WORKERS:-4}/" /app/.rr.yaml

exec rr serve -c /app/.rr.yaml
