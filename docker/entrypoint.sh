#!/bin/sh
set -e

# vendor/ tidak ada di image (kode di-mount dari host). Pada boot pertama
# sebelum `composer install`, jangan crash-loop: start php-fpm apa adanya.
if [ ! -f /var/www/html/vendor/autoload.php ]; then
    echo "entrypoint.sh: vendor/ belum ada, jalankan 'docker compose exec app composer install --no-dev -o' dulu."
    exec "$@"
fi

# Symlink public/storage dibuat ulang di sini bila belum ada.
if [ ! -L /var/www/html/public/storage ]; then
    php /var/www/html/artisan storage:link --force
fi

# SENGAJA TIDAK ada auto-migrate / config:cache. Migrasi dijalankan manual
# (setelah backup): docker compose exec app php artisan migrate --force
# Cache setelah .env stabil:
#   docker compose exec app php artisan optimize

exec "$@"
