<?php

use App\Http\Controllers as C;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// ---------------- Público ----------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::get('/acceso/{code}', [LoginController::class, 'show'])->where('code', '[A-Za-z0-9_-]{2,20}')->name('login.institute');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
});
Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::prefix('publico')->name('public.')->group(function () {
    Route::get('denuncias/nueva', [C\ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('denuncias', [C\ComplaintController::class, 'store'])->middleware('throttle:public-forms')->name('complaints.store');
    Route::get('denuncias/registrada', [C\ComplaintController::class, 'done'])->name('complaints.done');
    Route::get('mesa-de-partes', [C\ProcedureController::class, 'create'])->name('procedures.create');
    Route::post('mesa-de-partes', [C\ProcedureController::class, 'store'])->middleware('throttle:public-forms')->name('procedures.store');
    Route::get('mesa-de-partes/registrado', [C\ProcedureController::class, 'done'])->name('procedures.done');
    Route::get('seguimiento', [C\TrackingController::class, 'form'])->name('tracking');
    Route::post('seguimiento', [C\TrackingController::class, 'show'])->middleware('throttle:public-forms')->name('tracking.show');
    Route::post('seguimiento/constancia', [C\TrackingController::class, 'constancia'])->middleware('throttle:public-forms')->name('tracking.constancia');
});

// ---------------- Autenticado ----------------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/cambiar-contrasena', [LoginController::class, 'showChangePassword'])->name('password.change');
    Route::post('/cambiar-contrasena', [LoginController::class, 'changePassword'])->name('password.change.update');

    Route::get('/inicio', [C\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/institucion-activa', [C\DashboardController::class, 'switchTenant'])->name('tenant.switch');
    Route::get('/calendario', [C\DashboardController::class, 'calendar'])->name('calendar.index');
    Route::get('/supervisor', [C\SupervisorController::class, 'index'])->name('supervisor.index');

    // Catálogos (CRUD genérico) - autorización por recurso dentro del controlador
    Route::prefix('gestion/{resource}')->name('crud.')->where(['resource' => '[a-z\-]+', 'id' => '\d+'])->group(function () {
        Route::get('/', [C\CrudController::class, 'index'])->name('index');
        Route::get('/nuevo', [C\CrudController::class, 'create'])->name('create');
        Route::post('/', [C\CrudController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [C\CrudController::class, 'edit'])->name('edit');
        Route::put('/{id}', [C\CrudController::class, 'update'])->name('update');
        Route::delete('/{id}', [C\CrudController::class, 'destroy'])->name('destroy');
    });

    // Administración
    Route::resource('usuarios', Admin\UserController::class)->only(['index', 'create', 'store', 'edit', 'update'])->names('users')->parameters(['usuarios' => 'id']);
    Route::post('usuarios/{id}/restablecer', [Admin\UserController::class, 'resetPassword'])->name('users.reset');
    Route::resource('roles', Admin\RoleController::class)->except('show')->parameters(['roles' => 'id']);
    Route::get('configuracion', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('configuracion', [Admin\SettingsController::class, 'update'])->name('settings.update');
    Route::get('auditoria', [Admin\AuditController::class, 'index'])->name('audit.index');
    // Instituciones (solo superadmin): alta personalizada, marca propia y administrador inicial.
    Route::resource('instituciones', Admin\InstituteController::class)->except('show')->names('institutes')->parameters(['instituciones' => 'institute']);
    Route::post('instituciones/{institute}/estado', [Admin\InstituteController::class, 'toggle'])->name('institutes.toggle');

    // Admisión
    Route::get('admision/reportes', [C\AdmissionController::class, 'report'])->name('admissions.report');
    Route::resource('admision', C\AdmissionController::class)->only(['index', 'create', 'store', 'edit', 'update'])->names('admissions')->parameters(['admision' => 'admission']);
    Route::post('admision/{admission}/admitir', [C\AdmissionController::class, 'admit'])->name('admissions.admit');

    // Estudiantes
    Route::resource('estudiantes', C\StudentController::class)->only(['index', 'show', 'edit', 'update'])->names('students')->parameters(['estudiantes' => 'student']);

    // Matrícula
    Route::get('matriculas', [C\EnrollmentController::class, 'index'])->name('enrollments.index');
    Route::post('matriculas', [C\EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::get('matriculas/reportes', [C\EnrollmentController::class, 'report'])->name('enrollments.report');
    Route::get('matriculas/bloque/{group}', [C\EnrollmentController::class, 'bulkForm'])->name('enrollments.bulk');
    Route::post('matriculas/bloque/{group}', [C\EnrollmentController::class, 'bulkStore'])->name('enrollments.bulk.store');
    Route::get('matriculas/{enrollment}', [C\EnrollmentController::class, 'show'])->name('enrollments.show');
    Route::get('matriculas/{enrollment}/ficha', [C\EnrollmentController::class, 'fichaPdf'])->name('enrollments.ficha');
    Route::post('matriculas/{enrollment}/unidades', [C\EnrollmentController::class, 'addUnit'])->name('enrollments.add-unit');
    Route::post('matriculas/{enrollment}/retiro-total', [C\EnrollmentController::class, 'withdrawTotal'])->name('enrollments.withdraw-total');
    Route::post('matriculas/unidad/{unit}/retiro', [C\EnrollmentController::class, 'withdrawUnit'])->name('enrollments.withdraw-unit');
    Route::post('grupos/{group}/generar-ud', [C\EnrollmentController::class, 'generateSections'])->name('groups.generate-sections');
    Route::get('registra', [C\RegistraController::class, 'index'])->name('registra.index');
    Route::post('registra/importar', [C\RegistraController::class, 'import'])->name('registra.import');
    Route::post('registra/historico', [C\RegistraController::class, 'importHistory'])->name('registra.history');
    Route::get('registra/exportar', [C\RegistraController::class, 'export'])->name('registra.export');

    // Académico
    Route::get('periodos', [C\PeriodController::class, 'index'])->name('periods.index');
    Route::post('periodos', [C\PeriodController::class, 'store'])->name('periods.store');
    Route::post('periodos/{period}/abrir', [C\PeriodController::class, 'open'])->name('periods.open');
    Route::post('periodos/{period}/cerrar', [C\PeriodController::class, 'close'])->name('periods.close');
    Route::get('reportes', [C\ReportController::class, 'index'])->name('reports.index');
    Route::get('reportes/orden-merito', [C\ReportController::class, 'merit'])->name('reports.merit');
    Route::post('reportes/acta/{section}/reabrir', [C\ReportController::class, 'reopen'])->name('reports.reopen');
    Route::get('reportes/acta/{section}', [C\ReportController::class, 'acta'])->name('reports.acta');
    Route::get('reportes/acta-auxiliar/{section}', [C\ReportController::class, 'actaAux'])->name('reports.acta-aux');
    Route::get('reportes/boleta/{enrollment}', [C\ReportController::class, 'boleta'])->name('reports.boleta');
    Route::get('reportes/record/{student}', [C\ReportController::class, 'record'])->name('reports.record');

    // Docente
    Route::prefix('docente')->name('teacher.')->group(function () {
        Route::get('/', [C\TeacherController::class, 'index'])->name('index');
        Route::get('ud/{section}', [C\TeacherController::class, 'show'])->name('show');
        Route::get('ud/{section}/asistencia', [C\TeacherController::class, 'attendanceForm'])->name('attendance');
        Route::post('ud/{section}/asistencia', [C\TeacherController::class, 'attendanceStore'])->name('attendance.store');
        Route::post('ud/{section}/indicadores', [C\TeacherController::class, 'indicatorsStore'])->name('indicators');
        Route::get('ud/{section}/notas', [C\TeacherController::class, 'gradesForm'])->name('grades');
        Route::post('ud/{section}/notas', [C\TeacherController::class, 'gradesStore'])->name('grades.store');
        Route::post('ud/{section}/avance', [C\TeacherController::class, 'progress'])->name('progress');
        Route::get('ud/{section}/riesgo-inasistencia', [C\TeacherController::class, 'absenceRisk'])->name('absence-risk');
    });

    // Aula virtual
    Route::prefix('aula')->name('aula.')->controller(C\VirtualClassroomController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('seguimiento', 'monitor')->name('monitor');
        Route::get('curso/{section}', 'course')->name('course');
        Route::get('curso/{section}/estudiantes', 'studentTracking')->name('tracking');
        Route::post('curso/{section}/secciones', 'storeSection')->name('section.store');
        Route::post('seccion/{vcSection}/visibilidad', 'toggleSection')->name('section.toggle');
        Route::delete('seccion/{vcSection}', 'destroySection')->name('section.destroy');
        Route::post('seccion/{vcSection}/recursos', 'storeResource')->name('resource.store');
        Route::get('recurso/{resource}', 'openResource')->name('resource');
        Route::delete('recurso/{resource}', 'destroyResource')->name('resource.destroy');
        Route::post('curso/{section}/actividades', 'storeActivity')->name('activity.store');
        Route::get('actividad/{activity}', 'activity')->name('activity');
        Route::post('actividad/{activity}/preguntas', 'storeQuestion')->name('question.store');
        Route::delete('pregunta/{question}', 'destroyQuestion')->name('question.destroy');
        Route::post('actividad/{activity}/entregar', 'submit')->name('submit')->middleware('throttle:20,1');
        Route::post('actividad/{activity}/foro', 'post')->name('post')->middleware('throttle:30,1');
        Route::post('entrega/{submission}/calificar', 'grade')->name('grade');
        Route::get('entrega/{submission}/archivo', 'downloadSubmission')->name('submission.download');
    });

    // Portal estudiante
    Route::get('mi-portal', [C\PortalController::class, 'index'])->name('portal.index');
    Route::get('mi-portal/pagos', [C\PortalController::class, 'payments'])->name('portal.payments');

    // Tesorería
    Route::get('tesoreria', [C\TreasuryController::class, 'index'])->name('treasury.index');
    Route::get('tesoreria/reportes', [C\TreasuryController::class, 'reports'])->name('treasury.reports');
    Route::get('tesoreria/estudiante/{student}', [C\TreasuryController::class, 'student'])->name('treasury.student');
    Route::post('tesoreria/emitir', [C\TreasuryController::class, 'issue'])->name('treasury.issue');
    Route::post('tesoreria/documento/{document}/anular', [C\TreasuryController::class, 'void'])->name('treasury.void');
    Route::get('tesoreria/documento/{document}/pdf', [C\TreasuryController::class, 'pdf'])->name('treasury.pdf');
    Route::post('tesoreria/cronograma/{schedule}/generar', [C\TreasuryController::class, 'generate'])->name('treasury.generate');

    // Seguimiento al estudiante
    Route::get('denuncias', [C\ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('denuncias/{complaint}', [C\ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('denuncias/{complaint}/seguimiento', [C\ComplaintController::class, 'followup'])->name('complaints.followup');
    Route::get('denuncias/{complaint}/evidencia', [C\ComplaintController::class, 'attachment'])->name('complaints.attachment');
    Route::get('justificaciones', [C\JustificationController::class, 'index'])->name('justifications.index');
    Route::post('justificaciones', [C\JustificationController::class, 'store'])->name('justifications.store');
    Route::post('justificaciones/{justification}/revisar', [C\JustificationController::class, 'review'])->name('justifications.review');

    // Bolsa laboral
    Route::get('bolsa-laboral', [C\JobBoardController::class, 'board'])->name('jobs.board');
    Route::post('bolsa-laboral/cv', [C\JobBoardController::class, 'saveCv'])->name('jobs.cv');
    Route::get('bolsa-laboral/cv/{cv}', [C\JobBoardController::class, 'cvFile'])->name('jobs.cv.file');
    Route::post('bolsa-laboral/ofertas/{offer}/postular', [C\JobBoardController::class, 'apply'])->name('jobs.apply');
    Route::get('bolsa-laboral/postulaciones', [C\JobBoardController::class, 'applications'])->name('jobs.applications');
    Route::post('bolsa-laboral/postulaciones/{application}', [C\JobBoardController::class, 'updateApplication'])->name('jobs.applications.update');

    // Repositorio
    Route::get('repositorio', [C\RepositoryController::class, 'index'])->name('repository.index');
    Route::get('repositorio/{item}/abrir', [C\RepositoryController::class, 'open'])->name('repository.open');

    // Mesa de partes (bandeja interna)
    Route::get('mesa-de-partes', [C\ProcedureController::class, 'index'])->name('procedures.index');
    Route::get('mesa-de-partes/{procedure}', [C\ProcedureController::class, 'show'])->name('procedures.show');
    Route::post('mesa-de-partes/{procedure}/movimiento', [C\ProcedureController::class, 'move'])->name('procedures.move');
    Route::get('mesa-de-partes/{procedure}/adjunto/{movement?}', [C\ProcedureController::class, 'attachment'])->name('procedures.attachment');

    // Soporte
    Route::get('soporte', [C\SupportController::class, 'index'])->name('support.index');
    Route::post('soporte', [C\SupportController::class, 'store'])->name('support.store');
    Route::get('soporte/{ticket}', [C\SupportController::class, 'show'])->name('support.show');
    Route::post('soporte/{ticket}/responder', [C\SupportController::class, 'reply'])->name('support.reply');
});
