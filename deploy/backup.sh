#!/usr/bin/env bash
set -euo pipefail

# Nightly 3-2-1 backup script for JPM Marine Docker deployment.
# Suggested crontab on Ubuntu VPS (runs at 02:30 every night):
# 30 2 * * * /opt/jpm/deploy/backup.sh >> /var/log/jpm-backup.log 2>&1

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
BACKUP_ROOT="${BACKUP_ROOT:-/var/backups/jpm}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
DATE_TAG="$(date +%F_%H-%M)"

mkdir -p "$BACKUP_ROOT"
cd "$PROJECT_DIR"

if [ -f .env ]; then
  set -a
  # shellcheck disable=SC1091
  source .env
  set +a
fi

DB_NAME="${MYSQL_DATABASE:-db_jpm}"
DB_USER="${MYSQL_USER:-jpm_user}"
DB_PASS="${MYSQL_PASSWORD:?MYSQL_PASSWORD must be set in .env}"

echo "[$(date -Iseconds)] Starting MySQL dump..."
docker compose exec -T -e MYSQL_PWD="$DB_PASS" mysql \
  mysqldump --single-transaction --routines --triggers --quick -u"$DB_USER" "$DB_NAME" \
  | gzip -9 > "$BACKUP_ROOT/mysql_${DATE_TAG}.sql.gz"

echo "[$(date -Iseconds)] Archiving uploaded images & storage volumes..."
docker compose exec -T backend \
  tar -czf - -C /var/www/html public/uploads storage/app \
  > "$BACKUP_ROOT/media_${DATE_TAG}.tar.gz"

echo "[$(date -Iseconds)] Pruning local backups older than ${RETENTION_DAYS} days..."
find "$BACKUP_ROOT" -type f \( -name "mysql_*.sql.gz" -o -name "media_*.tar.gz" \) -mtime +"$RETENTION_DAYS" -delete

# Optional offsite sync (uncomment once rclone remote e.g. 'r2:' or 'gdrive:' is configured)
# if command -v rclone >/dev/null 2>&1; then
#   rclone sync "$BACKUP_ROOT" "r2:jpm-marine-backups" --transfers 4
# fi

echo "[$(date -Iseconds)] Backup completed successfully."
