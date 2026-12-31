#!/bin/sh
set -e

echo "[entrypoint] Menyiapkan direktori storage dan bootstrap/cache..."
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
    echo "[entrypoint] Menjalankan command khusus: $*"
    exec su-exec www-data "$@"
fi

# Jika DB_CONNECTION belum diset (fallback sqlite), pastikan file database ada
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f database/database.sqlite ]; then
    echo "[entrypoint] Membuat database/database.sqlite untuk fallback sementara..."
    mkdir -p database
    touch database/database.sqlite
    chown www-data:www-data database/database.sqlite
fi

# Nonaktifkan queue worker internal bila worker dipisah atau QUEUE_CONNECTION=sync
if [ "${ENABLE_QUEUE_WORKER:-true}" = "false" ] || [ "${QUEUE_CONNECTION:-sync}" = "sync" ]; then
    if [ -f /etc/supervisor/conf.d/queue-worker.conf ]; then
        echo "[entrypoint] Menonaktifkan queue worker internal (ENABLE_QUEUE_WORKER=${ENABLE_QUEUE_WORKER:-true}, QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync})."
        rm -f /etc/supervisor/conf.d/queue-worker.conf
    fi
fi

# Nonaktifkan scheduler internal bila container scheduler dipisah
if [ "${ENABLE_SCHEDULER:-true}" = "false" ]; then
    if [ -f /etc/supervisor/conf.d/scheduler.conf ]; then
        echo "[entrypoint] Menonaktifkan scheduler internal (ENABLE_SCHEDULER=${ENABLE_SCHEDULER:-true})."
        rm -f /etc/supervisor/conf.d/scheduler.conf
    fi
fi

if [ -n "${APP_KEY:-}" ]; then
    echo "[entrypoint] Membuat storage link dan cache Laravel..."
    php artisan storage:link --force || true
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

    if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
        echo "[entrypoint] Menjalankan migrasi database..."
        n=0
        until [ "$n" -ge 5 ]; do
            if php artisan migrate --force; then
                break
            fi
            n=$((n + 1))
            echo "[entrypoint] Migrasi gagal, mencoba ulang (${n}/5) dalam 3 detik..."
            sleep 3
        done
        if [ "$n" -ge 5 ]; then
            echo "[entrypoint] ERROR: Migrasi database gagal setelah 5 percobaan." >&2
            exit 1
        fi
    fi

    if [ "${RUN_SEED:-false}" = "true" ]; then
        echo "[entrypoint] Menjalankan database seeder..."
        php artisan db:seed --force
    fi
else
    echo "[entrypoint] PERINGATAN: APP_KEY belum diset. Melewati cache/migrasi Laravel." >&2
fi

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

echo "[entrypoint] Menjalankan supervisord (PHP-FPM + Nginx)..."
exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf
