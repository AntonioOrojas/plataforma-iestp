# Manual del administrador — Plataforma Virtual IESTP

Perfiles cubiertos: **Administrador maestro del IESTP** (TDR 5.4), **Secretario académico**, **Tesorería**, **Bienestar**, **Mesa de partes**, **Biblioteca** y **Supervisor PP 147** (TDR 5.5). Cada perfil ve solo las opciones de su menú.

## 1. Puesta en marcha (orden recomendado)
1. **Configuración IESTP**: datos institucionales, código modular, formatos de archivo permitidos y tamaño máximo, nota mínima aprobatoria, formato del código de estudiante, serie de recibos, % máximo de inasistencias. Copie el **enlace de acceso** y envíelo al encargado de la web del instituto (TDR 5.1.8).
2. **Usuarios y roles**: cree las cuentas del personal y asigne roles (ver §2).
3. **Programas de estudio → Planes de estudio → Módulos → Unidades didácticas** (créditos, horas, semestre, prerrequisito).
4. **Docentes** (DNI, correo institucional → se crea su cuenta automáticamente).
5. **Periodos académicos** y **Eventos del calendario**.
6. **Importar REGISTRA** (estudiantes y matrículas) y **Migración de histórico** (notas de periodos anteriores). Use siempre primero *Solo validar*.
7. **Grupos de matrícula → Generar secciones → Carga académica** (asignar docente) **→ Horarios** (el sistema detecta cruces de aula/docente).
8. **Tesorería**: conceptos de pago y cronograma; *Generar deudas* para el periodo.

## 2. Usuarios, roles y seguridad
- **Usuarios**: alta, edición, desactivación (baja inmediata: la sesión activa se cierra), **restablecer contraseña** (genera clave temporal y obliga a cambiarla), ver último acceso e IP.
- **Roles y permisos**: los roles de sistema no se editan; cree **roles propios** combinando permisos por módulo. No puede otorgar permisos que usted no tiene.
- **Auditoría**: accesos (exitosos, fallidos, bloqueos, IP, dispositivo, tiempo de actividad) y acciones (quién creó/modificó/eliminó qué, con valores anteriores y nuevos). Filtre por usuario, fecha o módulo.
- Buenas prácticas: una cuenta por persona (nunca compartir), desactivar cuentas del personal que cesa el mismo día, revisar Auditoría semanalmente.

## 3. Admisión y matrícula
- **Admisión**: registre postulantes (ordinario, traslado externo/interno, reingreso). *Admitir* genera el código de estudiante y su cuenta (clave inicial = DNI). Reporte de admisión (por programa y modalidad, exportable a Excel).
- **Matrículas**: individual (seleccione estudiante y grupo) o **en bloque** (todo un grupo). Se valida periodo abierto, programa, duplicados, prerrequisitos y vacantes. Desde la matrícula: agregar/retirar UD, **retiro parcial, total o por reglamento** (con motivo), **ficha de matrícula** PDF.
- **Exportar REGISTRA**: nómina de matrícula y notas por periodo en Excel (Matrículas › Reportes).

## 4. Académico
- **Actas y reportes**: acta oficial de promedios por UD, acta auxiliar, boleta de notas, récord académico, **orden de mérito** (por programa/semestre), estadísticas de aprobados/desaprobados.
- **Rectificación de notas**: en Actas y reportes, *Reabrir* una UD con notas cerradas (motivo obligatorio, auditado; no disponible si el periodo está cerrado).
- **Periodos**: *Abrir* habilita matrícula y registro; *Cerrar* exige que todas las UD tengan notas cerradas y bloquea modificaciones.
- **Seguimiento aula virtual**: avance curricular por docente, actividad de estudiantes por UD.

## 5. Tesorería
- **Caja y deudas**: busque al estudiante, vea su estado de cuenta, **emita** el recibo (aplica el pago a las deudas seleccionadas o a un concepto libre) e imprímalo. **Anular** exige motivo y restaura los saldos.
- **Reportes**: diario, semanal, por rango, por concepto (ítem), deudores; en pantalla y exportable a Excel.

## 6. Seguimiento al estudiante y servicios
- **Denuncias** (Bienestar): bandeja de denuncias, asignación, registro de seguimiento y cierre; el denunciante ve el avance con su código y clave.
- **Justificaciones**: registrar/aprobar justificaciones de inasistencia.
- **Bolsa laboral**: empresas, ofertas (vigencia, requisitos), postulaciones con cambio de estado (postulado, en revisión, entrevista, seleccionado, descartado) y reportes.
- **Repositorio** (Biblioteca): registrar enlaces a documentos/libros/videos con **nivel de acceso** (público, estudiantes y superior, docentes y administrativos, solo administrativos); reporte de consultas.
- **Mesa de partes**: bandeja de trámites, **derivar** a otra área/usuario, atender, archivar; cada movimiento queda en la hoja de ruta visible para el solicitante.
- **Soporte**: atender tickets (consultas, incidencias, reclamos) con historial de mensajes.

## 7. Supervisor PP 147
Panel consolidado de los 8 IESTP (estudiantes, matrícula, docentes, avance, tesorería, denuncias). Puede **cambiar de instituto** para consultar el detalle en modo lectura. No puede modificar datos.

## 8. Respaldo y continuidad (área de TI / proveedor)
Backups diarios cifrados con copia externa, escaneo semanal de vulnerabilidades y procedimiento de restauración: ver `docs/guia-instalacion.md` §6.
