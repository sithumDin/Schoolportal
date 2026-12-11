#!/usr/bin/env bash
# Daily backup: database + uploaded files + .env, kept for 30 days.
#   BACKUP_DIR       where to keep backups        (default /var/backups/school)
#   BACKUP_COPY_DIR  second place, e.g. a USB disk (optional)
set -euo pipefail
umask 077   # backups contain students' personal data

APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/school}"
KEEP_DAYS=30

setting() { grep -E "^$1=" "$APP_DIR/.env" | head -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

STAMP="$(date +%Y-%m-%d_%H%M)"
mkdir -p "$BACKUP_DIR"

# The password goes through a private temporary file, not the command line.
CNF="$(mktemp)"
trap 'rm -f "$CNF"' EXIT
cat > "$CNF" <<CNF_END
[client]
host=$(setting DB_HOST)
port=$(setting DB_PORT)
user=$(setting DB_USERNAME)
password="$(setting DB_PASSWORD)"
CNF_END

# MySQL (not MariaDB) must be told to leave replication IDs out, or a restore can fail.
GTID=""
case "$(mysqldump --help)" in *set-gtid-purged*) GTID="--set-gtid-purged=OFF" ;; esac

mysqldump --defaults-extra-file="$CNF" --single-transaction --no-tablespaces --default-character-set=utf8mb4 $GTID \
    "$(setting DB_DATABASE)" | gzip > "$BACKUP_DIR/db_$STAMP.sql.gz.partial"
mv "$BACKUP_DIR/db_$STAMP.sql.gz.partial" "$BACKUP_DIR/db_$STAMP.sql.gz"

tar -czf "$BACKUP_DIR/files_$STAMP.tar.gz" -C "$APP_DIR" .env storage/app

find "$BACKUP_DIR" -type f \( -name 'db_*' -o -name 'files_*' \) -mtime +"$KEEP_DAYS" -delete

if [ -n "${BACKUP_COPY_DIR:-}" ]; then
    if [ -d "$BACKUP_COPY_DIR" ]; then
        cp "$BACKUP_DIR/db_$STAMP.sql.gz" "$BACKUP_DIR/files_$STAMP.tar.gz" "$BACKUP_COPY_DIR/"
        find "$BACKUP_COPY_DIR" -type f \( -name 'db_*' -o -name 'files_*' \) -mtime +"$KEEP_DAYS" -delete
    else
        echo "WARNING: second backup place $BACKUP_COPY_DIR is not available" >&2
        exit 1
    fi
fi

echo "Backup done: $BACKUP_DIR/db_$STAMP.sql.gz"
