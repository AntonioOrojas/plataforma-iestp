#!/usr/bin/env bash
# Restauración desde un archivo generado por backup.sh.
# Uso: scripts/restore.sh /var/backups/iestp/daily/iestp-daily-AAAAMMDD-HHMMSS.tar[.gpg] [--files]
# Probar mensualmente en un entorno de staging (simulacro de recuperación).
set -euo pipefail
ARCHIVE="${1:?archivo requerido}"; WITH_FILES="${2:-}"
APP_DIR="${APP_DIR:-/var/www/plataforma-iestp/current}"
envval() { grep -E "^$1=" "$APP_DIR/.env" | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
WORK=$(mktemp -d); trap 'rm -rf "$WORK"' EXIT; umask 077
[[ -f "$ARCHIVE.sha256" ]] && sha256sum -c "$ARCHIVE.sha256"
if [[ "$ARCHIVE" == *.gpg ]]; then
  gpg --batch --pinentry-mode loopback --passphrase-file /etc/iestp/backup.pass -d -o "$WORK/a.tar" "$ARCHIVE"; ARCHIVE="$WORK/a.tar"
fi
tar -C "$WORK" -xf "$ARCHIVE"
DB_NAME=$(envval DB_DATABASE)
printf '[client]\nuser=%s\npassword=%s\nhost=%s\n' "$(envval DB_USERNAME)" "$(envval DB_PASSWORD)" "$(envval DB_HOST)" > "$WORK/my.cnf"
read -r -p "Se REEMPLAZARÁ la base '$DB_NAME'. Escriba RESTAURAR para continuar: " ok; [[ "$ok" == RESTAURAR ]] || exit 1
php "$APP_DIR/artisan" down --retry=60
gunzip -c "$WORK"/db-*.sql.gz | mariadb --defaults-extra-file="$WORK/my.cnf" "$DB_NAME"
if [[ "$WITH_FILES" == --files ]]; then
  tar -C "$APP_DIR/storage/app" -xzf "$WORK"/files-*.tar.gz
  chown -R www-data:www-data "$APP_DIR/storage/app/private"
fi
php "$APP_DIR/artisan" optimize:clear && php "$APP_DIR/artisan" up
echo "Restauración completada."
