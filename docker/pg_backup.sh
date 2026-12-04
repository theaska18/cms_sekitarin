#!/bin/sh
set -eu
mkdir -p /backup/pg
RETENTION="${BACKUP_RETENTION:-30}"
while true; do
    ts=$(date -u +%Y%m%d-%H%M%S)
    pg_dump -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" \
        --format=custom --no-owner --no-privileges \
        --file="/backup/pg/sekitarin-$ts.dump"
    find /backup/pg -type f -name 'sekitarin-*.dump' -mtime +"$RETENTION" -delete
    sleep 86400
done
