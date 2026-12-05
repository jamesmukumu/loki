#!/bin/sh

set -eu

APP_DIR="${VPS_APP_DIR:-/opt/loki}"
IMAGE_NAME="${LOKI_IMAGE_NAME:-loki-website:latest}"
CONTAINER_NAME="${LOKI_CONTAINER_NAME:-loki-website}"
APP_PORT="${APP_PORT:-8500}"
UPLOAD_VOLUME="${LOKI_UPLOAD_VOLUME:-loki-uploads}"

cd "$APP_DIR"

if [ ! -f "$APP_DIR/.env" ]; then
    echo "Missing production environment file: $APP_DIR/.env" >&2
    exit 1
fi

docker build --tag "$IMAGE_NAME" "$APP_DIR"

# Apply pending migrations only. Any error stops deployment before replacement.
docker run --rm --env-file "$APP_DIR/.env" --entrypoint php \
    "$IMAGE_NAME" artisan migrate --force --no-interaction

docker volume create "$UPLOAD_VOLUME" >/dev/null

# Preserve uploads from older containers that did not use a volume.
if docker container inspect "$CONTAINER_NAME" >/dev/null 2>&1; then
    docker stop --time 90 "$CONTAINER_NAME"
    existing_volume=$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/www/html/storage/app"}}{{.Source}}{{end}}{{end}}' "$CONTAINER_NAME")
    if [ -z "$existing_volume" ]; then
        mkdir -p "$APP_DIR/shared/uploads-backup"
        docker cp "$CONTAINER_NAME:/var/www/html/storage/app/." "$APP_DIR/shared/uploads-backup/"
        docker run --rm --entrypoint sh \
            --mount "type=volume,src=$UPLOAD_VOLUME,dst=/uploads" \
            --mount "type=bind,src=$APP_DIR/shared/uploads-backup,dst=/backup,readonly" \
            "$IMAGE_NAME" -c 'cp -an /backup/. /uploads/'
    fi
    docker rm "$CONTAINER_NAME"
fi

docker run --detach \
    --name "$CONTAINER_NAME" \
    --restart unless-stopped \
    --stop-timeout 90 \
    --env-file "$APP_DIR/.env" \
    --env PORT=8000 \
    --mount "type=volume,src=$UPLOAD_VOLUME,dst=/var/www/html/storage/app" \
    --publish "$APP_PORT:8000" \
    "$IMAGE_NAME"

for attempt in $(seq 1 30); do
    if curl --fail --silent "http://127.0.0.1:$APP_PORT/up" >/dev/null \
        && docker exec "$CONTAINER_NAME" sh scripts/healthcheck.sh >/dev/null; then
        echo "Loki is running from $APP_DIR."
        exit 0
    fi

    sleep 2
done

docker logs "$CONTAINER_NAME" >&2 || true
exit 1
