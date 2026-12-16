<?php

/*
| Compatibilidad con el módulo REGISTRA (MINEDU) - TDR 5.1.7 / 5.2.2.
| Las plantillas oficiales de REGISTRA se descargan desde el propio sistema y pueden variar
| entre versiones; por eso el mapeo de columnas es configurable. Ajustar los encabezados a la
| plantilla vigente que entregue cada IESTP (validación pendiente con datos reales).
| Clave = campo interno, valor = lista de encabezados aceptados (normalizados: mayúsculas, sin tildes).
*/

return [
    'default_group_capacity' => 40,

    'import_columns' => [
        'dni' => ['NUMERO DOCUMENTO', 'NRO DOCUMENTO', 'DNI', 'NUM_DOC'],
        'last_name_father' => ['APELLIDO PATERNO', 'AP PATERNO', 'APELLIDO_PATERNO'],
        'last_name_mother' => ['APELLIDO MATERNO', 'AP MATERNO', 'APELLIDO_MATERNO'],
        'first_name' => ['NOMBRES', 'NOMBRE'],
        'sex' => ['SEXO', 'GENERO'],
        'birth_date' => ['FECHA NACIMIENTO', 'FECHA DE NACIMIENTO', 'FEC_NAC'],
        'program_code' => ['CODIGO PROGRAMA', 'COD PROGRAMA', 'PROGRAMA DE ESTUDIOS', 'COD_PROGRAMA'],
        'semester' => ['PERIODO ACADEMICO', 'SEMESTRE', 'CICLO'],
        'section' => ['SECCION', 'GRUPO'],
        'shift' => ['TURNO'],
        'email' => ['CORREO', 'CORREO ELECTRONICO', 'EMAIL'],
        'phone' => ['CELULAR', 'TELEFONO'],
        'student_code' => ['CODIGO ESTUDIANTE', 'CODIGO'],
    ],

    // Migración de histórico académico (TDR 5.1.3): una fila por estudiante + periodo + UD
    'history_columns' => [
        'dni' => ['NUMERO DOCUMENTO', 'NRO DOCUMENTO', 'DNI', 'NUM_DOC'],
        'period' => ['PERIODO LECTIVO', 'PERIODO', 'AÑO PERIODO', 'ANO PERIODO'],
        'unit_code' => ['CODIGO UD', 'CODIGO UNIDAD DIDACTICA', 'COD UD', 'CODIGO CURSO'],
        'final_grade' => ['NOTA FINAL', 'PROMEDIO FINAL', 'NOTA', 'PROMEDIO'],
        'semester' => ['PERIODO ACADEMICO', 'SEMESTRE', 'CICLO'],
        'section' => ['SECCION', 'GRUPO'],
    ],

    // Encabezados de la exportación "Nómina de matrícula"
    'export_enrollment_headers' => [
        'CODIGO MODULAR', 'PERIODO LECTIVO', 'CODIGO PROGRAMA', 'PROGRAMA DE ESTUDIOS', 'PERIODO ACADEMICO', 'SECCION', 'TURNO',
        'TIPO DOCUMENTO', 'NUMERO DOCUMENTO', 'APELLIDOS', 'NOMBRES', 'SEXO', 'FECHA NACIMIENTO', 'CODIGO ESTUDIANTE',
        'TIPO MATRICULA', 'FECHA MATRICULA', 'CODIGO UD', 'UNIDAD DIDACTICA', 'CREDITOS', 'ESTADO',
    ],

    // Encabezados de la exportación "Registro de evaluación / notas"
    'export_grades_headers' => [
        'CODIGO MODULAR', 'PERIODO LECTIVO', 'CODIGO PROGRAMA', 'PERIODO ACADEMICO', 'SECCION', 'CODIGO UD', 'UNIDAD DIDACTICA',
        'CREDITOS', 'NUMERO DOCUMENTO', 'APELLIDOS', 'NOMBRES', 'NOTA FINAL', 'CONDICION', 'DOCENTE',
    ],
];
