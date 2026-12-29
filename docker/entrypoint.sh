#!/bin/sh
set -e

mkdir -p \
    storage/app/private/dokumen_sk \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Jika container dijalankan dengan command khusus (mis. queue worker di docker-compose)
if [ "$#" -gt 0 ]; then
    exec "$@"
fi

# Nonaktifkan queue worker internal bila worker dijalankan di container terpisah
if [ "${ENABLE_QUEUE_WORKER:-true}" = "false" ] && [ -f /etc/supervisor/conf.d/queue-worker.conf ]; then
    rm -f /etc/supervisor/conf.d/queue-worker.conf
fi

if [ -n "${APP_KEY:-}" ]; then
    su -s /bin/sh www-data -c "php artisan storage:link --force || true"
    su -s /bin/sh www-data -c "php artisan config:cache"
    su -s /bin/sh www-data -c "php artisan route:cache"
    su -s /bin/sh www-data -c "php artisan view:cache"

    if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
        su -s /bin/sh www-data -c "php artisan migrate --force"
    fi

    if [ "${RUN_SEED:-false}" = "true" ]; then
        su -s /bin/sh www-data -c "php artisan db:seed --force"
    fi
fi

exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf
