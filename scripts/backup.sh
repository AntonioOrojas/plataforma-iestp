#!/usr/bin/env bash
# Backup diario (TDR 5.13 / 5.17) y semanal (TDR 5.1.5) de BD + archivos privados.
# Cron (root):  15 2 * * * /var/www/plataforma-iestp/current/scripts/backup.sh >> /var/log/iestp-backup.log 2>&1
# Retención: 14 diarios, 8 semanales (domingo), 12 mensuales (día 1). Copia externa opcional vía rclone.
# Cifrado opcional con GPG simétrico si existe /etc/iestp/backup.pass (chmod 600).
set -euo pipefail
umask 077

APP_DIR="${APP_DIR:-/var/www/plataforma-iestp/current}"
DEST="${BACKUP_DIR:-/var/backups/iestp}"
KEEP_DAILY="${KEEP_DAILY:-14}"; KEEP_WEEKLY="${KEEP_WEEKLY:-8}"; KEEP_MONTHLY="${KEEP_MONTHLY:-12}"
PASSFILE=/etc/iestp/backup.pass
envval() { grep -E "^$1=" "$APP_DIR/.env" | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

DB_NAME=$(envval DB_DATABASE); DB_USER=$(envval DB_USERNAME); DB_PASS=$(envval DB_PASSWORD); DB_HOST=$(envval DB_HOST)
REMOTE="${BACKUP_RCLONE_REMOTE:-$(envval BACKUP_RCLONE_REMOTE || true)}"
STAMP=$(date +%Y%m%d-%H%M%S)
TYPE=daily; [[ $(date +%u) == 7 ]] && TYPE=weekly; [[ $(date +%d) == 01 ]] && TYPE=monthly
OUT="$DEST/$TYPE"; mkdir -p "$OUT"
WORK=$(mktemp -d); trap 'rm -rf "$WORK"' EXIT

# Credenciales por archivo temporal (no visibles en `ps`)
printf '[client]\nuser=%s\npassword=%s\nhost=%s\n' "$DB_USER" "$DB_PASS" "${DB_HOST:-127.0.0.1}" > "$WORK/my.cnf"

echo "$(date -Iseconds) inicio backup $TYPE"
mariadb-dump --defaults-extra-file="$WORK/my.cnf" --single-transaction --quick --routines --triggers --events \
  --default-character-set=utf8mb4 "$DB_NAME" | gzip -9 > "$WORK/db-$DB_NAME-$STAMP.sql.gz"
tar -C "$APP_DIR/storage/app" -czf "$WORK/files-$STAMP.tar.gz" private
cp "$APP_DIR/.env" "$WORK/env-$STAMP"   # necesario para descifrar sesiones/campos cifrados con APP_KEY

ARCHIVE="$OUT/iestp-$TYPE-$STAMP.tar"
tar -C "$WORK" -cf "$ARCHIVE" "db-$DB_NAME-$STAMP.sql.gz" "files-$STAMP.tar.gz" "env-$STAMP"
if [[ -r "$PASSFILE" ]]; then
  gpg --batch --yes --pinentry-mode loopback --passphrase-file "$PASSFILE" --symmetric --cipher-algo AES256 -o "$ARCHIVE.gpg" "$ARCHIVE"
  rm -f "$ARCHIVE"; ARCHIVE="$ARCHIVE.gpg"
else
  echo "AVISO: backup sin cifrar (crear $PASSFILE para cifrado AES-256)"
fi
sha256sum "$ARCHIVE" > "$ARCHIVE.sha256"

# Verificación de integridad del dump
if [[ "$ARCHIVE" != *.gpg ]]; then
  tar -xOf "$ARCHIVE" "db-$DB_NAME-$STAMP.sql.gz" | gzip -t
fi

# Retención
prune() { { ls -1t "$DEST/$1"/iestp-* 2>/dev/null | grep -v "\.sha256$" | tail -n +$(($2 + 1)) || true; } | while read -r f; do rm -f "$f" "$f.sha256"; done; }
prune daily "$KEEP_DAILY"; prune weekly "$KEEP_WEEKLY"; prune monthly "$KEEP_MONTHLY"

# Copia fuera del VPS (regla 3-2-1)
if [[ -n "$REMOTE" ]] && command -v rclone >/dev/null; then
  rclone copy "$OUT" "$REMOTE/$TYPE" --include "iestp-$TYPE-$STAMP.*" && echo "copia externa OK: $REMOTE/$TYPE"
else
  echo "AVISO: sin copia externa configurada (BACKUP_RCLONE_REMOTE)"
fi
echo "$(date -Iseconds) fin backup: $ARCHIVE ($(du -h "$ARCHIVE" | cut -f1))"
