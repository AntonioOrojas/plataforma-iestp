<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\CourseSection;
use App\Models\EvaluationIndicator;
use App\Models\Institute;
use App\Services\EnrollmentService;
use App\Services\GradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** TDR 5.2.4 Módulo docente. */
class TeacherController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:docente.portal')->only('index');
    }

    /** Docente asignado o personal académico con permiso de carga. */
    public static function authorizeSection(CourseSection $cs): void
    {
        $u = auth()->user();
        abort_unless(($u->teacher && $u->teacher->id === $cs->teacher_id) || $u->hasPermission('academico.carga'), 403);
    }

    public function index(Request $request)
    {
        $teacher = $request->user()->teacher;
        abort_unless($teacher !== null, 403, 'Su usuario no está vinculado a un docente.');
        $sections = CourseSection::with(['period', 'group.program', 'unit', 'schedules'])->withCount(['enrollmentUnits' => fn ($q) => $q->where('status', 'matriculado')])
            ->where('teacher_id', $teacher->id)->get()->sortByDesc(fn ($c) => $c->period->code)->groupBy(fn ($c) => $c->period->code);

        return view('teacher.index', compact('sections', 'teacher'));
    }

    public function show(CourseSection $section)
    {
        self::authorizeSection($section);
        $section->load(['period', 'group.program', 'unit', 'teacher', 'schedules', 'indicators' => fn ($q) => $q->orderBy('position')]);
        $students = $section->enrollmentUnits()->with('enrollment.student')->get()->sortBy('enrollment.student.last_name');
        $sessions = $section->attendanceSessions()->withCount(['attendances as absences' => fn ($q) => $q->where('status', 'F')])->orderByDesc('session_date')->get();

        return view('teacher.show', compact('section', 'students', 'sessions'));
    }

    // ---------- Asistencia ----------
    public function attendanceForm(Request $request, CourseSection $section)
    {
        self::authorizeSection($section);
        $date = $request->date('date') ?? today();
        $session = AttendanceSession::firstOrNew(['course_section_id' => $section->id, 'session_date' => $date->toDateString()]);
        $marks = $session->exists ? $session->attendances()->get()->keyBy('enrollment_unit_id') : collect();
        $students = $section->enrollmentUnits()->where('status', 'matriculado')->with('enrollment.student')->get()->sortBy('enrollment.student.last_name');

        return view('teacher.attendance', compact('section', 'session', 'marks', 'students', 'date'));
    }

    public function attendanceStore(Request $request, CourseSection $section)
    {
        self::authorizeSection($section);
        abort_if($section->period->status === 'cerrado', 422, 'Periodo cerrado.');
        $data = $request->validate([
            'session_date' => 'required|date|before_or_equal:today', 'topic' => 'nullable|string|max:255',
            'status' => 'required|array', 'status.*' => 'in:A,T,J,F', 'note' => 'nullable|array', 'note.*' => 'nullable|string|max:255',
        ]);
        $valid = $section->enrollmentUnits()->where('status', 'matriculado')->pluck('id')->all();
        DB::transaction(function () use ($section, $data, $valid) {
            $s = AttendanceSession::updateOrCreate(['course_section_id' => $section->id, 'session_date' => $data['session_date']], ['topic' => $data['topic'] ?? null]);
            foreach ($data['status'] as $euId => $st) {
                if (in_array((int) $euId, $valid, true)) {
                    Attendance::updateOrCreate(['attendance_session_id' => $s->id, 'enrollment_unit_id' => $euId], ['status' => $st, 'note' => $data['note'][$euId] ?? null]);
                }
            }
        });

        return redirect()->route('teacher.show', $section)->with('ok', 'Asistencia registrada.');
    }

    // ---------- Evaluaciones por indicadores ----------
    public function indicatorsStore(Request $request, CourseSection $section, GradingService $grading)
    {
        self::authorizeSection($section);
        $grading->assertEditable($section);
        $request->merge(['indicators' => array_values(array_filter((array) $request->input('indicators'), fn ($i) => trim((string) ($i['name'] ?? '')) !== ''))]);
        $data = $request->validate(['indicators' => 'required|array|min:1', 'indicators.*.name' => 'required|string|max:255', 'indicators.*.weight' => 'required|numeric|min:1|max:100', 'indicators.*.id' => 'nullable|integer']);
        if (abs(collect($data['indicators'])->sum('weight') - 100) > 0.01) {
            return back()->withErrors(['indicators' => 'La suma de pesos de los indicadores debe ser 100%.']);
        }
        DB::transaction(function () use ($section, $data, $grading) {
            $keep = [];
            foreach (array_values($data['indicators']) as $i => $ind) {
                $m = ! empty($ind['id']) ? $section->indicators()->findOrFail($ind['id']) : new EvaluationIndicator(['course_section_id' => $section->id]);
                $m->fill(['name' => $ind['name'], 'weight' => $ind['weight'], 'position' => $i + 1])->save();
                $keep[] = $m->id;
            }
            $section->indicators()->whereNotIn('id', $keep)->delete();
            $grading->recompute($section);
        });

        return back()->with('ok', 'Indicadores de evaluación guardados.');
    }

    public function gradesForm(CourseSection $section)
    {
        self::authorizeSection($section);
        $section->load(['indicators' => fn ($q) => $q->orderBy('position'), 'unit', 'group.program', 'period']);
        $students = $section->enrollmentUnits()->where('status', 'matriculado')->with(['enrollment.student', 'grades'])->get()->sortBy('enrollment.student.last_name');

        return view('teacher.grades', ['section' => $section, 'students' => $students, 'passing' => Institute::find($section->institute_id)->setting('passing_grade')]);
    }

    public function gradesStore(Request $request, CourseSection $section, GradingService $grading)
    {
        self::authorizeSection($section);
        $request->validate(['scores' => 'array', 'scores.*' => 'array', 'scores.*.*' => 'nullable|numeric|between:0,20']);
        $grading->saveScores($section, $request->input('scores', []), $request->user()->id);
        if ($request->boolean('close')) {
            $grading->close($section);

            return redirect()->route('teacher.show', $section)->with('ok', 'Notas cerradas. El acta oficial está disponible.');
        }

        return back()->with('ok', 'Notas guardadas.');
    }

    public function progress(Request $request, CourseSection $section)
    {
        self::authorizeSection($section);
        $section->update($request->validate(['progress_percent' => 'required|integer|between:0,100']));

        return back()->with('ok', 'Avance curricular actualizado.');
    }

    /** Estudiantes que superan el límite de inasistencias (para retiro por reglamento). */
    public function absenceRisk(CourseSection $section, EnrollmentService $svc)
    {
        self::authorizeSection($section);
        $max = (float) Institute::find($section->institute_id)->setting('max_absence_percent');

        return view('teacher.absence-risk', ['section' => $section, 'rows' => $svc->studentsOverAbsenceLimit($section, $max), 'max' => $max]);
    }
}
