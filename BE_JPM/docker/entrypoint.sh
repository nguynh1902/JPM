#!/bin/sh
set -e

cd /var/www/html

mkdir -p \
  storage/app/public \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  public/uploads \
  bootstrap/cache

chown -R www-data:www-data storage public/uploads bootstrap/cache
chmod -R ug+rwX storage public/uploads bootstrap/cache

if [ -n "${DB_HOST:-}" ]; then
  echo "[entrypoint] Waiting for MySQL at ${DB_HOST}:${DB_PORT:-3306}..."
  ATTEMPTS=0
  until php -r "\$fp = @fsockopen(getenv('DB_HOST'), (int)(getenv('DB_PORT') ?: 3306), \$errno, \$errstr, 2); if (\$fp) { fclose(\$fp); exit(0); } exit(1);" ; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge 45 ]; then
      echo "[entrypoint] MySQL is still unreachable after ${ATTEMPTS} attempts."
      exit 1
    fi
    sleep 2
  done
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan storage:link --force || php artisan storage:link || true
  php artisan migrate --force
fi

if [ "${APP_ENV:-production}" != "local" ]; then
  php artisan package:discover --ansi --no-interaction
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  chown -R www-data:www-data bootstrap/cache storage
fi

if [ "$#" -gt 0 ]; then
  case "$1" in
    php-fpm*)
      exec "$@"
      ;;
    *)
      exec su-exec www-data "$@"
      ;;
  esac
fi
