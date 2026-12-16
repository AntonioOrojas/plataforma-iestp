#!/usr/bin/env bash
# Detección activa de vulnerabilidades (TDR 5.17). Cron semanal (lunes 06:00):
#   0 6 * * 1 /var/www/plataforma-iestp/current/scripts/vuln-scan.sh https://plataforma.example.edu.pe soporte@example.pe
# 1) dependencias PHP con CVE conocidos (composer audit, base de datos de avisos de seguridad de Packagist/GitHub)
# 2) paquetes del sistema con actualizaciones de seguridad
# 3) verificación de configuración de seguridad de caja negra (scripts/security-check.sh)
set -uo pipefail
URL="${1:?URL pública}"; MAILTO="${2:-}"
APP_DIR="${APP_DIR:-/var/www/plataforma-iestp/current}"
REPORT=$(mktemp); trap 'rm -f "$REPORT"' EXIT
{
  echo "Informe de vulnerabilidades · $(hostname) · $(date -Iseconds)"
  echo; echo "## composer audit"; (cd "$APP_DIR" && composer audit --locked --no-interaction 2>&1); CA=$?
  echo; echo "## Actualizaciones de seguridad del sistema"
  apt-get -s upgrade 2>/dev/null | grep -i security | grep '^Inst' || echo "Ninguna pendiente"
  echo; echo "## Verificación de configuración"; "$APP_DIR/scripts/security-check.sh" "$URL"; SC=$?
  echo; echo "Resultado: composer_audit=$CA security_check=$SC"
} > "$REPORT" 2>&1
cat "$REPORT"
if [[ -n "$MAILTO" ]] && command -v mail >/dev/null; then
  mail -s "[IESTP] Informe semanal de vulnerabilidades $(date +%F)" "$MAILTO" < "$REPORT"
fi
