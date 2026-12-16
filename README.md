# Plataforma Virtual IESTP — Gobierno Regional San Martín

Plataforma académico-administrativa multi-institución para los 8 IESTP de San Martín (≈3 104 estudiantes, 254 docentes, 17 programas), desarrollada según el TDR *"Plataforma Virtual – IESTP" (18.03.25)*.

| Componente | Tecnología | Motivo |
|---|---|---|
| Backend web + API | PHP 8.3 · Laravel 13 | **TDR 5.1.6 exige PHP** |
| Base de datos | MariaDB 10.11 (compatible MySQL 8) | **TDR 5.1.6 exige MariaDB/MySQL** |
| App móvil (Play Store) | Flutter 3.50 (`mobile/`) | TDR 5.3 |
| UI web | Blade + Bootstrap 5.3 (assets locales, sin CDN) | CSP estricta, funciona en cualquier navegador/dispositivo (TDR 5.6) |
| PDF / Excel | dompdf · PhpSpreadsheet | Actas, boletas, fichas, constancias, REGISTRA |

## Arquitectura
- **Multi-tenant** en una sola BD: cada tabla de negocio lleva `institute_id`; scope global *fail-closed* (`App\Models\Concerns\BelongsToInstitute`) — sin tenant resuelto la consulta no devuelve filas. El supervisor PP 147 y el superadmin cambian de IESTP explícitamente.
- **RBAC** declarativo (`config/rbac.php`): permisos por módulo, 10 roles de sistema, roles personalizados por IESTP, menú generado por permisos (`config/menu.php`). Un administrador no puede otorgar permisos que no posee.
- **Trazabilidad**: `login_events` (accesos, IP, tiempo de actividad) y `audit_logs` (altas/bajas/cambios con usuario, IP, valores antes/después).
- **Archivos**: disco privado, nombres UUID, lista blanca de extensiones configurable por IESTP + validación MIME real; descarga solo vía controladores con autorización.
- **API móvil** `/api/v1` con tokens Sanctum (30 días, revocables, solo estudiantes).

## Estructura
```
app/Services        Lógica de negocio (matrícula, notas, tesorería, REGISTRA, histórico)
app/Crud            Mantenimientos declarativos (programas, planes, UD, docentes, carga, horarios…)
config/rbac.php     Permisos y roles · config/registra.php mapeo de columnas REGISTRA
deploy/             Nginx, PHP-FPM, MariaDB, Supervisor, crontab
scripts/            backup.sh · restore.sh · security-check.sh · vuln-scan.sh
mobile/             App Flutter
docs/               Trazabilidad TDR, instalación, informe de seguridad, manuales
tests/Feature       50 pruebas (flujo académico, servicios, API, seguridad, smoke por rol)
```

## Desarrollo local
```bash
composer install
cp .env.example .env   # cambiar APP_ENV=local, APP_DEBUG=true, credenciales BD
php artisan key:generate
php artisan migrate --seed     # en local/testing carga además datos demo (IESTP Rioja)
php artisan serve
php artisan test               # requiere BD iestp_test (ver phpunit.xml)
```
Usuarios demo (solo fuera de producción, contraseña `Cambiar.2026`): `superadmin@plataforma-iestp.pe`, `admin@rioja.edu.pe`, `secretaria@rioja.edu.pe`, `docente1@rioja.edu.pe`, `estudiante1@rioja.edu.pe`, `tesoreria@rioja.edu.pe`, `supervisor.pp147@dre-sanmartin.gob.pe`.

En **producción** el seeder crea solo roles, los 8 IESTP y las cuentas iniciales (administrador maestro por IESTP, supervisor PP 147, superadmin) con contraseñas aleatorias que se muestran una única vez y deben cambiarse en el primer acceso.

## Documentación
- [Matriz de trazabilidad TDR](docs/matriz-trazabilidad.md)
- [Guía de instalación y operación](docs/guia-instalacion.md)
- [Informe de pruebas de seguridad](docs/informe-seguridad.md)
- Manuales: [estudiante](docs/manual-estudiante.md) · [docente](docs/manual-docente.md) · [administrador](docs/manual-administrador.md)
