#!/bin/sh
set -e

PORT_TO_USE="${PORT:-80}"
LISTEN_DIRECTIVES="listen 80;"

if [ "$PORT_TO_USE" != "80" ]; then
    LISTEN_DIRECTIVES="${LISTEN_DIRECTIVES} listen ${PORT_TO_USE};"
fi

if [ "$PORT_TO_USE" != "8080" ]; then
    LISTEN_DIRECTIVES="${LISTEN_DIRECTIVES} listen 8080;"
fi

sed -i "s/listen 80;/${LISTEN_DIRECTIVES}/g" /etc/nginx/http.d/default.conf
echo "Nginx configured (PORT=${PORT_TO_USE}): ${LISTEN_DIRECTIVES}"
nginx -t

rm -rf /var/www/html/public/storage
php artisan storage:link || true

php artisan config:clear || true
php artisan route:cache || true
php artisan view:cache || true

# Retry migrations briefly while DB container initializes
i=0
until php artisan migrate --force; do
    i=$((i + 1))
    if [ "$i" -ge 10 ]; then
        echo "Database migration failed after retries."
        exit 1
    fi
    echo "Waiting for database... ($i/10)"
    sleep 3
done

php-fpm -D
exec nginx -g "daemon off;"
