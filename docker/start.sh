#!/bin/sh
# Starts the demo. The free host has no lasting disk, so each start builds a fresh SQLite
# database with the demo data (omar@example.com / password).
set -e

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    php artisan migrate --force
    php artisan db:seed --force
else
    php artisan migrate --force
fi

php artisan invoices:mark-overdue
php artisan optimize

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}" --no-reload
