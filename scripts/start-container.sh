#!/bin/sh

set -eu

php artisan config:cache
php artisan view:cache

sh scripts/start-ssr.sh > storage/logs/ssr.log 2>&1 &
ssr_pid=$!

php artisan serve --host=0.0.0.0 --port="${PORT:-8000}" &
app_pid=$!

cleanup() {
    kill "$app_pid" "$ssr_pid" 2>/dev/null || true
    wait "$app_pid" "$ssr_pid" 2>/dev/null || true
}

trap cleanup INT TERM EXIT

while kill -0 "$app_pid" 2>/dev/null; do
    if ! kill -0 "$ssr_pid" 2>/dev/null; then
        echo 'Inertia SSR server stopped unexpectedly.' >&2
        cat storage/logs/ssr.log >&2 || true
        exit 1
    fi

    sleep 2
done

wait "$app_pid"
