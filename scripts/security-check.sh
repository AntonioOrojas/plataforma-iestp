#!/usr/bin/env bash
# Verificación de seguridad de caja negra (complementa tests/Feature/SecurityTest.php).
# Uso: scripts/security-check.sh https://plataforma.dominio.pe [correo_estudiante_prueba]
# Ejecutar SOLO contra entornos propios (staging/producción del contratante) con autorización.
set -uo pipefail
BASE="${1:?URL base requerida}"; BASE="${BASE%/}"
PROBE_EMAIL="${2:-noexiste@ejemplo.invalid}"
PASS=0; FAIL=0; WARN=0
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT
ok()   { echo "[PASS] $*"; PASS=$((PASS+1)); }
ko()   { echo "[FAIL] $*"; FAIL=$((FAIL+1)); }
warn() { echo "[WARN] $*"; WARN=$((WARN+1)); }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

echo "== Plataforma IESTP · verificación de seguridad · $(date -Iseconds) · $BASE"

# 1. Transporte
if [[ "$BASE" == https://* ]]; then
  http_url="http://${BASE#https://}"
  c=$(code -I "$http_url/login"); [[ "$c" =~ ^30[178]$ ]] && ok "HTTP redirige a HTTPS ($c)" || ko "HTTP no redirige a HTTPS ($c)"
  curl -sI "$BASE/login" | grep -qi '^strict-transport-security' && ok "HSTS presente" || ko "HSTS ausente"
  for v in tls1 tls1.1; do
    curl -s -o /dev/null --max-time 10 --"$v" --tls-max "${v#tls}" "$BASE/login" 2>/dev/null && ko "Acepta TLS ${v#tls}" || ok "Rechaza TLS ${v#tls}"
  done
else
  warn "Objetivo sin HTTPS: pruebas de TLS/HSTS omitidas (válido solo en desarrollo)"
fi

# 2. Cabeceras de seguridad
curl -s -D "$TMP/h" -o "$TMP/b" "$BASE/login" >/dev/null
for h in content-security-policy x-frame-options x-content-type-options referrer-policy permissions-policy; do
  grep -qi "^$h:" "$TMP/h" && ok "Cabecera $h" || ko "Falta cabecera $h"
done
grep -qi '^x-powered-by' "$TMP/h" && warn "X-Powered-By expone versión (expose_php=Off en php.ini)" || ok "Sin X-Powered-By"
grep -i '^server:' "$TMP/h" | grep -qiE '[0-9]+\.[0-9]+' && warn "Cabecera Server expone versión (server_tokens off)" || ok "Server sin versión"

# 3. Cookies de sesión
grep -i '^set-cookie' "$TMP/h" | grep -i session | grep -qi httponly && ok "Cookie de sesión HttpOnly" || ko "Cookie de sesión sin HttpOnly"
grep -i '^set-cookie' "$TMP/h" | grep -i session | grep -qi 'samesite=lax\|samesite=strict' && ok "Cookie de sesión SameSite" || ko "Cookie sin SameSite"
if [[ "$BASE" == https://* ]]; then
  grep -i '^set-cookie' "$TMP/h" | grep -i session | grep -qi secure && ok "Cookie Secure" || ko "Cookie sin Secure (SESSION_SECURE_COOKIE=true)"
fi

# 4. Archivos sensibles / mala configuración
for p in /.env /.git/config /composer.json /composer.lock /storage/logs/laravel.log /vendor/autoload.php /phpinfo.php /database/database.sqlite /server.php /artisan; do
  c=$(code "$BASE$p"); [[ "$c" != 200 ]] && ok "No expuesto $p ($c)" || ko "Accesible $p ($c)"
done
c=$(code "$BASE/storage/"); [[ "$c" != 200 ]] && ok "Sin listado de directorios /storage ($c)" || ko "Listado de directorio /storage"

# 5. Modo debug / fuga de información
curl -s "$BASE/ruta-inexistente-$(date +%s)" -o "$TMP/404"
grep -qiE 'stack trace|whoops|vendor/laravel|SQLSTATE' "$TMP/404" && ko "Página de error expone detalles (APP_DEBUG=true)" || ok "Errores sin detalles internos"

# 6. CSRF
c=$(code -X POST -d "email=$PROBE_EMAIL&password=x" "$BASE/login"); [[ "$c" == 419 ]] && ok "Login sin token CSRF rechazado (419)" || ko "Login sin CSRF devolvió $c"

# 7. Inyección SQL / XSS en API de autenticación
for payload in "' OR '1'='1" "admin'--" "\" OR 1=1 #" "1; DROP TABLE users"; do
  c=$(code -X POST -H 'Accept: application/json' -H 'Content-Type: application/json' \
      --data "$(printf '{"email":"%s","password":"%s","device_name":"sec"}' "${payload//\"/\\\"}" "${payload//\"/\\\"}")" "$BASE/api/v1/auth/login")
  [[ "$c" == 422 || "$c" == 429 ]] && ok "SQLi rechazada en API login ($c): $payload" || ko "Respuesta inesperada $c a SQLi: $payload"
done
c=$(code -H 'Accept: application/json' "$BASE/api/v1/grades?enrollment=1%20OR%201=1"); [[ "$c" == 401 ]] && ok "API protegida sin token (401)" || ko "API sin token devolvió $c"
c=$(code -H 'Accept: application/json' -H 'Authorization: Bearer 1|tokenfalso' "$BASE/api/v1/me"); [[ "$c" == 401 ]] && ok "Token falso rechazado (401)" || ko "Token falso devolvió $c"

# 8. Control de acceso
c=$(code "$BASE/inicio"); [[ "$c" == 302 ]] && ok "Panel requiere autenticación (302 a login)" || ko "Panel sin autenticación devolvió $c"
c=$(code "$BASE/usuarios"); [[ "$c" == 302 ]] && ok "Administración requiere autenticación ($c)" || ko "Administración devolvió $c"

# 9. Fuerza bruta (rate limiting)
last=0
for i in $(seq 1 12); do
  last=$(code -X POST -H 'Accept: application/json' -H 'Content-Type: application/json' \
      --data "{\"email\":\"$PROBE_EMAIL\",\"password\":\"Incorrecta$i\",\"device_name\":\"sec\"}" "$BASE/api/v1/auth/login")
  [[ "$last" == 429 || "$last" == 423 ]] && break
done
[[ "$last" == 429 || "$last" == 423 ]] && ok "Fuerza bruta bloqueada tras $i intentos ($last)" || ko "Sin limitación tras 12 intentos ($last)"

echo "== Resultado: $PASS PASS · $FAIL FAIL · $WARN WARN"
[[ $FAIL -eq 0 ]]
