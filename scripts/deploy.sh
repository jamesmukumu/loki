#!/bin/sh

set -eu

APP_DIR="${VPS_APP_DIR:-/opt/loki}"
IMAGE_NAME="${LOKI_IMAGE_NAME:-loki-website:latest}"
CONTAINER_NAME="${LOKI_CONTAINER_NAME:-loki-website}"
APP_PORT="${APP_PORT:-8500}"
UPLOAD_VOLUME="${LOKI_UPLOAD_VOLUME:-loki-uploads}"
LOG_VOLUME="${LOKI_LOG_VOLUME:-loki-laravel-logs}"
ROLLBACK_NAME="${CONTAINER_NAME}-rollback"
LOG_DIR="/var/www/html/storage/logs"

cd "$APP_DIR"

if [ ! -f "$APP_DIR/.env" ]; then
    echo "Missing production environment file: $APP_DIR/.env" >&2
    exit 1
fi

# Refuse to overwrite a recovery container retained after an interrupted deploy.
if docker container inspect "$ROLLBACK_NAME" >/dev/null 2>&1; then
    echo "A previous release still needs recovery; not replacing containers." >&2
    exit 1
fi

report_storage() {
    echo "Deployment storage usage (blocks, inodes, and Docker objects):"
    docker_root=$(docker info --format '{{.DockerRootDir}}' 2>/dev/null || true)
    set -- "$APP_DIR" /run
    if [ -n "$docker_root" ]; then
        set -- "$@" "$docker_root"
    fi
    df -h "$@" || true
    df -i "$@" || true
    docker system df || true
}

report_storage
echo "Reclaiming old unused build cache and dangling images before building."
# Keep recent cache; never prune containers, networks, or persistent volumes.
if docker builder prune --all --force --filter 'until=24h' \
    && docker image prune --force --filter 'until=168h'; then
    report_storage
else
    cleanup_status=$?
    echo "Docker cache cleanup failed; leaving the current app running." >&2
    report_storage
    exit "$cleanup_status"
fi

if docker build --tag "$IMAGE_NAME" "$APP_DIR"; then
    :
else
    build_status=$?
    echo "Image build failed; leaving the current app running. Check block and inode usage, especially /run." >&2
    report_storage
    exit "$build_status"
fi

# The host reverse proxy reaches this default-bridge container through its gateway.
# Trust only that address and only the original scheme (not forwarded host or IP).
TRUSTED_PROXY_IP=$(docker network inspect bridge --format '{{(index .IPAM.Config 0).Gateway}}')
if [ -z "$TRUSTED_PROXY_IP" ]; then
    echo "Cannot determine the Docker bridge gateway; leaving the current app running." >&2
    exit 1
fi

# Apply pending migrations only. Any error stops deployment before replacement.
docker run --rm --env-file "$APP_DIR/.env" --entrypoint php \
    "$IMAGE_NAME" artisan migrate --force --no-interaction

docker volume create "$UPLOAD_VOLUME" >/dev/null
docker volume create "$LOG_VOLUME" >/dev/null

rollback() {
    status=$?
    trap - EXIT INT TERM
    if [ "$status" -ne 0 ]; then
        if [ "$previous_renamed" -eq 1 ]; then
            docker rm -f "$CONTAINER_NAME" >/dev/null 2>&1 || true
            docker rename "$ROLLBACK_NAME" "$CONTAINER_NAME" &&
                docker start "$CONTAINER_NAME" >/dev/null ||
                echo "Automatic app rollback failed; operator recovery required." >&2
        elif [ "$previous_stopped" -eq 1 ]; then
            docker start "$CONTAINER_NAME" >/dev/null ||
                echo "Could not restart the original app container." >&2
        elif [ "$creating_fresh" -eq 1 ]; then
            docker rm -f "$CONTAINER_NAME" >/dev/null 2>&1 || true
        fi
    fi
    exit "$status"
}
previous_stopped=0
previous_renamed=0
creating_fresh=0
trap rollback EXIT
trap 'exit 1' INT TERM

# Preserve uploads from older containers that did not use a volume.
if docker container inspect "$CONTAINER_NAME" >/dev/null 2>&1; then
    existing_log_volume=$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/www/html/storage/logs"}}{{.Name}}{{end}}{{end}}' "$CONTAINER_NAME")
    existing_log_mount=$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/www/html/storage/logs"}}{{.Type}}{{end}}{{end}}' "$CONTAINER_NAME")
    if [ -n "$existing_log_mount" ] && [ "$existing_log_volume" != "$LOG_VOLUME" ]; then
        echo "Unexpected Laravel log mount; not replacing the running app." >&2
        exit 1
    fi
    docker stop --time 90 "$CONTAINER_NAME"
    previous_stopped=1
    if [ -z "$existing_log_volume" ]; then
        # Archive original bytes privately; shared/ is excluded from rsync and Docker builds.
        (umask 077; mkdir -p "$APP_DIR/shared"; mkdir -p "$APP_DIR/shared/log-backups")
        backup=$(mktemp -d "$APP_DIR/shared/log-backups/pre-monitoring.XXXXXX")
        docker cp "$CONTAINER_NAME:$LOG_DIR/." "$backup/"
        docker run --rm --entrypoint sh \
            --mount "type=volume,src=$LOG_VOLUME,dst=/logs" \
            --mount "type=bind,src=$backup,dst=/backup,readonly" \
            "$IMAGE_NAME" -ec 'cp -an /backup/. /logs/; touch /logs/laravel.log'
    fi
    existing_volume=$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/www/html/storage/app"}}{{.Source}}{{end}}{{end}}' "$CONTAINER_NAME")
    if [ -z "$existing_volume" ]; then
        mkdir -p "$APP_DIR/shared/uploads-backup"
        docker cp "$CONTAINER_NAME:/var/www/html/storage/app/." "$APP_DIR/shared/uploads-backup/"
        docker run --rm --entrypoint sh \
            --mount "type=volume,src=$UPLOAD_VOLUME,dst=/uploads" \
            --mount "type=bind,src=$APP_DIR/shared/uploads-backup,dst=/backup,readonly" \
            "$IMAGE_NAME" -c 'cp -an /backup/. /uploads/'
    fi
    docker rename "$CONTAINER_NAME" "$ROLLBACK_NAME"
    previous_renamed=1
else
    creating_fresh=1
fi

docker run --detach \
    --name "$CONTAINER_NAME" \
    --restart unless-stopped \
    --stop-timeout 90 \
    --env-file "$APP_DIR/.env" \
    --env PORT=8000 \
    --env "TRUSTED_PROXY_IPS=$TRUSTED_PROXY_IP" \
    --mount "type=volume,src=$UPLOAD_VOLUME,dst=/var/www/html/storage/app" \
    --mount "type=volume,src=$LOG_VOLUME,dst=$LOG_DIR" \
    --publish "$APP_PORT:8000" \
    "$IMAGE_NAME"

for attempt in $(seq 1 30); do
    if curl --fail --silent "http://127.0.0.1:$APP_PORT/up" >/dev/null \
        && docker exec "$CONTAINER_NAME" sh scripts/healthcheck.sh >/dev/null; then
        if [ "$previous_renamed" -eq 1 ]; then
            docker rm "$ROLLBACK_NAME" >/dev/null ||
                echo "Healthy release; manual cleanup of rollback container required." >&2
        fi
        echo "Loki is running from $APP_DIR."
        exit 0
    fi

    sleep 2
done

echo "New container failed its health checks; invoking rollback." >&2
exit 1
