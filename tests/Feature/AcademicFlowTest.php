<?php

namespace Tests\Feature;

use App\Models;
use App\Services\EnrollmentService;
use App\Services\GradingService;
use App\Support\Tenant;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcademicFlowTest extends TestCase
{
    private function inRioja(callable $fn)
    {
        return app(Tenant::class)->runAs(Models\Institute::where('code', 'RIOJA')->value('id'), $fn);
    }

    public function test_admission_admit_generates_student_code_and_account(): void
    {
        $this->as('secretaria@rioja.edu.pe');
        [$period, $program] = $this->inRioja(fn () => [Models\AcademicPeriod::where('status', 'abierto')->first(), Models\Program::where('code', 'APSTI')->first()]);
        $this->post(route('admissions.store'), ['academic_period_id' => $period->id, 'program_id' => $program->id, 'type' => 'ordinario', 'dni' => '71234567',
            'first_name' => 'Nuevo', 'last_name' => 'Postulante', 'sex' => 'M', 'status' => 'inscrito'])->assertRedirect();
        $adm = $this->inRioja(fn () => Models\Admission::where('dni', '71234567')->first());
        $this->post(route('admissions.admit', $adm))->assertSessionHas('ok');
        $student = $this->inRioja(fn () => Models\Student::where('dni', '71234567')->first());
        $this->assertNotNull($student);
        $this->assertStringContainsString('APSTI', $student->code);
        $this->assertNotNull($student->user_id);
        $this->assertTrue($student->user->hasRole('estudiante'));
    }

    public function test_reentry_requires_previous_student(): void
    {
        $this->as('secretaria@rioja.edu.pe');
        [$period, $program] = $this->inRioja(fn () => [Models\AcademicPeriod::where('status', 'abierto')->first(), Models\Program::first()]);
        $this->post(route('admissions.store'), ['academic_period_id' => $period->id, 'program_id' => $program->id, 'type' => 'reingreso', 'dni' => '79999999',
            'first_name' => 'A', 'last_name' => 'B', 'status' => 'inscrito'])->assertSessionHasErrors('dni');
    }

    public function test_enrollment_rules_duplicate_and_closed_period(): void
    {
        $this->inRioja(function () {
            $svc = app(EnrollmentService::class);
            $closedGroup = Models\EnrollmentGroup::whereHas('period', fn ($q) => $q->where('status', 'cerrado'))->first();
            $openGroup = Models\EnrollmentGroup::whereHas('period', fn ($q) => $q->where('status', 'abierto'))->first();
            $s = Models\Student::first();
            try {
                $svc->enroll($s, $closedGroup);
                $this->fail('Debe impedir matrícula en periodo cerrado');
            } catch (ValidationException) {
            }
            try {
                $svc->enroll($s, $openGroup);
                $this->fail('Debe impedir matrícula duplicada');
            } catch (ValidationException) {
            }
            $this->assertTrue(true);
        });
    }

    public function test_grading_weighted_average_close_and_lock(): void
    {
        $this->actingAs($this->user('admin@rioja.edu.pe'));
        $this->inRioja(function () {
            $cs = Models\CourseSection::where('grades_closed', false)->first();
            $inds = $cs->indicators()->orderBy('position')->get(); // 30/30/40
            $eu = $cs->enrollmentUnits()->first();
            $g = app(GradingService::class);
            $g->saveScores($cs, [$eu->id => [$inds[0]->id => 10, $inds[1]->id => 14, $inds[2]->id => 15]], 1);
            // 10*.3 + 14*.3 + 15*.4 = 13.2 -> 13 aprobado (nota mínima 13)
            $this->assertEquals(13, (float) $eu->fresh()->final_grade);
            $this->assertTrue($eu->fresh()->approved);
            $g->saveScores($cs, [$eu->id => [$inds[2]->id => 12]], 1); // 3+4.2+4.8=12 desaprobado
            $this->assertFalse($eu->fresh()->approved);
            try {
                $g->saveScores($cs, [$eu->id => [$inds[0]->id => 25]], 1);
                $this->fail('Nota fuera de rango');
            } catch (ValidationException) {
            }
            try {
                $g->close($cs);
                $this->fail('No debe cerrar con notas incompletas');
            } catch (ValidationException) {
            }
            $closed = Models\CourseSection::where('grades_closed', true)->first();
            try {
                $g->saveScores($closed, [], 1);
                $this->fail('Notas cerradas no editables');
            } catch (ValidationException) {
            }
        });
    }

    public function test_teacher_cannot_grade_other_teachers_section(): void
    {
        $other = $this->inRioja(fn () => Models\CourseSection::whereHas('teacher', fn ($q) => $q->where('institutional_email', '!=', 'docente1@rioja.edu.pe'))->first());
        $this->as('docente1@rioja.edu.pe')->get(route('teacher.grades', $other))->assertForbidden();
        $this->as('docente1@rioja.edu.pe')->post(route('teacher.grades.store', $other), ['scores' => []])->assertForbidden();
    }

    public function test_attendance_and_justification_flow(): void
    {
        [$cs, $teacher] = $this->inRioja(function () {
            $cs = Models\CourseSection::where('grades_closed', false)->whereHas('teacher')->first();

            return [$cs, $cs->teacher];
        });
        $this->as($teacher->institutional_email);
        $eus = $this->inRioja(fn () => $cs->enrollmentUnits()->where('status', 'matriculado')->with('enrollment.student')->get());
        $status = $eus->mapWithKeys(fn ($e) => [$e->id => 'A'])->all();
        $status[$eus[0]->id] = 'F';
        $date = today()->subDay()->toDateString();
        $this->post(route('teacher.attendance.store', $cs), ['session_date' => $date, 'topic' => 'Tema', 'status' => $status])->assertRedirect();
        $this->assertDatabaseHas('attendances', ['enrollment_unit_id' => $eus[0]->id, 'status' => 'F']);
        // justificación por docente y aprobación
        $this->post(route('justifications.store'), ['student_code' => $eus[0]->enrollment->student->code, 'course_section_id' => $cs->id, 'from_date' => $date, 'to_date' => $date, 'reason' => 'Cita médica'])->assertSessionHas('ok');
        $j = $this->inRioja(fn () => Models\AbsenceJustification::latest('id')->first());
        $this->assertSame('docente', $j->origin);
        $this->post(route('justifications.review', $j), ['decision' => 'aprobada'])->assertSessionHas('ok');
        $this->assertDatabaseHas('attendances', ['enrollment_unit_id' => $eus[0]->id, 'status' => 'J']);
    }

    public function test_withdrawal_partial_and_total(): void
    {
        $this->as('secretaria@rioja.edu.pe');
        $e = $this->inRioja(fn () => Models\Enrollment::whereHas('period', fn ($q) => $q->where('status', 'abierto'))->with('units')->first());
        $this->post(route('enrollments.withdraw-unit', $e->units[0]), ['type' => 'parcial', 'reason' => 'Trabajo'])->assertSessionHas('ok');
        $this->assertDatabaseHas('enrollment_units', ['id' => $e->units[0]->id, 'status' => 'retirado', 'withdrawal_type' => 'parcial']);
        $this->post(route('enrollments.withdraw-total', $e), ['reason' => 'Viaje'])->assertSessionHas('ok');
        $this->assertDatabaseHas('enrollments', ['id' => $e->id, 'status' => 'retiro_total']);
    }

    public function test_period_close_blocks_when_sections_open(): void
    {
        $this->as('secretaria@rioja.edu.pe');
        $p = $this->inRioja(fn () => Models\AcademicPeriod::where('status', 'abierto')->first());
        $this->post(route('periods.close', $p))->assertSessionHasErrors('close');
        $this->post(route('periods.close', $p), ['force' => 1])->assertSessionHas('ok');
        $this->assertSame('cerrado', $p->fresh()->status);
    }

    public function test_quiz_autograde_syncs_to_indicator(): void
    {
        $act = $this->inRioja(fn () => Models\VcActivity::where('type', 'cuestionario')->with('questions')->first());
        $this->as('estudiante1@rioja.edu.pe');
        $answers = $act->questions->mapWithKeys(fn ($q) => [$q->id => $q->answer])->all();
        $this->post(route('aula.submit', $act), ['answers' => $answers])->assertSessionHas('ok');
        $sub = $this->inRioja(fn () => Models\VcSubmission::where('vc_activity_id', $act->id)->first());
        $this->assertEquals(20, (float) $sub->score);
        $this->assertDatabaseHas('grades', ['evaluation_indicator_id' => $act->evaluation_indicator_id, 'score' => 20]);
    }

    public function test_registra_import_dry_run_and_commit(): void
    {
        $this->as('secretaria@rioja.edu.pe');
        $period = $this->inRioja(fn () => Models\AcademicPeriod::where('status', 'abierto')->first());
        $csv = "NUMERO DOCUMENTO,APELLIDO PATERNO,APELLIDO MATERNO,NOMBRES,SEXO,FECHA NACIMIENTO,CODIGO PROGRAMA,PERIODO ACADEMICO,SECCION\n"
            ."72000001,Vela,Ríos,Ana,F,15/03/2006,APSTI,I,A\n72000002,Soto,Paz,Juan,M,20/05/2005,APSTI,I,A\n12,Mal,Dato,X,M,,APSTI,I,A\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('registra.csv', $csv);
        $this->post(route('registra.import'), ['academic_period_id' => $period->id, 'file' => $file, 'dry_run' => 1])->assertSessionHas('result');
        $this->assertDatabaseMissing('students', ['dni' => '72000001']);
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('registra.csv', $csv);
        $res = $this->post(route('registra.import'), ['academic_period_id' => $period->id, 'file' => $file]);
        $r = $res->getSession()->get('result');
        $this->assertSame(2, $r['created_students']);
        $this->assertCount(1, $r['errors'], json_encode($r['errors'], JSON_UNESCAPED_UNICODE));
        $this->assertDatabaseHas('enrollments', ['source' => 'registra']);
    }

    public function test_history_migration_creates_closed_period_and_record(): void
    {
        $this->as('secretaria@rioja.edu.pe');
        $open = $this->inRioja(fn () => Models\AcademicPeriod::where('status', 'abierto')->value('code'));
        $csv = "DNI,PERIODO,CODIGO UD,NOTA FINAL,SEMESTRE\n"
            ."70000001,2024-II,APS101,14.5,I\n70000001,2024-II,APS104,09,I\n"
            ."99999999,2024-II,APS101,15,I\n70000001,2024-II,NOEXISTE,15,I\n70000001,2024-II,APS102,21,I\n70000001,$open,APS102,15,I\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('historico.csv', $csv);
        $r = $this->post(route('registra.history'), ['file' => $file])->getSession()->get('history');
        $this->assertSame(2, $r['imported'], json_encode($r, JSON_UNESCAPED_UNICODE));
        $this->assertSame(1, $r['created_periods']);
        $this->assertCount(4, $r['errors']);
        $this->inRioja(function () {
            $p = Models\AcademicPeriod::where('code', '2024-II')->firstOrFail();
            $this->assertSame('cerrado', $p->status);
            $e = Models\Enrollment::where('academic_period_id', $p->id)->where('source', 'migracion')->firstOrFail();
            $grades = $e->units()->with('courseSection.unit')->get()->mapWithKeys(fn ($u) => [$u->courseSection->unit->code => [(int) $u->final_grade, $u->approved]]);
            $this->assertEquals([15, true], $grades['APS101']); // 14.5 redondea a 15
            $this->assertEquals([9, false], $grades['APS104']);
        });
        // idempotente: re-importar actualiza
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('historico.csv', "DNI,PERIODO,CODIGO UD,NOTA FINAL\n70000001,2024-II,APS104,13\n");
        $r = $this->post(route('registra.history'), ['file' => $file])->getSession()->get('history');
        $this->assertSame(['imported' => 0, 'updated' => 1], ['imported' => $r['imported'], 'updated' => $r['updated']]);
    }

    public function test_grade_rectification_reopen_is_audited_and_blocked_in_closed_period(): void
    {
        $this->as('secretaria@rioja.edu.pe');
        [$open, $closed] = $this->inRioja(function () {
            $closedPeriod = Models\AcademicPeriod::where('status', 'cerrado')->firstOrFail();
            $openPeriod = Models\AcademicPeriod::where('status', '!=', 'cerrado')->firstOrFail();
            $o = Models\CourseSection::where('academic_period_id', $openPeriod->id)->firstOrFail();
            $o->update(['grades_closed' => true]);

            return [$o, Models\CourseSection::where('academic_period_id', $closedPeriod->id)->firstOrFail()];
        });
        $this->post(route('reports.reopen', $open), ['reason' => 'corto'])->assertSessionHasErrors('reason');
        $this->post(route('reports.reopen', $open), ['reason' => 'Error de digitación en el indicador 2'])->assertSessionHas('ok');
        $this->assertFalse((bool) $open->fresh()->grades_closed);
        $this->assertDatabaseHas('audit_logs', ['action' => 'reabrir_notas', 'auditable_id' => $open->id]);
        $this->post(route('reports.reopen', $closed), ['reason' => 'Intento sobre periodo cerrado'])->assertSessionHasErrors('grades');
        $this->assertTrue((bool) $closed->fresh()->grades_closed);
        $this->as('docente1@rioja.edu.pe');
        $this->post(route('reports.reopen', $open), ['reason' => 'Docente intentando reabrir'])->assertForbidden();
    }
}
