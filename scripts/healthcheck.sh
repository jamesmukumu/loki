#!/bin/sh

set -eu

curl --fail --silent --show-error http://127.0.0.1:"${PORT:-8000}"/up >/dev/null
php artisan inertia:check-ssr --no-interaction >/dev/null
