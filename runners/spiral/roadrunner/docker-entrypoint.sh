#!/bin/sh
set -e
# Update worker count in .rr.yaml
sed -i "s/num_workers: .*/num_workers: ${WORKERS:-4}/" /app/.rr.yaml
exec rr serve -c /app/.rr.yaml
