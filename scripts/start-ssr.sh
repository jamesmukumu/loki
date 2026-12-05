#!/bin/sh

set -eu

php artisan inertia:start-ssr --runtime=node
