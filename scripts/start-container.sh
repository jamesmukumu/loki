#!/bin/sh

set -eu

cd /var/www/html
mkdir -p storage/app/private/profilephotos storage/app/public
php artisan storage:link --force --no-interaction
php artisan config:cache
php artisan view:cache

exec supervisord -n -c /etc/supervisord.conf
