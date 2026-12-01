#!/bin/sh
set -e

if [ "$(id -u)" = "0" ]; then
    # Buat symbolic link storage jika belum ada atau tidak valid
    if [ ! -L /var/www/lapangin/public/storage ] || [ ! -e /var/www/lapangin/public/storage ]; then
        rm -rf /var/www/lapangin/public/storage 2>/dev/null || true
        php artisan storage:link --force || true
    fi

    # Pastikan direktori storage & cache tersedia
    mkdir -p \
        /var/www/lapangin/storage/framework/views \
        /var/www/lapangin/storage/framework/cache \
        /var/www/lapangin/storage/framework/sessions \
        /var/www/lapangin/storage/logs \
        /var/www/lapangin/bootstrap/cache

    # Pastikan package discovery selalu sinkron dengan vendor terbaru saat container start
    php artisan package:discover --ansi || true

    # Pastikan kepemilikan storage & bootstrap/cache milik www-data agar php-fpm tidak terkena Utime failed
    chown -R www-data:www-data /var/www/lapangin/storage /var/www/lapangin/bootstrap/cache 2>/dev/null || true
    chmod -R 775 /var/www/lapangin/storage /var/www/lapangin/bootstrap/cache 2>/dev/null || true
fi

# Jalankan command (php-fpm / queue / scheduler)
exec "$@"

