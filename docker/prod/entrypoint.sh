#!/bin/sh
set -e

cd /var/www/html

mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

if [ "$1" = "php-fpm" ]; then
    # Sinkronkan folder public (termasuk hasil build Vite terbaru) ke volume Caddy
    if [ -d /shared-public ]; then
        rm -rf /shared-public/build
        find /var/www/html/public -mindepth 1 -maxdepth 1 ! -name storage -exec cp -a {} /shared-public/ \;
        if [ -L /shared-public/storage ]; then
            rm -f /shared-public/storage
        fi
        mkdir -p /shared-public/storage
    fi

    php artisan package:discover --ansi || true
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"
