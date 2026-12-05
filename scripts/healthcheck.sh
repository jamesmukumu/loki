#!/bin/sh

set -eu

cd /var/www/html
for service in web ssr queue scheduler; do
    supervisord_status=$(supervisorctl -c /etc/supervisord.conf status "$service")
    printf '%s\n' "$supervisord_status" | grep -q 'RUNNING'
done

curl --fail --silent --show-error http://127.0.0.1:"${PORT:-8000}"/up >/dev/null
php artisan inertia:check-ssr --no-interaction >/dev/null
