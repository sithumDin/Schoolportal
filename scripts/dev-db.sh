#!/usr/bin/env bash
# Private MySQL for local development only (port 3307, data in storage/devdb).
# It never touches any other MySQL server on this machine.
#   scripts/dev-db.sh start | stop
set -euo pipefail
cd "$(dirname "$0")/.."
DIR="$PWD/storage/devdb"
SOCK="$DIR/mysql.sock"

case "${1:-start}" in
  start)
    if mysqladmin --socket="$SOCK" -uroot ping >/dev/null 2>&1; then echo "Dev MySQL already running."; exit 0; fi
    mkdir -p "$DIR"
    [ -d "$DIR/data" ] || mysqld --no-defaults --initialize-insecure --datadir="$DIR/data" --log-error="$DIR/error.log"
    nohup mysqld --no-defaults --datadir="$DIR/data" --socket="$SOCK" --port=3307 --bind-address=127.0.0.1 \
      --mysqlx=OFF --log-error="$DIR/error.log" --pid-file="$DIR/mysql.pid" >/dev/null 2>&1 &
    for _ in $(seq 1 60); do
      mysqladmin --socket="$SOCK" -uroot ping >/dev/null 2>&1 && break
      sleep 1
    done
    mysql --socket="$SOCK" -uroot <<'SQL'
CREATE DATABASE IF NOT EXISTS school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS school_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL
    echo "Dev MySQL running on 127.0.0.1:3307 (user root, no password)."
    ;;
  stop)
    mysqladmin --socket="$SOCK" -uroot shutdown && echo "Stopped."
    ;;
  *) echo "usage: $0 start|stop"; exit 1 ;;
esac
