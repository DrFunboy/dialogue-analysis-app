#!/bin/sh
set -eu

if [ "${APP_ENV:-local}" = "production" ]; then
    if [ -z "${APP_KEY:-}" ] || [ "${DEMO_SEED:-0}" != "0" ] || [ "${DB_PASSWORD:-}" = "dialogues-local" ]; then
        echo 'Production requires APP_KEY, a separate database password and DEMO_SEED=0.' >&2
        exit 1
    fi
fi

if [ -z "${APP_KEY:-}" ]; then
    key_file=storage/app/.app-key
    if [ ! -s "$key_file" ]; then
        (umask 077; php artisan key:generate --show > "$key_file.tmp")
        mv "$key_file.tmp" "$key_file"
    fi
    APP_KEY="$(cat "$key_file")"
    export APP_KEY
fi

php artisan migrate --force
if [ "${DEMO_SEED:-0}" = "1" ]; then
    php artisan db:seed --force
fi

exec docker-php-entrypoint "$@"
