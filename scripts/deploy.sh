#!/bin/sh

set -eu

APP_DIR="${VPS_APP_DIR:-/opt/loki}"
IMAGE_NAME="${LOKI_IMAGE_NAME:-loki-website:latest}"
CONTAINER_NAME="${LOKI_CONTAINER_NAME:-loki-website}"
APP_PORT="${APP_PORT:-8500}"

cd "$APP_DIR"

if [ ! -f "$APP_DIR/.env" ]; then
    echo "Missing production environment file: $APP_DIR/.env" >&2
    exit 1
fi

docker build --tag "$IMAGE_NAME" "$APP_DIR"

docker rm --force "$CONTAINER_NAME" 2>/dev/null || true

docker run --detach \
    --name "$CONTAINER_NAME" \
    --restart unless-stopped \
    --env-file "$APP_DIR/.env" \
    --publish "$APP_PORT:8000" \
    "$IMAGE_NAME"

for attempt in $(seq 1 30); do
    if curl --fail --silent "http://127.0.0.1:$APP_PORT/up" >/dev/null \
        && docker exec "$CONTAINER_NAME" php artisan inertia:check-ssr --no-interaction >/dev/null; then
        echo "Loki is running from $APP_DIR."
        exit 0
    fi

    sleep 2
done

docker logs "$CONTAINER_NAME" >&2 || true
exit 1
