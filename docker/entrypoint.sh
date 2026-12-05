#!/bin/sh
set -e

cd /var/www/html

[ -f .env ] || cp .env.example .env

# The .env file wins over the container's own environment in Laravel's loader, so
# every value that matters at runtime is written into .env from the real process
# environment (Render's dashboard variables).
set_env() {
    key="$1"; value="$2"
    [ -n "$value" ] || return 0
    # Quote the value so spaces, # and & survive Laravel's dotenv parser.
    esc=$(printf '%s' "$value" | sed -e 's/\\/\\\\/g' -e 's/"/\\"/g' -e 's/\$/\\$/g')
    line="${key}=\"${esc}\""
    if grep -q "^${key}=" .env; then
        grep -v "^${key}=" .env > .env.tmp && mv .env.tmp .env
    fi
    printf '%s\n' "$line" >> .env
}

set_env APP_ENV "${APP_ENV:-production}"
set_env APP_DEBUG "${APP_DEBUG:-false}"
set_env APP_URL "${APP_URL:-}"
set_env ADMIN_EMAIL "${ADMIN_EMAIL:-}"
set_env ADMIN_NAME "${ADMIN_NAME:-}"
set_env ADMIN_PASSWORD "${ADMIN_PASSWORD:-}"
set_env SEED_DEMO "${SEED_DEMO:-false}"

# A Postgres URL (Neon) or the individual DB_* values win over the sqlite
# placeholder in .env.example.
set_env DB_CONNECTION "${DB_CONNECTION:-}"
set_env DB_URL "${DB_URL:-}"
set_env DB_HOST "${DB_HOST:-}"
set_env DB_PORT "${DB_PORT:-}"
set_env DB_DATABASE "${DB_DATABASE:-}"
set_env DB_USERNAME "${DB_USERNAME:-}"
set_env DB_PASSWORD "${DB_PASSWORD:-}"

grep -oE '^[A-Z0-9_]+=' .env.example | tr -d '=' | while read -r key; do
    eval "value=\${$key-}"
    if [ -n "$value" ]; then set_env "$key" "$value"; fi
done

# Only mint a key when none is configured; regenerating one on every boot would
# sign every session out on each restart.
grep -qE '^APP_KEY=base64:' .env || php artisan key:generate --force

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
# SQLite is the fallback when no Postgres is configured; with DB_URL set the
# data lives outside the container and survives restarts.
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -z "${DB_URL:-}" ]; then
    touch database/database.sqlite
fi

php artisan migrate --force
php artisan db:seed --force
if [ "${SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --class=DemoDataSeeder --force
fi
php artisan optimize --quiet 2>/dev/null || true
rm -rf public/storage
php artisan storage:link --force 2>/dev/null || true

( while true; do
    PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=127.0.0.1 --port=8000 || true
    sleep 1
  done ) &
SERVE_PID=$!

envsubst '${PORT}' < docker/nginx.conf.template > /etc/nginx/nginx.conf

trap 'kill "$SERVE_PID" 2>/dev/null || true' EXIT

exec nginx -c /etc/nginx/nginx.conf -g 'daemon off;'
