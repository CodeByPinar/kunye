#!/usr/bin/env bash
# Künye gece yedeği: veritabanı dökümü. 14 gün saklanır.
# Geri yükleme: README > Yedekten geri dönüş.
set -euo pipefail

BACKUP_DIR=/var/backups/kunye
KEEP_DAYS=14
STAMP="$(date +%Y%m%d-%H%M%S)"
TARGET="$BACKUP_DIR/$STAMP"

umask 077
mkdir -p "$TARGET"

# --single-transaction: InnoDB için kilitsiz tutarlı döküm. --triggers: koruma kuralları da yedeklensin.
mariadb-dump --single-transaction --routines --triggers --default-character-set=utf8mb4 kunye \
  | gzip -9 > "$TARGET/kunye.sql.gz"

( cd "$TARGET" && sha256sum kunye.sql.gz > SHA256SUMS )

find "$BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -mtime +"$KEEP_DAYS" -exec rm -rf {} +
echo "Yedek alındı: $TARGET ($(du -sh "$TARGET" | cut -f1))"
