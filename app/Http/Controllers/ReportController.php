<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\EnrollmentUnit;
use App\Models\Institute;
use App\Models\Program;
use App\Models\Student;
use App\Services\AcademicRecordService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** TDR 5.2.3.5: orden de mérito, actas oficiales/auxiliares, boleta de notas, reportes y estadísticas. */
class ReportController extends Controller
{
    private function inst(): Institute
    {
        return Institute::findOrFail(app(\App\Support\Tenant::class)->id());
    }

    private function canStudent(Student $s): void
    {
        $u = auth()->user();
        abort_unless($u->hasPermission('academico.actas') || $u->student?->id === $s->id, 403);
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('academico.actas') || auth()->user()->hasPermission('academico.reportes'), 403);
        $periods = AcademicPeriod::orderByDesc('code')->get();
        $periodId = $request->integer('period') ?: $periods->first()?->id;
        $sections = CourseSection::with(['unit', 'group.program', 'teacher'])->where('academic_period_id', $periodId)
            ->withCount(['enrollmentUnits as enrolled' => fn ($q) => $q->where('status', 'matriculado'),
                'enrollmentUnits as approved' => fn ($q) => $q->where('approved', true),
                'enrollmentUnits as failed' => fn ($q) => $q->where('approved', false)])
            ->get()->sortBy(fn ($c) => $c->group->program->code.$c->group->semester.$c->group->section.$c->unit->code);

        return view('reports.index', ['periods' => $periods, 'periodId' => $periodId, 'sections' => $sections,
            'programs' => Program::orderBy('name')->get()]);
    }

    /** Rectificación de notas: reabre el registro de la UD (motivo obligatorio, auditado). */
    public function reopen(Request $request, CourseSection $section, \App\Services\GradingService $grading)
    {
        abort_unless(auth()->user()->hasPermission('academico.actas'), 403);
        $data = $request->validate(['reason' => 'required|string|min:10|max:500']);
        try {
            $grading->reopen($section, $data['reason']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('ok', 'Registro de notas reabierto para rectificación.');
    }

    /** Acta oficial de evaluación (promedios finales). Solo con notas cerradas. */
    public function acta(CourseSection $section)
    {
        TeacherController::authorizeSection($section);
        abort_unless($section->grades_closed, 422, 'El acta oficial se emite al cerrar las notas.');

        return $this->sectionPdf($section, 'pdf.acta', 'acta-oficial');
    }

    /** Acta auxiliar: detalle por indicador y % de asistencia. */
    public function actaAux(CourseSection $section)
    {
        TeacherController::authorizeSection($section);

        return $this->sectionPdf($section, 'pdf.acta-aux', 'acta-auxiliar', 'landscape');
    }

    private function sectionPdf(CourseSection $section, string $view, string $name, string $orientation = 'portrait')
    {
        $section->load(['unit.module', 'group.program', 'period', 'teacher', 'indicators' => fn ($q) => $q->orderBy('position')]);
        $sessions = $section->attendanceSessions()->count();
        $rows = $section->enrollmentUnits()->with(['enrollment.student', 'grades'])
            ->withCount(['attendances as present' => fn ($q) => $q->whereIn('status', ['A', 'T', 'J'])])
            ->get()->sortBy('enrollment.student.last_name')->values();

        return Pdf::loadView($view, ['s' => $section, 'rows' => $rows, 'sessions' => $sessions, 'inst' => $this->inst(), 'passing' => $this->inst()->setting('passing_grade')])
            ->setPaper('a4', $orientation)->stream("$name-{$section->unit->code}.pdf");
    }

    /** Boleta de notas del estudiante en un periodo. */
    public function boleta(Enrollment $enrollment)
    {
        $this->canStudent($enrollment->student);
        $enrollment->load(['student.program', 'period', 'group', 'units.courseSection.unit', 'units.courseSection.teacher']);

        return Pdf::loadView('pdf.boleta', ['e' => $enrollment, 'inst' => $this->inst(), 'avg' => $enrollment->student->weightedAverage($enrollment->academic_period_id), 'passing' => $this->inst()->setting('passing_grade')])
            ->stream("boleta-{$enrollment->student->code}-{$enrollment->period->code}.pdf");
    }

    public function record(Student $student, AcademicRecordService $svc)
    {
        $this->canStudent($student);
        $student->load('program', 'studyPlan');

        return Pdf::loadView('pdf.record', ['s' => $student, 'record' => $svc->record($student), 'progress' => $svc->progress($student), 'avg' => $student->weightedAverage(), 'inst' => $this->inst()])
            ->stream("record-{$student->code}.pdf");
    }

    /** Orden de mérito por programa y periodo académico (promedio ponderado por créditos). */
    public function merit(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('academico.actas'), 403);
        $data = $request->validate(['period' => 'required|integer', 'program' => 'required|integer', 'semester' => 'nullable|integer|between:1,10']);
        $period = AcademicPeriod::findOrFail($data['period']);
        $program = Program::findOrFail($data['program']);
        $rows = EnrollmentUnit::query()
            ->join('enrollments', 'enrollments.id', '=', 'enrollment_units.enrollment_id')
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->join('course_sections', 'course_sections.id', '=', 'enrollment_units.course_section_id')
            ->join('didactic_units', 'didactic_units.id', '=', 'course_sections.didactic_unit_id')
            ->where('enrollments.academic_period_id', $period->id)->where('students.program_id', $program->id)
            ->where('enrollments.status', 'matriculado')->where('enrollment_units.status', 'matriculado')
            ->when($data['semester'] ?? null, fn ($q, $s) => $q->where('enrollments.semester', $s))
            ->groupBy('students.id', 'students.code', 'students.last_name', 'students.first_name', 'enrollments.semester')
            ->selectRaw('students.code, students.last_name, students.first_name, enrollments.semester,
                ROUND(SUM(enrollment_units.final_grade * didactic_units.credits) / NULLIF(SUM(CASE WHEN enrollment_units.final_grade IS NOT NULL THEN didactic_units.credits END),0), 2) AS promedio,
                SUM(didactic_units.credits) AS creditos, SUM(enrollment_units.approved = 0) AS desaprobadas, SUM(enrollment_units.final_grade IS NULL) AS pendientes')
            ->orderByDesc('promedio')->get();
        $view = ['rows' => $rows, 'period' => $period, 'program' => $program, 'semester' => $data['semester'] ?? null, 'inst' => $this->inst()];
        if ($request->query('pdf')) {
            return Pdf::loadView('pdf.merit', $view)->stream("orden-merito-{$program->code}-{$period->code}.pdf");
        }

        return view('reports.merit', $view);
    }
}
