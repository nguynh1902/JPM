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

case "$*" in
  *key:generate*)
    exec su-exec www-data "$@"
    ;;
esac

if [ -z "${APP_KEY:-}" ]; then
  echo "[entrypoint] ERROR: APP_KEY is empty in BE_JPM/.env."
  echo "[entrypoint] Run: docker compose run --rm backend php artisan key:generate --show"
  echo "[entrypoint] Then paste APP_KEY=base64:... into BE_JPM/.env and start again."
  exit 1
fi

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

if [ -n "${REDIS_HOST:-}" ] && { [ "${CACHE_STORE:-}" = "redis" ] || [ "${QUEUE_CONNECTION:-}" = "redis" ] || [ "${SESSION_DRIVER:-}" = "redis" ]; }; then
  echo "[entrypoint] Waiting for Redis at ${REDIS_HOST}:${REDIS_PORT:-6379}..."
  ATTEMPTS=0
  until php -r "\$fp = @fsockopen(getenv('REDIS_HOST'), (int)(getenv('REDIS_PORT') ?: 6379), \$errno, \$errstr, 2); if (\$fp) { fclose(\$fp); exit(0); } exit(1);" ; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge 30 ]; then
      echo "[entrypoint] Redis is still unreachable after ${ATTEMPTS} attempts."
      exit 1
    fi
    sleep 2
  done
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan storage:link --force || php artisan storage:link || true
  php artisan migrate --force
  if [ "${AUTO_SEED:-false}" = "true" ]; then
    php artisan db:seed --force
  fi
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
