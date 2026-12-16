<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Models\DidacticUnit;
use App\Models\Enrollment;
use App\Models\EnrollmentGroup;
use App\Models\EnrollmentUnit;
use App\Models\Institute;
use App\Models\Student;
use App\Services\EnrollmentService;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** TDR 5.2.2 Módulo de matrículas. */
class EnrollmentController extends Controller
{
    public function __construct(private Tenant $tenant, private EnrollmentService $service)
    {
        $this->middleware('can:matricula.gestionar')->except(['report', 'fichaPdf', 'generateSections']);
        $this->middleware('can:matricula.reportes')->only('report');
    }

    public function index(Request $request)
    {
        $periods = AcademicPeriod::orderByDesc('code')->get();
        $periodId = $request->integer('period') ?: $periods->firstWhere('status', 'abierto')?->id ?? $periods->first()?->id;
        $groups = EnrollmentGroup::with('program')->withCount(['enrollments' => fn ($q) => $q->where('status', 'matriculado')])
            ->where('academic_period_id', $periodId)->orderBy('program_id')->orderBy('semester')->get();
        $rows = Enrollment::with(['student.program', 'group'])->where('academic_period_id', $periodId)
            ->when($request->group, fn ($q, $g) => $q->where('enrollment_group_id', $g))
            ->when($request->q, fn ($q, $s) => $q->whereHas('student', fn ($w) => $w->where('dni', $s)->orWhere('code', $s)->orWhere('last_name', 'like', "%$s%")))
            ->latest()->paginate(30)->withQueryString();

        return view('enrollments.index', compact('periods', 'periodId', 'groups', 'rows'));
    }

    /** Matrícula individual. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'student_code' => 'required|string|max:30',
            'enrollment_group_id' => ['required', Rule::exists('enrollment_groups', 'id')->where('institute_id', $this->tenant->id())],
            'type' => 'required|in:regular,extemporanea,rezagado',
        ]);
        $student = Student::where('code', $data['student_code'])->orWhere('dni', $data['student_code'])->first();
        if (! $student) {
            return back()->withInput()->withErrors(['student_code' => 'Estudiante no encontrado (código o DNI).']);
        }
        $enrollment = $this->service->enroll($student, EnrollmentGroup::findOrFail($data['enrollment_group_id']), ['type' => $data['type']]);

        return redirect()->route('enrollments.show', $enrollment)->with('ok', 'Matrícula registrada.');
    }

    /** Matrícula en bloque: varios estudiantes a un grupo. */
    public function bulkForm(EnrollmentGroup $group)
    {
        $enrolled = Enrollment::where('academic_period_id', $group->academic_period_id)->pluck('student_id');
        $candidates = Student::where('program_id', $group->program_id)->where('status', 'activo')->whereNotIn('id', $enrolled)->orderBy('last_name')->get();

        return view('enrollments.bulk', ['group' => $group->load('program', 'period'), 'candidates' => $candidates]);
    }

    public function bulkStore(Request $request, EnrollmentGroup $group)
    {
        $ids = $request->validate(['students' => 'required|array|min:1', 'students.*' => 'integer'])['students'];
        $ok = 0;
        $errors = [];
        foreach (Student::whereIn('id', $ids)->get() as $student) { // global scope: solo del IESTP
            try {
                $this->service->enroll($student, $group, ['type' => $request->input('type', 'regular')]);
                $ok++;
            } catch (ValidationException $e) {
                $errors[] = collect($e->errors())->flatten()->first();
            }
        }

        return redirect()->route('enrollments.index', ['period' => $group->academic_period_id, 'group' => $group->id])
            ->with('ok', "$ok estudiante(s) matriculados.")->with('warn', implode("\n", $errors) ?: null);
    }

    public function show(Enrollment $enrollment)
    {
        $enrollment->load(['student.program', 'period', 'group', 'units.courseSection.unit', 'units.courseSection.teacher', 'units.courseSection.group']);
        $available = CourseSection::with(['unit', 'group'])->where('academic_period_id', $enrollment->academic_period_id)
            ->whereIn('didactic_unit_id', DidacticUnit::where('study_plan_id', $enrollment->student->study_plan_id)->pluck('id'))
            ->whereNotIn('id', $enrollment->units->pluck('course_section_id'))->get();

        return view('enrollments.show', ['e' => $enrollment, 'available' => $available]);
    }

    public function addUnit(Request $request, Enrollment $enrollment)
    {
        $data = $request->validate(['course_section_id' => ['required', Rule::exists('course_sections', 'id')->where('institute_id', $this->tenant->id())]]);
        $this->service->addUnit($enrollment, CourseSection::findOrFail($data['course_section_id']));

        return back()->with('ok', 'Unidad didáctica agregada.');
    }

    public function withdrawUnit(Request $request, EnrollmentUnit $unit)
    {
        $data = $request->validate(['type' => 'required|in:parcial,reglamento', 'reason' => 'required|string|max:255']);
        $this->service->withdrawUnit($unit, $data['type'], $data['reason']);

        return back()->with('ok', 'Retiro registrado.');
    }

    public function withdrawTotal(Request $request, Enrollment $enrollment)
    {
        $this->service->withdrawTotal($enrollment, $request->validate(['reason' => 'required|string|max:255'])['reason']);

        return back()->with('ok', 'Retiro total registrado.');
    }

    /** Ficha de matrícula (PDF imprimible). */
    public function fichaPdf(Enrollment $enrollment)
    {
        $u = auth()->user();
        abort_unless($u->hasPermission('matricula.gestionar') || $u->student?->id === $enrollment->student_id, 403);
        $enrollment->load(['student.program', 'period', 'group', 'units.courseSection.unit', 'units.courseSection.teacher', 'units.courseSection.schedules']);

        return Pdf::loadView('pdf.ficha', ['e' => $enrollment, 'inst' => Institute::find($enrollment->institute_id)])->stream("ficha-{$enrollment->student->code}.pdf");
    }

    /** Reportes y estadísticas de matrícula. */
    public function report(Request $request)
    {
        $periods = AcademicPeriod::orderByDesc('code')->get();
        $periodId = $request->integer('period') ?: $periods->first()?->id;
        $base = Enrollment::query()->where('enrollments.academic_period_id', $periodId)->join('students', 'students.id', '=', 'enrollments.student_id')
            ->join('programs', 'programs.id', '=', 'students.program_id');
        $byProgram = (clone $base)->selectRaw("programs.name programa, enrollments.semester, SUM(enrollments.status='matriculado') matriculados, SUM(enrollments.status='retiro_total') retirados, SUM(students.sex='M' AND enrollments.status='matriculado') m, SUM(students.sex='F' AND enrollments.status='matriculado') f")
            ->groupBy('programs.name', 'enrollments.semester')->orderBy('programs.name')->orderBy('enrollments.semester')->get();
        $byType = (clone $base)->selectRaw('enrollments.type, enrollments.source, COUNT(*) n')->groupBy('enrollments.type', 'enrollments.source')->get();
        $withdrawals = EnrollmentUnit::query()->whereHas('enrollment', fn ($q) => $q->where('academic_period_id', $periodId))
            ->where('status', 'retirado')->selectRaw('withdrawal_type, COUNT(*) n')->groupBy('withdrawal_type')->pluck('n', 'withdrawal_type');

        return view('enrollments.report', compact('periods', 'periodId', 'byProgram', 'byType', 'withdrawals'));
    }

    /** Genera las secciones (UD) del plan para el periodo académico del grupo. */
    public function generateSections(EnrollmentGroup $group)
    {
        abort_unless(auth()->user()->hasPermission('academico.carga'), 403);
        $n = 0;
        DB::transaction(function () use ($group, &$n) {
            foreach (DidacticUnit::where('study_plan_id', $group->study_plan_id)->where('semester', $group->semester)->get() as $u) {
                $cs = CourseSection::firstOrCreate(['enrollment_group_id' => $group->id, 'didactic_unit_id' => $u->id], ['academic_period_id' => $group->academic_period_id]);
                $n += $cs->wasRecentlyCreated ? 1 : 0;
            }
        });

        return back()->with('ok', "$n unidad(es) didáctica(s) generadas para el grupo. Asigne docentes en Carga académica.");
    }
}
