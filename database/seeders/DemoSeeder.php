<?php

namespace Database\Seeders;

use App\Models;
use App\Services\CodeGenerator;
use App\Services\EnrollmentService;
use App\Services\GradingService;
use App\Services\RegistraService;
use App\Services\TreasuryService;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Datos de demostración (solo entornos no productivos) para el IESTP Rioja. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $inst = Models\Institute::where('code', 'RIOJA')->firstOrFail();
        $inst->update(['modular_code' => '0000000', 'website' => 'https://iestprioja.edu.pe']);
        app(Tenant::class)->runAs($inst->id, fn () => $this->seed($inst));
    }

    private function staff(int $inst, string $email, string $name, string $role): Models\User
    {
        $u = Models\User::firstOrCreate(['email' => $email], ['institute_id' => $inst, 'name' => $name, 'password' => Hash::make('Cambiar.2026'), 'must_change_password' => false]);
        $u->roles()->syncWithoutDetaching([Models\Role::whereNull('institute_id')->where('slug', $role)->value('id')]);

        return $u;
    }

    private function seed(Models\Institute $inst): void
    {
        if (Models\Program::exists()) {
            return;
        }
        $this->staff($inst->id, 'secretaria@rioja.edu.pe', 'María Secretaria Académica', 'secretario-academico');
        $this->staff($inst->id, 'tesoreria@rioja.edu.pe', 'Carlos Tesorero', 'tesorero');
        $this->staff($inst->id, 'bienestar@rioja.edu.pe', 'Lucía Bienestar', 'bienestar');
        $this->staff($inst->id, 'mesadepartes@rioja.edu.pe', 'Pedro Mesa de Partes', 'mesa-partes');
        $this->staff($inst->id, 'biblioteca@rioja.edu.pe', 'Rosa Biblioteca', 'bibliotecario');
        $admin = Models\User::where('email', 'admin@rioja.edu.pe')->first();
        auth()->setUser($admin);

        $programs = [];
        foreach ([['APSTI', 'Arquitectura de Plataformas y Servicios de Tecnologías de la Información'], ['IA', 'Industrias Alimentarias'], ['PA', 'Producción Agropecuaria'], ['CONT', 'Contabilidad']] as [$c, $n]) {
            $programs[$c] = Models\Program::create(['code' => $c, 'name' => $n, 'semesters' => 6]);
        }
        $p = $programs['APSTI'];
        $plan = Models\StudyPlan::create(['program_id' => $p->id, 'name' => 'Plan 2023 APSTI', 'year' => 2023, 'resolution' => 'RD N° 123-2023', 'total_credits' => 120]);
        $m1 = Models\StudyModule::create(['study_plan_id' => $plan->id, 'number' => 1, 'name' => 'Soporte de TI y gestión de servicios']);
        $m2 = Models\StudyModule::create(['study_plan_id' => $plan->id, 'number' => 2, 'name' => 'Desarrollo de aplicaciones']);
        $udDefs = [
            [1, 'APS101', 'Fundamentos de programación', 4, $m1], [1, 'APS102', 'Arquitectura de computadoras', 3, $m1], [1, 'APS103', 'Comunicación oral', 2, $m1], [1, 'APS104', 'Ofimática', 3, $m1],
            [2, 'APS201', 'Programación orientada a objetos', 4, $m2], [2, 'APS202', 'Base de datos', 4, $m2], [2, 'APS203', 'Redes de comunicación', 3, $m2], [2, 'APS204', 'Inglés técnico', 2, $m2],
        ];
        $uds = [];
        foreach ($udDefs as [$sem, $code, $name, $cr, $mod]) {
            $uds[$code] = Models\DidacticUnit::create(['study_plan_id' => $plan->id, 'study_module_id' => $mod->id, 'code' => $code, 'name' => $name, 'semester' => $sem, 'credits' => $cr, 'theory_hours' => $cr * 16, 'practice_hours' => $cr * 16]);
        }
        $uds['APS201']->update(['prerequisite_id' => $uds['APS101']->id]);

        $y = now()->year;
        $p1 = Models\AcademicPeriod::create(['code' => "$y-I", 'starts_on' => "$y-03-23", 'ends_on' => "$y-07-24", 'status' => 'abierto']);
        $p2 = Models\AcademicPeriod::create(['code' => "$y-II", 'starts_on' => "$y-08-17", 'ends_on' => "$y-12-18", 'enrollment_starts_on' => "$y-08-01", 'enrollment_ends_on' => "$y-08-20", 'status' => 'planificado']);
        foreach ([[$p2, 'Inicio de clases', 'academico', "$y-08-17"], [$p2, 'Evaluación parcial', 'evaluacion', "$y-10-12"], [$p2, 'Fin del periodo', 'academico', "$y-12-18"], [$p2, 'Vencimiento cuota 2', 'pago', "$y-12-20"], [null, 'Matrícula ' . ($y + 1) . '-I', 'matricula', ($y + 1).'-03-02']] as [$per, $t, $type, $d]) {
            Models\CalendarEvent::create(['academic_period_id' => $per?->id, 'title' => $t, 'type' => $type, 'starts_on' => $d]);
        }

        $teachers = [];
        foreach ([['40000001', 'Juan', 'Pérez Ríos'], ['40000002', 'Ana', 'García Torres'], ['40000003', 'Luis', 'Vásquez Pinedo'], ['40000004', 'Elena', 'Ruiz Saavedra']] as $i => [$dni, $fn, $ln]) {
            $t = Models\Teacher::create(['dni' => $dni, 'first_name' => $fn, 'last_name' => $ln, 'institutional_email' => 'docente'.($i + 1).'@rioja.edu.pe', 'specialty' => 'Computación e informática', 'condition' => $i < 2 ? 'nombrado' : 'contratado']);
            \App\Crud\Hooks::teacherAccount($t->fresh());
            $t->refresh()->user->update(['password' => Hash::make('Cambiar.2026'), 'must_change_password' => false]);
            $teachers[] = $t->fresh();
        }

        $codes = app(CodeGenerator::class);
        $registra = app(RegistraService::class);
        $role = Models\Role::whereNull('institute_id')->where('slug', 'estudiante')->first();
        $names = [['Jhon', 'Tapullima Sangama'], ['Milagros', 'Del Águila Panduro'], ['Kevin', 'Ramírez Shapiama'], ['Sofía', 'Fasabi Tuanama'], ['Diego', 'Cenepo Amasifuen'], ['Lucero', 'Isuiza Satalaya'], ['Bryan', 'Pinchi Tapullima'], ['Ruth', 'Sangama Chujandama'], ['Anthony', 'Ríos Vela'], ['Karina', 'Torres Huamán'], ['Luis', 'Mego Cubas'], ['Yesenia', 'Pashanasi Guerra']];
        $students = [];
        foreach ($names as $i => [$fn, $ln]) {
            $s = Models\Student::create(['program_id' => $p->id, 'study_plan_id' => $plan->id, 'code' => $codes->studentCode($p, $y), 'dni' => (string) (70000001 + $i),
                'first_name' => $fn, 'last_name' => $ln, 'sex' => $i % 2 ? 'F' : 'M', 'birth_date' => '2005-0'.(($i % 9) + 1).'-15', 'admission_period' => "$y-I"]);
            $registra->ensureUser($s, $role);
            $students[] = $s->fresh();
        }
        $students[0]->user->update(['email' => 'estudiante1@rioja.edu.pe', 'password' => Hash::make('Cambiar.2026'), 'must_change_password' => false]);

        // Periodo I: grupo, carga, horarios, matrícula, evaluaciones, asistencia; cierre
        $g1 = Models\EnrollmentGroup::create(['academic_period_id' => $p1->id, 'program_id' => $p->id, 'study_plan_id' => $plan->id, 'semester' => 1, 'section' => 'A', 'shift' => 'mañana', 'capacity' => 40]);
        $enr = app(EnrollmentService::class);
        $grading = app(GradingService::class);
        foreach (['APS101', 'APS102', 'APS103', 'APS104'] as $i => $c) {
            $cs = Models\CourseSection::create(['academic_period_id' => $p1->id, 'enrollment_group_id' => $g1->id, 'didactic_unit_id' => $uds[$c]->id, 'teacher_id' => $teachers[$i % 4]->id, 'progress_percent' => 100]);
            Models\Schedule::create(['course_section_id' => $cs->id, 'weekday' => $i + 1, 'starts_at' => '08:00', 'ends_at' => '11:20', 'room' => 'Lab 0'.($i + 1)]);
        }
        foreach ($students as $s) {
            $enr->enroll($s, $g1);
        }
        foreach ($g1->courseSections as $cs) {
            foreach ([['Indicador de logro 1', 30], ['Indicador de logro 2', 30], ['Indicador de logro 3', 40]] as $k => [$n, $w]) {
                Models\EvaluationIndicator::create(['course_section_id' => $cs->id, 'name' => $n, 'weight' => $w, 'position' => $k + 1]);
            }
            $scores = [];
            foreach ($cs->enrollmentUnits as $j => $eu) {
                foreach ($cs->indicators()->get() as $ind) {
                    $scores[$eu->id][$ind->id] = min(20, 9 + (($j * 7 + $ind->id * 3 + $cs->id) % 12));
                }
            }
            $grading->saveScores($cs, $scores, $teachers[0]->user_id);
            foreach (range(0, 5) as $w) {
                $sess = Models\AttendanceSession::create(['course_section_id' => $cs->id, 'session_date' => now()->setDate($y, 4, 6)->addWeeks($w)->toDateString(), 'topic' => 'Sesión '.($w + 1)]);
                foreach ($cs->enrollmentUnits as $j => $eu) {
                    Models\Attendance::create(['attendance_session_id' => $sess->id, 'enrollment_unit_id' => $eu->id, 'status' => ($j + $w) % 9 === 0 ? 'F' : (($j + $w) % 7 === 0 ? 'T' : 'A')]);
                }
            }
            $grading->close($cs);
        }
        $p1->update(['status' => 'cerrado', 'closed_at' => now(), 'closed_by' => $admin->id]);
        $p2->update(['status' => 'abierto']);

        // Periodo II: grupo II-A, carga, matrícula, aula virtual
        $g2 = Models\EnrollmentGroup::create(['academic_period_id' => $p2->id, 'program_id' => $p->id, 'study_plan_id' => $plan->id, 'semester' => 2, 'section' => 'A', 'shift' => 'mañana', 'capacity' => 40]);
        foreach (['APS201', 'APS202', 'APS203', 'APS204'] as $i => $c) {
            $cs = Models\CourseSection::create(['academic_period_id' => $p2->id, 'enrollment_group_id' => $g2->id, 'didactic_unit_id' => $uds[$c]->id, 'teacher_id' => $teachers[$i % 4]->id, 'progress_percent' => 40 + $i * 10]);
            Models\Schedule::create(['course_section_id' => $cs->id, 'weekday' => $i + 1, 'starts_at' => '08:00', 'ends_at' => '11:20', 'room' => 'Lab 0'.($i + 1)]);
            foreach ([['Indicador de logro 1', 30], ['Indicador de logro 2', 30], ['Indicador de logro 3', 40]] as $k => [$n, $w]) {
                Models\EvaluationIndicator::create(['course_section_id' => $cs->id, 'name' => $n, 'weight' => $w, 'position' => $k + 1]);
            }
        }
        foreach ($students as $s) {
            try {
                $enr->enroll($s, $g2);
            } catch (\Illuminate\Validation\ValidationException) {
                // estudiantes sin prerrequisito aprobado quedan sin esa UD
                $e = Models\Enrollment::firstOrCreate(['academic_period_id' => $p2->id, 'student_id' => $s->id], ['enrollment_group_id' => $g2->id, 'semester' => 2, 'enrolled_on' => now()->toDateString()]);
                foreach ($g2->courseSections as $cs) {
                    try {
                        $enr->addUnit($e, $cs);
                    } catch (\Illuminate\Validation\ValidationException) {
                    }
                }
            }
        }
        $cs = $g2->courseSections()->first();
        $sec = Models\VcSection::create(['course_section_id' => $cs->id, 'type' => 'sesion', 'title' => 'Sesión 1: Clases y objetos', 'summary' => 'Conceptos fundamentales de POO.', 'position' => 1]);
        Models\VcResource::create(['vc_section_id' => $sec->id, 'title' => 'Guía oficial de PHP: clases y objetos', 'kind' => 'enlace', 'url' => 'https://www.php.net/manual/es/language.oop5.php', 'uploaded_by' => $teachers[0]->user_id]);
        $act = Models\VcActivity::create(['course_section_id' => $cs->id, 'vc_section_id' => $sec->id, 'type' => 'cuestionario', 'title' => 'Cuestionario POO', 'instructions' => 'Responda las preguntas.', 'max_score' => 20, 'max_attempts' => 2, 'evaluation_indicator_id' => $cs->indicators()->value('id')]);
        Models\VcQuestion::create(['vc_activity_id' => $act->id, 'type' => 'opcion', 'statement' => '¿Qué es una clase?', 'options' => ['Una plantilla para crear objetos', 'Una variable', 'Un bucle'], 'answer' => '0', 'points' => 2, 'position' => 1]);
        Models\VcQuestion::create(['vc_activity_id' => $act->id, 'type' => 'vf', 'statement' => 'Un objeto es una instancia de una clase.', 'answer' => 'V', 'points' => 2, 'position' => 2]);
        Models\VcActivity::create(['course_section_id' => $cs->id, 'vc_section_id' => $sec->id, 'type' => 'foro', 'title' => 'Foro de presentación', 'instructions' => 'Preséntate y comenta tus expectativas.', 'max_score' => 20]);
        Models\VcActivity::create(['course_section_id' => $cs->id, 'vc_section_id' => $sec->id, 'type' => 'tarea', 'title' => 'Tarea 1: diagrama de clases', 'instructions' => 'Suba su diagrama en PDF.', 'max_score' => 20, 'closes_at' => now()->addDays(14)]);

        // Tesorería
        $mat = Models\PaymentConcept::create(['code' => 'MAT', 'name' => 'Derecho de matrícula', 'amount' => 150]);
        $pen = Models\PaymentConcept::create(['code' => 'APA', 'name' => 'Cuota APAFA / servicios', 'amount' => 80]);
        Models\PaymentConcept::create(['code' => 'CERT', 'name' => 'Certificado de estudios', 'amount' => 35]);
        Models\PaymentConcept::create(['code' => 'CONST', 'name' => 'Constancia de estudios', 'amount' => 15]);
        $tr = app(TreasuryService::class);
        foreach ([[$mat, 'Única', 150, "$y-08-20"], [$pen, 'Cuota 1', 80, "$y-09-30"], [$pen, 'Cuota 2', 80, "$y-12-20"]] as [$c, $inst2, $amt, $due]) {
            $tr->generateDebts(Models\PaymentSchedule::create(['academic_period_id' => $p2->id, 'payment_concept_id' => $c->id, 'installment' => $inst2, 'amount' => $amt, 'due_on' => $due]));
        }
        $cashier = Models\User::where('email', 'tesoreria@rioja.edu.pe')->first();
        foreach (array_slice($students, 0, 8) as $s) {
            $d = $s->debts()->where('payment_concept_id', $mat->id)->first();
            $tr->issue($s, ['payment_method' => 'efectivo'], [['debt_id' => $d->id, 'payment_concept_id' => $mat->id, 'description' => $d->description, 'amount' => 150]], $cashier->id);
        }

        // Bolsa laboral y repositorio
        $co = Models\Company::create(['ruc' => '20123456789', 'name' => 'Selva Tech S.A.C.', 'sector' => 'Tecnología', 'contact_name' => 'RR.HH.', 'contact_email' => 'rrhh@selvatech.pe']);
        Models\JobOffer::create(['company_id' => $co->id, 'program_id' => $p->id, 'title' => 'Practicante de soporte TI', 'description' => 'Soporte a usuarios y mantenimiento de equipos.', 'requirements' => 'Estudiante desde III periodo.', 'contract_type' => 'practicas', 'location' => 'Rioja', 'vacancies' => 2, 'closes_on' => now()->addMonth()]);
        foreach ([['libro', 'Fundamentos de bases de datos', 'Silberschatz, Korth', 2019, 'https://openlibrary.org/'], ['video', 'Curso introductorio de redes', 'Cisco NetAcad', 2024, 'https://www.netacad.com/'], ['documento', 'Reglamento institucional', 'IESTP Rioja', $y, 'https://www.gob.pe/minedu']] as [$t, $ti, $au, $yr, $url]) {
            Models\RepositoryItem::create(['type' => $t, 'title' => $ti, 'authors' => $au, 'year' => $yr, 'url' => $url, 'program_id' => $p->id, 'access_level' => 'estudiante', 'created_by' => $admin->id]);
        }
        auth()->forgetUser();
    }
}
