#!/bin/sh
set -e
DB_PATH="${DB_DATABASE:-/data/database.sqlite}"
mkdir -p "$(dirname "$DB_PATH")"
if [ ! -f "$DB_PATH" ]; then
  touch "$DB_PATH"
fi
# Unit image may run as www-data; best-effort ownership
chown www-data:www-data "$DB_PATH" 2>/dev/null || true
chown www-data:www-data "$(dirname "$DB_PATH")" 2>/dev/null || true
