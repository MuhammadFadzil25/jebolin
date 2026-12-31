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
        cp -a /var/www/html/public/. /shared-public/
        rm -f /shared-public/storage
        mkdir -p /shared-public/storage
    fi

    php artisan package:discover --ansi || true
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"
