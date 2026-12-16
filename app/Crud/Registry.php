<?php

namespace App\Crud;

use App\Models;
use App\Services\RegistraService;

/**
 * Definición declarativa de los catálogos administrables (CRUD genérico).
 * Campos: [label, tipo, reglas, extra]. Tipos: text,email,number,date,time,textarea,checkbox,select,model,url.
 * - 'model' => select de un modelo; la regla exists se limita automáticamente al IESTP activo.
 * - 'unique' => único por IESTP.
 */
class Registry
{
    public static function all(): array
    {
        $roman = fn ($n) => RegistraService::romanOf((int) $n);
        $semesters = array_combine(range(1, 6), array_map($roman, range(1, 6)));

        return [
            'institutes' => [
                'model' => Models\Institute::class, 'perm' => 'admin.instituciones', 'title' => 'Instituciones (IESTP)', 'singular' => 'IESTP',
                'columns' => ['code' => 'Código', 'name' => 'Nombre', 'modular_code' => 'Cód. modular', 'province' => 'Provincia', 'active' => 'Activo'],
                'search' => ['code', 'name'],
                'fields' => [
                    'code' => ['Código corto', 'text', 'required|max:20|alpha_dash', ['unique_global' => true]],
                    'name' => ['Nombre', 'text', 'required|max:255'],
                    'modular_code' => ['Código modular', 'text', 'nullable|max:20'],
                    'ruc' => ['RUC', 'text', 'nullable|digits:11'],
                    'province' => ['Provincia', 'text', 'nullable|max:100'],
                    'district' => ['Distrito', 'text', 'nullable|max:100'],
                    'address' => ['Dirección', 'text', 'nullable|max:255'],
                    'website' => ['Página web', 'url', 'nullable|url|max:255'],
                    'email' => ['Correo', 'email', 'nullable|email|max:255'],
                    'phone' => ['Teléfono', 'text', 'nullable|max:30'],
                    'active' => ['Activo', 'checkbox', 'boolean'],
                ],
            ],
            'programs' => [
                'model' => Models\Program::class, 'perm' => 'academico.plan', 'title' => 'Programas de estudio', 'singular' => 'programa',
                'columns' => ['code' => 'Código', 'name' => 'Programa', 'level' => 'Nivel', 'semesters' => 'Periodos', 'active' => 'Activo'],
                'search' => ['code', 'name'],
                'fields' => [
                    'code' => ['Código', 'text', 'required|max:20|alpha_dash', ['unique' => true]],
                    'name' => ['Nombre', 'text', 'required|max:255'],
                    'level' => ['Nivel formativo', 'select', 'required', ['options' => ['Profesional Técnico' => 'Profesional Técnico', 'Técnico' => 'Técnico', 'Auxiliar Técnico' => 'Auxiliar Técnico']]],
                    'semesters' => ['N° periodos académicos', 'number', 'required|integer|min:1|max:10'],
                    'active' => ['Activo', 'checkbox', 'boolean'],
                ],
            ],
            'study-plans' => [
                'model' => Models\StudyPlan::class, 'perm' => 'academico.plan', 'title' => 'Planes de estudio', 'singular' => 'plan de estudios',
                'with' => ['program'], 'columns' => ['program.name' => 'Programa', 'name' => 'Plan', 'year' => 'Año', 'resolution' => 'Resolución', 'total_credits' => 'Créditos', 'active' => 'Vigente'],
                'search' => ['name', 'resolution'], 'filters' => ['program_id'],
                'fields' => [
                    'program_id' => ['Programa', 'model', 'required', ['model' => Models\Program::class, 'label' => 'name']],
                    'name' => ['Nombre', 'text', 'required|max:255'],
                    'year' => ['Año', 'number', 'required|integer|min:2000|max:2100'],
                    'resolution' => ['Resolución de aprobación', 'text', 'nullable|max:255'],
                    'total_credits' => ['Total créditos', 'number', 'nullable|integer|min:0'],
                    'active' => ['Vigente', 'checkbox', 'boolean'],
                ],
            ],
            'study-modules' => [
                'model' => Models\StudyModule::class, 'perm' => 'academico.plan', 'title' => 'Módulos formativos', 'singular' => 'módulo',
                'with' => ['studyPlan.program'], 'columns' => ['studyPlan.program.name' => 'Programa', 'studyPlan.name' => 'Plan', 'number' => 'N°', 'name' => 'Módulo', 'type' => 'Tipo'],
                'search' => ['name'], 'filters' => ['study_plan_id'],
                'fields' => [
                    'study_plan_id' => ['Plan de estudios', 'model', 'required', ['model' => Models\StudyPlan::class, 'label' => 'name']],
                    'number' => ['Número', 'number', 'required|integer|min:1|max:20'],
                    'name' => ['Nombre', 'text', 'required|max:255'],
                    'type' => ['Tipo', 'select', 'required', ['options' => ['formativo' => 'Formativo', 'transversal' => 'Transversal']]],
                    'certification' => ['Certificación modular', 'text', 'nullable|max:255'],
                ],
            ],
            'didactic-units' => [
                'model' => Models\DidacticUnit::class, 'perm' => 'academico.plan', 'title' => 'Unidades didácticas', 'singular' => 'unidad didáctica',
                'with' => ['studyPlan.program', 'module'], 'columns' => ['studyPlan.program.code' => 'Prog.', 'code' => 'Código', 'name' => 'Unidad didáctica', 'semester' => 'Periodo', 'credits' => 'Créditos', 'module.name' => 'Módulo'],
                'search' => ['code', 'name'], 'filters' => ['study_plan_id', 'semester'], 'order' => ['semester', 'code'],
                'fields' => [
                    'study_plan_id' => ['Plan de estudios', 'model', 'required', ['model' => Models\StudyPlan::class, 'label' => 'name']],
                    'study_module_id' => ['Módulo', 'model', 'nullable', ['model' => Models\StudyModule::class, 'label' => 'name']],
                    'code' => ['Código', 'text', 'required|max:20'],
                    'name' => ['Nombre', 'text', 'required|max:255'],
                    'semester' => ['Periodo académico', 'select', 'required|integer', ['options' => $semesters]],
                    'credits' => ['Créditos', 'number', 'required|integer|min:0|max:30'],
                    'theory_hours' => ['Horas teoría', 'number', 'nullable|integer|min:0'],
                    'practice_hours' => ['Horas práctica', 'number', 'nullable|integer|min:0'],
                    'type' => ['Tipo', 'select', 'required', ['options' => ['especifica' => 'Específica', 'empleabilidad' => 'Empleabilidad', 'experiencia_formativa' => 'Experiencia formativa']]],
                    'prerequisite_id' => ['Prerrequisito', 'model', 'nullable', ['model' => Models\DidacticUnit::class, 'label' => 'name']],
                ],
            ],
            'teachers' => [
                'model' => Models\Teacher::class, 'perm' => 'academico.docentes', 'title' => 'Docentes', 'singular' => 'docente',
                'columns' => ['dni' => 'DNI', 'last_name' => 'Apellidos', 'first_name' => 'Nombres', 'institutional_email' => 'Correo institucional', 'condition' => 'Condición', 'active' => 'Activo'],
                'search' => ['dni', 'first_name', 'last_name', 'institutional_email'], 'order' => ['last_name'],
                'after_save' => [\App\Crud\Hooks::class, 'teacherAccount'],
                'fields' => [
                    'dni' => ['DNI', 'text', 'required|digits_between:8,12', ['unique' => true]],
                    'first_name' => ['Nombres', 'text', 'required|max:120'],
                    'last_name' => ['Apellidos', 'text', 'required|max:120'],
                    'institutional_email' => ['Correo institucional (usuario de acceso)', 'email', 'required|email|max:255', ['unique_global' => true, 'unique_users_via' => 'user_id']],
                    'personal_email' => ['Correo personal', 'email', 'nullable|email|max:255'],
                    'phone' => ['Celular', 'text', 'nullable|max:30'],
                    'specialty' => ['Especialidad', 'text', 'nullable|max:255'],
                    'degree' => ['Grado / título', 'text', 'nullable|max:255'],
                    'condition' => ['Condición', 'select', 'required', ['options' => ['nombrado' => 'Nombrado', 'contratado' => 'Contratado']]],
                    'active' => ['Activo', 'checkbox', 'boolean'],
                ],
            ],
            'calendar-events' => [
                'model' => Models\CalendarEvent::class, 'perm' => 'academico.periodos', 'title' => 'Calendario académico', 'singular' => 'evento',
                'with' => ['period'], 'columns' => ['period.code' => 'Periodo', 'title' => 'Evento', 'type' => 'Tipo', 'starts_on' => 'Inicio', 'ends_on' => 'Fin'],
                'search' => ['title'], 'order' => ['starts_on'],
                'fields' => [
                    'academic_period_id' => ['Periodo', 'model', 'nullable', ['model' => Models\AcademicPeriod::class, 'label' => 'code']],
                    'title' => ['Título', 'text', 'required|max:255'],
                    'type' => ['Tipo', 'select', 'required', ['options' => ['academico' => 'Académico', 'matricula' => 'Matrícula', 'evaluacion' => 'Evaluación', 'pago' => 'Pago', 'feriado' => 'Feriado']]],
                    'starts_on' => ['Inicio', 'date', 'required|date'],
                    'ends_on' => ['Fin', 'date', 'nullable|date|after_or_equal:starts_on'],
                    'description' => ['Descripción', 'text', 'nullable|max:255'],
                ],
            ],
            'enrollment-groups' => [
                'model' => Models\EnrollmentGroup::class, 'perm' => 'academico.carga', 'title' => 'Grupos de matrícula', 'singular' => 'grupo',
                'with' => ['period', 'program'], 'withCount' => ['enrollments', 'courseSections'],
                'columns' => ['period.code' => 'Periodo', 'program.name' => 'Programa', 'semester' => 'Per. acad.', 'section' => 'Sección', 'shift' => 'Turno', 'enrollments_count' => 'Matriculados', 'course_sections_count' => 'UD'],
                'filters' => ['academic_period_id', 'program_id'], 'order' => ['program_id', 'semester', 'section'],
                'row_actions' => [['Generar UD del plan', 'groups.generate-sections', 'post']],
                'fields' => [
                    'academic_period_id' => ['Periodo', 'model', 'required', ['model' => Models\AcademicPeriod::class, 'label' => 'code']],
                    'program_id' => ['Programa', 'model', 'required', ['model' => Models\Program::class, 'label' => 'name']],
                    'study_plan_id' => ['Plan de estudios', 'model', 'required', ['model' => Models\StudyPlan::class, 'label' => 'name']],
                    'semester' => ['Periodo académico', 'select', 'required|integer', ['options' => $semesters]],
                    'section' => ['Sección', 'text', 'required|max:5'],
                    'shift' => ['Turno', 'select', 'required', ['options' => ['mañana' => 'Mañana', 'tarde' => 'Tarde', 'noche' => 'Noche']]],
                    'capacity' => ['Vacantes', 'number', 'required|integer|min:1|max:200'],
                ],
            ],
            'course-sections' => [
                'model' => Models\CourseSection::class, 'perm' => 'academico.carga', 'title' => 'Carga académica', 'singular' => 'asignación',
                'with' => ['period', 'group.program', 'unit', 'teacher'], 'withCount' => ['enrollmentUnits'],
                'columns' => ['period.code' => 'Periodo', 'group.program.code' => 'Prog.', 'group.semester' => 'Per.', 'group.section' => 'Secc.', 'unit.name' => 'Unidad didáctica', 'teacher.full_name' => 'Docente', 'enrollment_units_count' => 'Est.', 'progress_percent' => 'Avance %'],
                'filters' => ['academic_period_id', 'teacher_id', 'enrollment_group_id'],
                'before_save' => [\App\Crud\Hooks::class, 'courseSectionPeriod'],
                'fields' => [
                    'enrollment_group_id' => ['Grupo', 'model', 'required', ['model' => Models\EnrollmentGroup::class, 'label' => fn ($g) => $g->period?->code.' · '.$g->program?->code.' · '.RegistraService::romanOf($g->semester).' '.$g->section]],
                    'didactic_unit_id' => ['Unidad didáctica', 'model', 'required', ['model' => Models\DidacticUnit::class, 'label' => fn ($u) => $u->code.' - '.$u->name]],
                    'teacher_id' => ['Docente', 'model', 'nullable', ['model' => Models\Teacher::class, 'label' => 'full_name']],
                    'evaluation_system' => ['Sistema de evaluación', 'select', 'required', ['options' => ['indicadores' => 'Por indicadores de logro (ponderado)', 'promedio_simple' => 'Promedio simple']]],
                ],
            ],
            'schedules' => [
                'model' => Models\Schedule::class, 'perm' => 'academico.carga', 'title' => 'Horarios', 'singular' => 'horario',
                'with' => ['courseSection.unit', 'courseSection.group'], 'columns' => ['courseSection.unit.name' => 'Unidad didáctica', 'courseSection.group.section' => 'Secc.', 'weekday' => 'Día', 'starts_at' => 'Inicio', 'ends_at' => 'Fin', 'room' => 'Aula'],
                'filters' => ['course_section_id'], 'order' => ['weekday', 'starts_at'],
                'before_save' => [\App\Crud\Hooks::class, 'scheduleConflicts'],
                'fields' => [
                    'course_section_id' => ['Carga (UD/grupo)', 'model', 'required', ['model' => Models\CourseSection::class, 'label' => fn ($c) => $c->period?->code.' · '.$c->group?->program?->code.' '.RegistraService::romanOf($c->group?->semester ?? 0).$c->group?->section.' · '.$c->unit?->name]],
                    'weekday' => ['Día', 'select', 'required|integer|between:1,7', ['options' => [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo']]],
                    'starts_at' => ['Hora inicio', 'time', 'required|date_format:H:i'],
                    'ends_at' => ['Hora fin', 'time', 'required|date_format:H:i|after:starts_at'],
                    'room' => ['Aula / ambiente', 'text', 'nullable|max:50'],
                ],
            ],
            'payment-concepts' => [
                'model' => Models\PaymentConcept::class, 'perm' => 'tesoreria.gestionar', 'title' => 'Conceptos de pago (TUPA)', 'singular' => 'concepto',
                'columns' => ['code' => 'Código', 'name' => 'Concepto', 'amount' => 'Monto S/', 'active' => 'Activo'], 'search' => ['code', 'name'],
                'fields' => [
                    'code' => ['Código', 'text', 'required|max:20', ['unique' => true]],
                    'name' => ['Concepto', 'text', 'required|max:255'],
                    'amount' => ['Monto (S/)', 'number', 'required|numeric|min:0|max:99999'],
                    'active' => ['Activo', 'checkbox', 'boolean'],
                ],
            ],
            'payment-schedules' => [
                'model' => Models\PaymentSchedule::class, 'perm' => 'tesoreria.gestionar', 'title' => 'Cronograma de pagos', 'singular' => 'cuota',
                'with' => ['period', 'concept', 'program'], 'columns' => ['period.code' => 'Periodo', 'concept.name' => 'Concepto', 'program.name' => 'Programa', 'installment' => 'Cuota', 'amount' => 'Monto S/', 'due_on' => 'Vence', 'generated' => 'Deudas generadas'],
                'filters' => ['academic_period_id'], 'order' => ['due_on'],
                'row_actions' => [['Generar deudas', 'treasury.generate', 'post']],
                'fields' => [
                    'academic_period_id' => ['Periodo', 'model', 'required', ['model' => Models\AcademicPeriod::class, 'label' => 'code']],
                    'payment_concept_id' => ['Concepto', 'model', 'required', ['model' => Models\PaymentConcept::class, 'label' => 'name']],
                    'program_id' => ['Programa (vacío = todos)', 'model', 'nullable', ['model' => Models\Program::class, 'label' => 'name']],
                    'installment' => ['Cuota', 'text', 'required|max:50'],
                    'amount' => ['Monto (S/)', 'number', 'required|numeric|min:0.01|max:99999'],
                    'due_on' => ['Fecha de vencimiento', 'date', 'required|date'],
                ],
            ],
            'companies' => [
                'model' => Models\Company::class, 'perm' => 'bolsa.gestionar', 'title' => 'Empresas', 'singular' => 'empresa',
                'columns' => ['ruc' => 'RUC', 'name' => 'Razón social', 'sector' => 'Sector', 'contact_name' => 'Contacto', 'contact_email' => 'Correo', 'active' => 'Activa'],
                'search' => ['ruc', 'name'],
                'fields' => [
                    'ruc' => ['RUC', 'text', 'required|digits:11', ['unique' => true]],
                    'name' => ['Razón social', 'text', 'required|max:255'],
                    'sector' => ['Sector', 'text', 'nullable|max:255'],
                    'contact_name' => ['Contacto', 'text', 'nullable|max:255'],
                    'contact_email' => ['Correo de contacto', 'email', 'nullable|email|max:255'],
                    'contact_phone' => ['Teléfono', 'text', 'nullable|max:30'],
                    'address' => ['Dirección', 'text', 'nullable|max:255'],
                    'active' => ['Activa', 'checkbox', 'boolean'],
                ],
            ],
            'job-offers' => [
                'model' => Models\JobOffer::class, 'perm' => 'bolsa.gestionar', 'title' => 'Ofertas laborales', 'singular' => 'oferta',
                'with' => ['company', 'program'], 'withCount' => ['applications'],
                'columns' => ['title' => 'Puesto', 'company.name' => 'Empresa', 'program.name' => 'Programa', 'contract_type' => 'Tipo', 'closes_on' => 'Cierre', 'status' => 'Estado', 'applications_count' => 'Postulantes'],
                'search' => ['title'], 'filters' => ['company_id', 'status'],
                'fields' => [
                    'company_id' => ['Empresa', 'model', 'required', ['model' => Models\Company::class, 'label' => 'name']],
                    'program_id' => ['Programa de estudios', 'model', 'nullable', ['model' => Models\Program::class, 'label' => 'name']],
                    'title' => ['Puesto', 'text', 'required|max:255'],
                    'description' => ['Descripción', 'textarea', 'required|max:5000'],
                    'requirements' => ['Requisitos', 'textarea', 'nullable|max:5000'],
                    'modality' => ['Modalidad', 'select', 'required', ['options' => ['presencial' => 'Presencial', 'remoto' => 'Remoto', 'hibrido' => 'Híbrido']]],
                    'contract_type' => ['Tipo', 'select', 'required', ['options' => ['practicas' => 'Prácticas', 'plazo_fijo' => 'Plazo fijo', 'indeterminado' => 'Indeterminado', 'locacion' => 'Locación de servicios']]],
                    'location' => ['Lugar', 'text', 'nullable|max:255'],
                    'salary' => ['Remuneración (S/)', 'number', 'nullable|numeric|min:0'],
                    'vacancies' => ['Vacantes', 'number', 'required|integer|min:1'],
                    'closes_on' => ['Fecha de cierre', 'date', 'nullable|date'],
                    'status' => ['Estado', 'select', 'required', ['options' => ['borrador' => 'Borrador', 'publicada' => 'Publicada', 'cerrada' => 'Cerrada']]],
                ],
            ],
            'repository-items' => [
                'model' => Models\RepositoryItem::class, 'perm' => 'repositorio.gestionar', 'title' => 'Repositorio institucional', 'singular' => 'recurso',
                'with' => ['program'], 'withCount' => ['accesses'],
                'columns' => ['type' => 'Tipo', 'title' => 'Título', 'authors' => 'Autor(es)', 'year' => 'Año', 'access_level' => 'Acceso', 'accesses_count' => 'Consultas'],
                'search' => ['title', 'authors', 'keywords'], 'filters' => ['type', 'access_level'],
                'before_save' => [\App\Crud\Hooks::class, 'setCreator'],
                'fields' => [
                    'type' => ['Tipo', 'select', 'required', ['options' => ['documento' => 'Documento', 'libro' => 'Libro', 'video' => 'Video', 'tesis' => 'Tesis / proyecto', 'revista' => 'Revista']]],
                    'title' => ['Título', 'text', 'required|max:255'],
                    'authors' => ['Autor(es)', 'text', 'nullable|max:255'],
                    'year' => ['Año', 'number', 'nullable|integer|min:1900|max:2100'],
                    'publisher' => ['Editorial', 'text', 'nullable|max:255'],
                    'isbn' => ['ISBN', 'text', 'nullable|max:20'],
                    'url' => ['Enlace (URL)', 'url', 'required|url:https,http|max:500'],
                    'program_id' => ['Programa de estudios', 'model', 'nullable', ['model' => Models\Program::class, 'label' => 'name']],
                    'abstract' => ['Resumen', 'textarea', 'nullable|max:5000'],
                    'keywords' => ['Palabras clave', 'text', 'nullable|max:255'],
                    'access_level' => ['Nivel de acceso', 'select', 'required', ['options' => ['publico' => 'Público', 'estudiante' => 'Estudiantes y superior', 'docente' => 'Docentes y administrativos', 'administrativo' => 'Solo administrativos']]],
                ],
            ],
        ];
    }

    public static function get(string $key): array
    {
        $all = static::all();
        abort_unless(isset($all[$key]), 404);

        return $all[$key] + ['key' => $key];
    }
}
