# Matriz de trazabilidad TDR → implementación

Estado: **✅ implementado y probado** · **🟡 implementado, requiere validación/insumo de la entidad** · **📋 obligación de servicio (no software)**

## 5.1 Requerimientos técnicos
| Ítem | Requisito | Estado | Implementación | Evidencia |
|---|---|---|---|---|
| 5.1.1 / 5.1.4 | VPS Linux ≥3 GB RAM, 2 cores, 75 GB SSD, 1 año | 📋 | Configs dimensionadas para 3 GB: `deploy/php-fpm-iestp.conf`, `deploy/mariadb-iestp.cnf` | Guía de instalación §1 |
| 5.1.2 | Configuración del servidor web, DBMS y lenguaje | ✅ | Nginx + PHP-FPM 8.3 + MariaDB 10.11, `deploy/` | Guía §2–5 |
| 5.1.3 | Migración del histórico académico | 🟡 | Importación REGISTRA (estudiantes+matrículas) y **migración de notas históricas** (`RegistraService::importHistory`, crea periodos cerrados, idempotente, modo simulación) | `test_registra_import_dry_run_and_commit`, `test_history_migration_creates_closed_period_and_record`. Requiere archivos fuente de cada IESTP |
| 5.1.5 | Control de acceso por tipo de usuario | ✅ | RBAC, 10 roles (`config/rbac.php`) | `test_role_based_access_denied_for_unauthorized_modules`, `test_every_menu_entry_renders` |
| 5.1.5 | Backups semanales | ✅ | `scripts/backup.sh` (diario/semanal/mensual, retención, cifrado AES-256, copia externa rclone, sha256) | Ejecutado en desarrollo; restauración con `scripts/restore.sh` |
| 5.1.5 / 5.17 | SSL / HTTPS | ✅ | Nginx TLS 1.2/1.3, Let's Encrypt, redirección 80→443, HSTS, `URL::forceScheme('https')`, cookies Secure | `security-check.sh` §1 |
| 5.1.5 | Limitar formatos de archivo | ✅ | Configuración IESTP › extensiones permitidas + tamaño máx.; validación MIME real (`FileUploadService`) | `test_upload_whitelist_and_mime_validation` |
| 5.1.5 | Menú personalizado por rol / escalado de privilegios | ✅ | `config/menu.php` filtrado por permiso; prevención de escalamiento | `test_admin_cannot_escalate_to_superadmin_or_grant_foreign_permissions` |
| 5.1.5 | Pruebas de seguridad (pentest + auditoría) INDISPENSABLE | 🟡 | `docs/informe-seguridad.md`, `tests/Feature/SecurityTest.php`, `scripts/security-check.sh` | Debe repetirse sobre el VPS de producción con certificado real (ver informe §5) |
| 5.1.5 | Creación de más roles | ✅ | Administración › Roles y permisos | `test_admin_cannot_escalate…` (crea rol personalizado) |
| 5.1.5 / 5.17 | Encriptación de contraseñas | ✅ | bcrypt (cost 12), irreversible; política ≥10 caracteres, mayúsc/minúsc/números, verificación contra filtraciones (HIBP k-anonymity) en producción | `test_passwords_are_hashed_not_reversible` |
| 5.1.5 | Canal de comunicación y soporte | ✅ | Módulo Soporte (consultas, incidencias, reclamos, con hilo de mensajes) | `test_support_ticket_channel` |
| 5.1.6 | PHP + MariaDB/MySQL | ✅ | Laravel 13 / MariaDB 10.11 | — |
| 5.1.7 | Compatibilidad con reportes REGISTRA | 🟡 | Importación con mapeo configurable (`config/registra.php`), exportación nómina de matrícula y notas en .xlsx | Validar encabezados con una exportación real de REGISTRA de cada IESTP |
| 5.1.8 | Link para la web de cada IESTP | ✅ | `https://<dominio>/acceso/<codigo>` (mostrado en Configuración IESTP) | `test_institute_access_link` |
| 5.1.9 / 5.14 | Manuales estudiante, docente, administrador | ✅ | `docs/manual-*.md` | — |
| 5.1.10 | Soportar procesos y número de usuarios | ✅ | Índices por `institute_id`, paginación, colas; 3 104 estudiantes ≈ <50 sesiones concurrentes típicas | Guía §8 (capacidad) |

## 5.2 Funcionalidades
| Ítem | Requisito | Estado | Ubicación en la plataforma | Evidencia |
|---|---|---|---|---|
| 5.2.1 | Inscripciones, traslados, reingresos | ✅ | Admisión | `test_admission_admit…`, `test_reentry_requires_previous_student` |
| 5.2.1 | Generación de código del estudiante | ✅ | Formato configurable `{INST}{YEAR}{PROG}{SEQ}`, secuencia con bloqueo | `test_admission_admit_generates_student_code_and_account` |
| 5.2.1 | Consultas y reportes | ✅ | Admisión › Reporte (pantalla + Excel) | smoke |
| 5.2.2 | Matrícula individual y en bloque | ✅ | Matrículas › Nueva / En bloque | `test_enrollment_rules…` |
| 5.2.2 | Importar data de REGISTRA | 🟡 | Importar REGISTRA | ver 5.1.7 |
| 5.2.2 | Ficha de matrícula imprimible | ✅ | Matrícula › Ficha PDF | `test_detail_pages_and_pdfs_render` |
| 5.2.2 | Enrolamiento de UD por estudiante y por grupo; grupos de matrícula | ✅ | Matrícula › Agregar UD; Grupos › Generar secciones | `test_enrollment_rules…` |
| 5.2.2 | Retiros parciales, totales y por reglamento | ✅ | Matrícula › Retiro | `test_withdrawal_partial_and_total` |
| 5.2.2 | Consulta de evaluaciones, asistencias, récord, avance curricular | ✅ | Estudiante › ficha / portal | smoke |
| 5.2.3.1–2 | Registro de docentes y correo institucional | ✅ | Docentes (crea cuenta con correo institucional) | smoke |
| 5.2.3.3 | Plan de estudios, módulos, UD, reporte | ✅ | Académico | smoke |
| 5.2.3.4 | Carga académica, horarios (con detección de cruces), enrolamiento, sistemas de evaluación | ✅ | Carga académica / Horarios | `test_grading_weighted_average…` |
| 5.2.3.5 | Orden de mérito, apertura/cierre de periodo, actas oficiales y auxiliares, boleta de notas | ✅ | Actas y reportes; Periodos | `test_period_close_blocks_when_sections_open`, PDFs en smoke |
| 5.2.4 | Docente: carga, lista, asistencia (A/T/J/F), evaluación por indicadores | ✅ | Mi carga académica | `test_attendance_and_justification_flow`, `test_teacher_cannot_grade_other_teachers_section` |
| 5.2.4 / 5.2.9 | Aula virtual: recursos multimedia, estructura modular, foros, tareas, exámenes, cuestionarios, reportes, avance docente, seguimiento del estudiante | ✅ | Aula virtual / Seguimiento aula virtual | `test_quiz_autograde_syncs_to_indicator` |
| 5.2.5 | Cronograma de pagos, deudas, estado de cuenta, emitir/anular, reportes diarios/semanales/por ítem | ✅ | Tesorería | `test_treasury_issue_and_void_restore_balances` |
| 5.2.6 | Denuncias (formulario, constancia, seguimiento) | ✅ | Público › Denuncias; Bienestar › Denuncias | `test_public_complaint_constancia_and_tracking` |
| 5.2.6 | Justificación de inasistencias (docente/administrativo) | ✅ | Justificaciones | `test_attendance_and_justification_flow` |
| 5.2.7 | Bolsa laboral completa | ✅ | Empresas, Ofertas, CV, Postulaciones | `test_job_board_cv_apply_and_tracking` |
| 5.2.8 | Repositorio: links, reporte de consultas, control por nivel | ✅ | Repositorio institucional | `test_repository_access_level_and_query_log` |
| 5.2.10 | Mesa de partes virtual (FUT, cartas), derivación, seguimiento | ✅ | Público › Mesa de partes; Mesa de partes | `test_procedure_submission_derivation_and_attention` |

## 5.3 App móvil (Play Store)
| Ítem | Estado | Implementación | Evidencia |
|---|---|---|---|
| 5.3.1 Inicio de sesión | ✅ | `mobile/lib/screens/login_screen.dart` + cambio obligatorio de clave inicial | `mobile/test/widget_test.dart`, `ApiTest` |
| 5.3.2–5.3.6 Matrículas, UD, notas, pagos/deudas, calendario | ✅ | Pantallas en `mobile/lib/screens/`, API `/api/v1` | idem |
| Publicación en Play Store | 📋 | Requiere cuenta de desarrollador de la entidad y keystore (ver `mobile/README.md`) | — |

## 5.4 – 5.17 Obligaciones del servicio
| Ítem | Estado | Cómo se cubre |
|---|---|---|
| 5.4 Administrador maestro por IESTP | ✅ | Seeder de producción crea `admin@<iestp>` con rol *Administrador maestro* |
| 5.5 Usuario supervisor PP 147 | ✅ | Rol `supervisor-pp147`: panel consolidado de los 8 IESTP, solo lectura | 
| 5.6 Multi-dispositivo y navegadores | ✅ | UI responsive Bootstrap 5, app móvil |
| 5.7 / 5.8 Usuarios iniciales | ✅ | Seeder + importación REGISTRA + creación masiva de cuentas |
| 5.9–5.11 Capacitaciones | 📋 | Manuales como material base |
| 5.12 / 5.15 Soporte 24x7 un año | 📋 | Módulo de soporte + SLA a definir en el plan de trabajo |
| 5.13 / 5.17 Backups diarios | ✅ | `scripts/backup.sh` en cron 02:15 |
| 5.17 Control de accesos, tiempo de actividad, trazabilidad | ✅ | Auditoría (accesos + acciones) | `test_actions_are_audited`, `test_successful_login…` |
| 5.17 Altas/bajas/modificaciones de perfiles y credenciales | ✅ | Usuarios, Roles, restablecimiento de contraseña |
| 5.17 Detección activa de vulnerabilidades y fallos de calidad | ✅ | `.github/workflows/ci.yml` en cada cambio y semanal: composer audit, Larastan nivel 5, OWASP ZAP baseline, pruebas; `scripts/vuln-scan.sh` (cron semanal en el servidor, con correo) |
| 5.17 Evitar fuga de información de la biblioteca virtual | ✅ | Niveles de acceso por rol, enlaces servidos vía redirección autenticada con registro de consulta, archivos privados no indexables (`X-Robots-Tag`) |

## Pendientes que dependen de la entidad
1. Exportaciones reales de REGISTRA de cada IESTP para fijar el mapeo de columnas (5.1.7).
2. Archivos del histórico académico de cada IESTP (5.1.3).
3. Dominio, VPS y cuenta de Google Play a nombre de la entidad.
4. Servidor SMTP institucional (constancias por correo).
5. Pentest de producción ejecutado/validado sobre el entorno final y simulación de phishing autorizada (informe de seguridad §5).
