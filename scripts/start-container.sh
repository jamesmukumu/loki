#!/bin/sh

set -eu

cd /var/www/html
mkdir -p storage/app/private storage/app/public
php artisan storage:link --no-interaction
php artisan config:cache
php artisan view:cache

exec supervisord -n -c /etc/supervisord.conf
