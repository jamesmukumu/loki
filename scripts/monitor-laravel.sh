#!/bin/sh

set -eu
APP_DIR="${VPS_APP_DIR:-/opt/loki}"
APP="${LOKI_CONTAINER_NAME:-loki-website}"
LOG_VOLUME="${LOKI_LOG_VOLUME:-loki-laravel-logs}"
COLLECTOR=loki-laravel-alloy
PREVIOUS="$COLLECTOR-rollback"
IMAGE=grafana/alloy:v1.22.1@sha256:74a1164f67d9ca7aa08e2d83cbe757bfcc1347376f89b90ac41ab1b668881ee9

cd "$APP_DIR"
config="$APP_DIR/scripts/laravel.alloy"
token="$APP_DIR/shared/grafana-loki-token"
[ -s "$token" ] || { echo "Grafana token file missing." >&2; exit 1; }
[ "${GRAFANA_LOKI_URL:-}" != "" ] && [ "${GRAFANA_LOKI_INSTANCE_ID:-}" != "" ] ||
    { echo "Grafana connection settings missing." >&2; exit 1; }
case "$GRAFANA_LOKI_URL" in https://logs-*.grafana.net/loki/api/v1/push) ;; *) exit 1;; esac
case "$GRAFANA_LOKI_INSTANCE_ID" in ''|*[!0-9]*) exit 1;; esac

active_volume=$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/www/html/storage/logs"}}{{.Name}}{{end}}{{end}}' "$APP")
[ "$active_volume" = "$LOG_VOLUME" ] ||
    { echo "App is not using the expected persistent Laravel log volume." >&2; exit 1; }
APP_IMAGE=$(docker inspect --format '{{.Image}}' "$APP")
docker exec "$APP" touch /var/www/html/storage/logs/laravel.log
docker pull "$IMAGE" >/dev/null
docker run --rm --network none \
    --env GRAFANA_LOKI_URL --env GRAFANA_LOKI_INSTANCE_ID \
    --mount "type=bind,src=$config,dst=/etc/alloy/config.alloy,readonly" \
    "$IMAGE" validate /etc/alloy/config.alloy
docker volume create loki-alloy-positions >/dev/null

if docker container inspect "$PREVIOUS" >/dev/null 2>&1; then
    echo "A previous collector needs recovery; not replacing it." >&2
    exit 1
fi

renamed=0
attempted=0
restore() {
    status=$?
    trap - EXIT INT TERM
    if [ "$status" -ne 0 ]; then
        if [ "$attempted" -eq 1 ]; then
            docker rm -f "$COLLECTOR" >/dev/null 2>&1 || true
        fi
        if [ "$renamed" -eq 1 ]; then
            docker rename "$PREVIOUS" "$COLLECTOR" &&
                docker start "$COLLECTOR" >/dev/null || true
        fi
    fi
    exit "$status"
}
trap restore EXIT
trap 'exit 1' INT TERM

if docker container inspect "$COLLECTOR" >/dev/null 2>&1; then
    docker rename "$COLLECTOR" "$PREVIOUS"
    renamed=1
    docker stop "$PREVIOUS" >/dev/null
fi
attempted=1

docker run --detach --name "$COLLECTOR" --restart unless-stopped \
    --security-opt no-new-privileges --cap-drop ALL --cap-add DAC_OVERRIDE \
    --read-only --tmpfs /tmp:rw,noexec,nosuid,nodev \
    --env GRAFANA_LOKI_URL --env GRAFANA_LOKI_INSTANCE_ID \
    --mount "type=bind,src=$config,dst=/etc/alloy/config.alloy,readonly" \
    --mount "type=bind,src=$token,dst=/run/secrets/grafana-loki-token,readonly" \
    --mount "type=volume,src=$LOG_VOLUME,dst=/var/log/loki-app,readonly" \
    --mount "type=volume,src=loki-alloy-positions,dst=/var/lib/alloy/data" \
    "$IMAGE" run --disable-reporting --server.http.listen-addr=127.0.0.1:12345 \
    --storage.path=/var/lib/alloy/data /etc/alloy/config.alloy >/dev/null

metrics() {
    docker run --rm --network "container:$COLLECTOR" --entrypoint curl \
        "$APP_IMAGE" -fsS --max-time 3 http://127.0.0.1:12345/metrics 2>/dev/null
}
sent() {
    awk '/^loki_write_sent_entries_total[{]/{sum+=$NF} END{print sum+0}'
}

ready=0
for attempt in $(seq 1 20); do
    snapshot=$(metrics || true)
    if printf '%s\n' "$snapshot" | awk '/^loki_source_file_files_active_total[{ ]/ && $NF>0 {ok=1} END{exit !ok}'; then
        ready=1
        break
    fi
    sleep 2
done
[ "$ready" -eq 1 ] || { echo "Alloy did not start tailing Laravel’s log." >&2; exit 1; }
baseline=$(printf '%s\n' "$snapshot" | sent)

# One application-generated synthetic event, without a request or customer data.
docker exec "$APP" php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Log::channel("single")->error("Grafana monitoring setup smoke test");
'
for attempt in $(seq 1 20); do
    after=$(metrics | sent)
    if [ "$after" -gt "$baseline" ]; then
        if [ "$renamed" -eq 1 ]; then
            docker rm "$PREVIOUS" >/dev/null ||
                echo "Collector is healthy; previous container cleanup remains." >&2
        fi
        echo "Grafana Cloud accepted a Laravel error after the smoke test."
        exit 0
    fi
    sleep 2
done
echo "Alloy started, but Grafana Cloud acceptance was not verified." >&2
exit 1
