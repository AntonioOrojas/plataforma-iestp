<?php

/*
| Catálogo de permisos y roles plantilla (TDR 5.1.5: escalado de privilegios por rol,
| menú personalizado por rol, creación de más roles). Los roles plantilla se crean como
| roles de sistema; cada IESTP puede crear roles propios combinando estos permisos.
*/

return [
    'permissions' => [
        'admin' => [
            'admin.usuarios' => 'Gestionar usuarios y credenciales',
            'admin.roles' => 'Gestionar roles y permisos',
            'admin.institucion' => 'Configurar institución (formatos permitidos, nota mínima, series)',
            'admin.auditoria' => 'Ver auditoría de accesos y acciones',
            'admin.instituciones' => 'Gestionar IESTP (multi-institución)',
        ],
        'supervisor' => [
            'supervisor.dashboard' => 'Panel consolidado de todos los IESTP (PP 147)',
        ],
        'admision' => [
            'admision.gestionar' => 'Gestionar inscripciones, traslados y reingresos',
            'admision.reportes' => 'Reportes de admisión',
        ],
        'matricula' => [
            'matricula.gestionar' => 'Registrar matrículas (individual / en bloque), retiros',
            'matricula.importar' => 'Importar / exportar REGISTRA',
            'matricula.reportes' => 'Reportes y estadísticas de matrícula',
        ],
        'academico' => [
            'academico.estudiantes' => 'Gestionar estudiantes',
            'academico.docentes' => 'Registrar docentes y correo institucional',
            'academico.plan' => 'Plan de estudios, módulos y unidades didácticas',
            'academico.periodos' => 'Apertura y cierre de periodos, calendario académico',
            'academico.carga' => 'Carga académica, horarios y grupos',
            'academico.actas' => 'Actas oficiales/auxiliares, boletas, orden de mérito',
            'academico.reportes' => 'Reportes y estadísticas académicas',
        ],
        'docente' => [
            'docente.portal' => 'Portal docente: carga, listas, asistencia, evaluaciones',
        ],
        'estudiante' => [
            'estudiante.portal' => 'Portal estudiante: matrículas, notas, asistencias, pagos',
        ],
        'aula' => [
            'aula.gestionar' => 'Gestionar contenidos y actividades del aula virtual (docente)',
            'aula.participar' => 'Participar en el aula virtual (estudiante)',
            'aula.seguimiento' => 'Seguimiento de avance docente y reportes de aula virtual',
        ],
        'tesoreria' => [
            'tesoreria.gestionar' => 'Cronograma de pagos, deudas, emisión/anulación de documentos',
            'tesoreria.reportes' => 'Reportes de tesorería',
        ],
        'seguimiento' => [
            'seguimiento.denuncias' => 'Atender y hacer seguimiento a denuncias',
            'seguimiento.justificaciones' => 'Registrar/aprobar justificaciones de inasistencias',
        ],
        'bolsa' => [
            'bolsa.gestionar' => 'Gestionar empresas, ofertas y postulaciones',
            'bolsa.postular' => 'Registrar CV y postular a ofertas',
        ],
        'repositorio' => [
            'repositorio.gestionar' => 'Registrar documentos/libros/videos',
            'repositorio.consultar' => 'Consultar repositorio institucional',
        ],
        'mesa' => [
            'mesa.gestionar' => 'Atender, derivar y archivar trámites de mesa de partes',
            'mesa.registrar' => 'Registrar trámites (FUT, cartas, solicitudes)',
        ],
        'soporte' => [
            'soporte.crear' => 'Registrar consultas, incidencias o reclamos',
            'soporte.atender' => 'Atender tickets de soporte',
        ],
    ],

    // slug => [nombre, permisos ('*' = todos los del IESTP)]
    'roles' => [
        'superadmin' => ['Super administrador (proveedor)', ['*']],
        'supervisor-pp147' => ['Supervisor PP 147', ['supervisor.dashboard', 'admision.reportes', 'matricula.reportes', 'academico.reportes', 'aula.seguimiento', 'tesoreria.reportes', 'repositorio.consultar', 'admin.auditoria', 'soporte.crear']],
        'admin' => ['Administrador maestro IESTP', ['*except:admin.instituciones,supervisor.dashboard,docente.portal,estudiante.portal,aula.participar,bolsa.postular']],
        'secretario-academico' => ['Secretario académico', ['admision.gestionar', 'admision.reportes', 'matricula.gestionar', 'matricula.importar', 'matricula.reportes', 'academico.estudiantes', 'academico.docentes', 'academico.plan', 'academico.periodos', 'academico.carga', 'academico.actas', 'academico.reportes', 'aula.seguimiento', 'seguimiento.justificaciones', 'repositorio.consultar', 'mesa.gestionar', 'mesa.registrar', 'soporte.crear']],
        'docente' => ['Docente', ['docente.portal', 'aula.gestionar', 'seguimiento.justificaciones', 'repositorio.consultar', 'mesa.registrar', 'soporte.crear']],
        'estudiante' => ['Estudiante', ['estudiante.portal', 'aula.participar', 'bolsa.postular', 'repositorio.consultar', 'mesa.registrar', 'soporte.crear']],
        'tesorero' => ['Tesorería', ['tesoreria.gestionar', 'tesoreria.reportes', 'mesa.registrar', 'soporte.crear']],
        'bienestar' => ['Bienestar / Seguimiento al estudiante', ['seguimiento.denuncias', 'seguimiento.justificaciones', 'bolsa.gestionar', 'mesa.registrar', 'soporte.crear']],
        'mesa-partes' => ['Mesa de partes', ['mesa.gestionar', 'mesa.registrar', 'soporte.crear']],
        'bibliotecario' => ['Biblioteca / Repositorio', ['repositorio.gestionar', 'repositorio.consultar', 'soporte.crear']],
    ],
];
