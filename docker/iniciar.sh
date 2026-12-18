#!/bin/sh
set -e

# La clave cambia en cada arranque, igual que la base de datos.
APP_KEY="${APP_KEY:-$(php artisan key:generate --show --no-ansi)}"
APP_URL="${RENDER_EXTERNAL_URL:-http://localhost:${PORT:-10000}}"
export APP_KEY APP_URL

# Ruta fija: este guion nunca debe vaciar otra base de datos.
export DB_CONNECTION=sqlite DB_DATABASE=/tmp/demostracion.sqlite DB_URL=
rm -f "$DB_DATABASE"
touch "$DB_DATABASE"

php artisan optimize
php artisan migrate --seed --force

exec frankenphp run --config docker/Caddyfile --adapter caddyfile
