#!/bin/sh
set -e

cd /var/www/html

if [ -z "$APP_KEY" ]; then
  echo "[entrypoint] APP_KEY is not set - every request would fail cookie encryption." >&2
  echo "[entrypoint] Generate one: php artisan key:generate --show, then set APP_KEY in .env" >&2
  exit 1
fi

# writable paths (the /data volume is shared with the Python service)
mkdir -p /data/media /data/uploads \
         storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data /data storage bootstrap/cache 2>/dev/null || true

# wait briefly for PostgreSQL, then run schema + idempotent seed
# (admin account, media library rows, content defaults)
for i in 1 2 3 4 5 6 7 8 9 10; do
  if php artisan migrate --force; then
    break
  fi
  echo "[entrypoint] migrate failed, retrying in 2s ($i/10)"
  sleep 2
done
php artisan db:seed --force || echo "[entrypoint] seed failed"
php artisan config:clear >/dev/null 2>&1 || true

# warm the Blade cache so the first visitor does not pay for it
php artisan view:cache >/dev/null 2>&1 || true

exec apache2-foreground
