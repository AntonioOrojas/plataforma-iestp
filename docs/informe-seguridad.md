# Informe de pruebas de seguridad y auditoría por inspección (TDR 5.1.5)

| Campo | Valor |
|---|---|
| Sistema | Plataforma Virtual IESTP v1.0 (web + API + app móvil) |
| Entorno evaluado | Desarrollo/integración (PHP 8.3, MariaDB 10.11), 16/12/2026 |
| Metodología | OWASP ASVS 4.0 nivel 2 (referencia), OWASP Top 10 2021, pruebas automatizadas reproducibles + inspección de código y configuración |
| Herramientas | PHPUnit (50 pruebas, 610 aserciones), `scripts/security-check.sh` (caja negra, curl), **OWASP ZAP baseline** (escaneo dinámico), **Larastan/PHPStan nivel 5** (análisis estático), `composer audit`, `flutter analyze/test` — todos automatizados en `.github/workflows/ci.yml` |

> **Alcance y limitación**: este informe evidencia los controles implementados y su verificación automatizada. El TDR exige pruebas sobre la plataforma en operación: las secciones marcadas *[repetir en producción]* deben ejecutarse sobre el VPS final (con dominio y certificado reales) antes de la conformidad, y se recomienda que un tercero independiente valide el pentest. Todas las pruebas son reproducibles con los scripts incluidos.

## 1. Resumen
| Categoría TDR | Resultado | Hallazgos abiertos |
|---|---|---|
| Inyección SQL (SQLi) | Sin vulnerabilidades | 0 |
| Cross-Site Scripting (XSS) | Sin vulnerabilidades | 0 |
| Autenticación y gestión de sesiones | Conforme | 0 |
| Configuración del servidor | Conforme en app; 1 aviso de configuración PHP (resuelto en `deploy/`) | 0 críticos |
| Exposición de datos sensibles | Conforme | 0 |
| Phishing | Controles técnicos implementados; simulación pendiente de autorización | Ver §4 |
| Dependencias con CVE conocidos | `composer audit`: sin avisos | 0 |
| Escaneo dinámico OWASP ZAP | 0 FAIL · 61 reglas PASS · 0 alertas de riesgo Medio/Alto | 0 (ver §2.8) |
| Análisis estático (calidad de código) | Larastan nivel 5: 0 errores (207 iniciales corregidos) | 0 |

## 2. Pruebas de penetración
### 2.1 Inyección SQL
- **Control**: 100 % de consultas por Eloquent/Query Builder con parámetros enlazados (PDO prepared statements); sin SQL concatenado con entrada de usuario. Validación de tipos (`integer`, `exists` con scope de institución).
- **Pruebas**: `SecurityTest::test_sql_injection_payloads_are_inert` (payloads `' OR '1'='1`, `UNION SELECT`, `; DROP TABLE`, comentarios) en login, búsquedas y filtros: no alteran resultados, no generan error 500, tablas intactas. `security-check.sh` §7: 4 payloads en la API de autenticación → 422.
- **Resultado**: ✅ Sin hallazgos.

### 2.2 Cross-Site Scripting
- **Control**: salida escapada por defecto (Blade `{{ }}`); los 3 usos de `{!! !!}` en vistas son HTML estático o texto previamente escapado con `e()`. **Content-Security-Policy** `script-src 'self'; style-src 'self'` sin `unsafe-inline` ni `unsafe-eval` (todo JS en `public/js/app.js`; sin atributos `style=`/`on*=` en vistas, verificado por `test_views_have_no_inline_styles_or_scripts`), lo que bloquea XSS almacenado/reflejado aun si existiera un fallo de escape. Contenido de foros/actividades se muestra como texto.
- **Pruebas**: `test_xss_payload_is_escaped` (payload `<script>`, `onerror=` en nombres, foros, denuncias): se renderiza escapado.
- **Resultado**: ✅ Sin hallazgos.

### 2.3 Autenticación y sesiones
| Control | Prueba |
|---|---|
| Contraseñas bcrypt cost 12, irreversibles | `test_passwords_are_hashed_not_reversible` |
| Mensaje genérico (no revela si el correo existe) y bloqueo progresivo tras 5 fallos | `test_login_generic_error_and_lockout_after_failed_attempts` |
| Rate limiting login web/API (5/min por IP+correo) | `security-check.sh` §9: bloqueo 429 al 6.º intento |
| Regeneración de ID de sesión al iniciar sesión (anti session fixation), registro de acceso | `test_successful_login_regenerates_session_and_logs_access` |
| Sesión cifrada, HttpOnly, SameSite=Lax, Secure (prod), expiración 60 min | `security-check.sh` §3 |
| Usuario desactivado expulsado en su siguiente petición | `test_inactive_user_cannot_login_and_is_kicked` |
| Cambio obligatorio de contraseña inicial (web y app) y cierre de otras sesiones/tokens | `test_must_change_password_is_enforced`, `test_change_password_revokes_other_tokens` |
| CSRF en todos los formularios | `security-check.sh` §6 → 419 |
| Tokens API: 30 días, revocables, ámbito `student`, borrado en logout; app guarda el token en Keystore/Keychain | `ApiTest`, `mobile/test/widget_test.dart` |
- **Resultado**: ✅ Sin hallazgos.

### 2.4 Control de acceso (incluye IDOR)
- RBAC por permiso en cada ruta + políticas por recurso; aislamiento multi-institución fail-closed.
- Pruebas: `test_role_based_access_denied_for_unauthorized_modules`, `test_admin_cannot_escalate_to_superadmin_or_grant_foreign_permissions`, `test_tenant_isolation_between_institutes` (un admin de IESTP A obtiene 404 sobre recursos del IESTP B), `test_student_cannot_access_other_student_documents`, `test_teacher_cannot_grade_other_teachers_section`, `test_every_menu_entry_renders` (10 roles × menú).
- **Resultado**: ✅ Sin hallazgos.

### 2.5 Configuración del servidor *[repetir en producción]*
Resultado `scripts/security-check.sh` en integración (30 PASS · 0 FAIL · 2 WARN):
```
[PASS] Cabeceras CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy
[PASS] /.env /.git/config /composer.json /composer.lock /storage/logs/laravel.log /vendor/* no accesibles
[PASS] Páginas de error sin traza ni detalles internos (APP_DEBUG=false)
[WARN] Sin HTTPS en el entorno de integración → verificación TLS/HSTS aplica en producción
[WARN] X-Powered-By expuesto por el servidor de desarrollo → resuelto: la aplicación elimina la cabecera (header_remove) además de expose_php=Off y fastcgi_hide_header (deploy/)
```
Configuración de producción entregada: TLS 1.2/1.3 únicamente, HSTS, `server_tokens off`, solo `index.php` ejecutable, bloqueo de archivos ocultos y de respaldo, MariaDB escuchando solo en `127.0.0.1` con `local_infile=0`, funciones peligrosas de PHP deshabilitadas, `allow_url_fopen=Off`, firewall UFW (22/80/443), fail2ban, parches automáticos.

### 2.6 Exposición de datos sensibles
- Archivos en disco privado (fuera de `public/`), nombres UUID, descarga solo con autorización; validación de extensión + MIME real (`test_upload_whitelist_and_mime_validation`: un `.pdf` con contenido PHP es rechazado).
- Denuncias: código de seguimiento + token cuyo hash (SHA-256) es lo único almacenado; comparación en tiempo constante.
- `.env` con permisos 640; backups cifrados AES-256 con frase fuera del repositorio; `APP_KEY` custodiado por la entidad.
- La API devuelve solo datos del propio estudiante; no expone IDs de otros estudiantes ni campos internos.
- Repositorio institucional: acceso por nivel, consultas registradas, cabecera `X-Robots-Tag: noindex` para evitar indexación (`test_repository_access_level_and_query_log`).
- **Resultado**: ✅ Sin hallazgos.

### 2.8 Escaneo dinámico OWASP ZAP (baseline)
Ejecutado en CI en cada cambio contra la aplicación levantada con `APP_DEBUG=false` (spider + reglas pasivas, 68 reglas). El job falla ante cualquier alerta de riesgo Medio o Alto. Reporte HTML/JSON como artefacto `zap-report` (retención 90 días).

| Iteración | Medio/Alto | Hallazgos corregidos |
|---|---|---|
| 1 | 2 | CSP `style-src 'unsafe-inline'` (22 estilos inline migrados a clases/CSSOM); cabecera `X-Powered-By` y alerta derivada "PHP Version with Known Vulnerabilities" (eliminada con `header_remove`); cookie `XSRF-TOKEN` sin HttpOnly (desactivada: CSRF por token de formulario) |
| 2–3 | **0** | Se agrega `Cross-Origin-Resource-Policy: same-origin` en respuestas de la aplicación |

Alertas de riesgo Bajo/Informativo aceptadas, con justificación:
- *X-Content-Type-Options / Permissions-Policy / Cross-Origin-Resource-Policy en estáticos*: el servidor de desarrollo de PHP no aplica middleware a archivos estáticos; en producción Nginx las agrega (`deploy/nginx-iestp.conf`).
- *Cross-Origin-Embedder-Policy*: `require-corp` impediría incrustar videos de YouTube/Vimeo en el aula virtual; se compensa con CSP `frame-src` restringido y COOP/CORP same-origin.
- *Big Redirect Detected*: cuerpo HTML estándar de redirección 302 de Laravel; no contiene datos sensibles.
- *Authentication/Session Management Identified, Non-Storable Content*: informativas (identifican el login y las cookies de sesión; páginas autenticadas no cacheables por diseño).

### 2.9 Análisis estático del código (TDR 5.17: fallos de calidad del software)
Larastan (PHPStan + reglas Laravel) nivel 5 sobre `app/`, `config/`, `database/`, `routes/`. Primera ejecución: 207 hallazgos, mayoritariamente tipado incompleto de relaciones Eloquent; corregidos con genéricos en 125 relaciones, tipado de atributos calculados y de fechas, y ajustes de lógica (una condición siempre verdadera en tesorería, acceso robusto a la configuración del IESTP). Estado actual: **0 errores**, verificado en cada cambio por CI.

### 2.10 Informe de codificación de las pruebas
Las pruebas están codificadas y versionadas:
- `tests/Feature/SecurityTest.php` (15 casos), `ApiTest.php` (3), `AcademicFlowTest.php` (12), `ServicesFlowTest.php` (7), `SmokeTest.php` (13 ejecuciones, 10 roles parametrizados).
- `scripts/security-check.sh`: 30+ verificaciones de caja negra, ejecutable contra cualquier URL autorizada.
- `mobile/test/widget_test.dart`: 5 casos (credenciales inválidas, navegación, cambio de clave obligatorio, token revocado, normalización de credenciales).
- Ejecución: `php artisan test` · `scripts/security-check.sh https://<dominio>` · `cd mobile && flutter test`.

## 3. Auditoría de seguridad mediante inspección
| Aspecto | Hallazgo de inspección | Estado |
|---|---|---|
| Controles de acceso | Permisos atómicos por módulo, middleware `can:` por ruta, `Gate::before` centralizado, scopes por institución, prevención de escalamiento, roles personalizables. Supervisor PP 147 con permisos de solo lectura. | Conforme |
| Gestión de sesiones | Driver BD, cifrado, regeneración en login, invalidación en logout, expulsión por desactivación, tiempo de actividad registrado por minuto. | Conforme |
| Configuración del servidor | Plantillas `deploy/` revisadas (ver §2.5). | Conforme (validar en VPS) |
| Cifrados y protocolos | TLS 1.2/1.3 con suites modernas (Mozilla *intermediate*), HSTS, bcrypt para contraseñas, AES-256-CBC+HMAC (Laravel) para sesión, AES-256 GPG para backups, SHA-256 para tokens de seguimiento. | Conforme |
| Trazabilidad | `login_events` (login/logout/fallos, IP, agente, última actividad) y `audit_logs` (usuario, acción, entidad, antes/después, IP) consultables en Administración › Auditoría. | Conforme |
| Dependencias | `composer audit` sin avisos; CI semanal (`.github/workflows/ci.yml`) y `scripts/vuln-scan.sh` para detección continua. | Conforme |

## 4. Evaluación contra phishing
Controles técnicos implementados:
1. Mensaje permanente en el login: *"Nunca le pediremos su contraseña por correo o teléfono"*.
2. `X-Frame-Options: SAMEORIGIN` + CSP `frame-ancestors 'self'` (impide incrustar la plataforma en sitios de terceros: clickjacking / login falso enmarcado).
3. Los correos de la plataforma no contienen formularios ni solicitan credenciales; enlaces solo al dominio oficial.
4. Bloqueo por intentos fallidos y registro de IP/agente de cada acceso (el administrador ve último acceso e IP por usuario y el historial en Auditoría, lo que permite detectar uso de credenciales robadas).
5. Enlace de acceso único y oficial por IESTP (`/acceso/<codigo>`) publicado en la web institucional, para que la comunidad lo reconozca.

Requiere a la entidad *[pendiente]*:
- Configurar **SPF, DKIM y DMARC** (`p=quarantine` o superior) en el dominio del que salen los correos.
- Autorizar por escrito una **simulación de phishing** controlada (muestra de docentes/administrativos) durante la capacitación; el resultado (tasa de clics/ingreso de credenciales) se anexará a este informe.

## 5. Acciones para la conformidad
| # | Acción | Responsable |
|---|---|---|
| 1 | Ejecutar `security-check.sh` contra el dominio de producción y anexar salida (esperado: 0 FAIL, 0 WARN) | Proveedor |
| 2 | OWASP ZAP baseline automatizado en CI ✅; pendiente escaneo **activo y autenticado** sobre staging con datos de prueba | Proveedor |
| 3 | Verificar TLS en SSL Labs (objetivo: A/A+) | Proveedor |
| 4 | SPF/DKIM/DMARC y simulación de phishing autorizada | Entidad + Proveedor |
| 5 | Validación independiente del pentest (recomendado) | Entidad |
