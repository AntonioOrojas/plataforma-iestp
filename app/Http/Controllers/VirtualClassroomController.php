<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\EnrollmentUnit;
use App\Models\Grade;
use App\Models\VcActivity;
use App\Models\VcForumPost;
use App\Models\VcQuestion;
use App\Models\VcResource;
use App\Models\VcSection;
use App\Models\VcSubmission;
use App\Services\FileUploadService;
use App\Services\GradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** TDR 5.2.4 / 5.2.9 Aula virtual: gestión de contenidos, actividades, seguimiento y reportes. */
class VirtualClassroomController extends Controller
{
    public function __construct(private FileUploadService $files) {}

    // ---------- Autorización ----------
    private function role(CourseSection $cs): string
    {
        $u = auth()->user();
        if ($u->teacher && $u->teacher->id === $cs->teacher_id) {
            return 'teacher';
        }
        if ($u->student && $this->enrollmentUnit($cs)) {
            return 'student';
        }
        if ($u->hasPermission('aula.seguimiento') || $u->hasPermission('academico.carga')) {
            return 'monitor';
        }
        abort(403);
    }

    private function enrollmentUnit(CourseSection $cs): ?EnrollmentUnit
    {
        $sid = auth()->user()->student?->id;

        return $sid ? $cs->enrollmentUnits()->where('status', 'matriculado')->whereHas('enrollment', fn ($q) => $q->where('student_id', $sid))->first() : null;
    }

    private function teacherOnly(CourseSection $cs): void
    {
        abort_unless($this->role($cs) === 'teacher' || auth()->user()->hasPermission('academico.carga'), 403);
    }

    // ---------- Navegación ----------
    public function index(Request $request)
    {
        $u = $request->user();
        $sections = collect();
        if ($u->student) {
            $sections = CourseSection::with(['unit', 'teacher', 'period', 'group'])
                ->whereHas('enrollmentUnits', fn ($q) => $q->where('status', 'matriculado')->whereHas('enrollment', fn ($e) => $e->where('student_id', $u->student->id)))
                ->whereHas('period', fn ($q) => $q->where('status', '!=', 'cerrado'))->get();
        } elseif ($u->teacher) {
            $sections = CourseSection::with(['unit', 'teacher', 'period', 'group'])->where('teacher_id', $u->teacher->id)
                ->whereHas('period', fn ($q) => $q->where('status', '!=', 'cerrado'))->get();
        }

        return view('aula.index', compact('sections'));
    }

    public function course(CourseSection $section)
    {
        $role = $this->role($section);
        $section->load(['unit', 'teacher', 'group.program', 'period', 'indicators']);
        $tree = VcSection::with(['resources', 'activities' => fn ($q) => $q->when($role === 'student', fn ($w) => $w->where('visible', true))])
            ->where('course_section_id', $section->id)->when($role === 'student', fn ($q) => $q->where('visible', true))
            ->orderBy('position')->get();
        $roots = $tree->whereNull('parent_id');
        $mySubs = $role === 'student' ? VcSubmission::where('student_id', auth()->user()->student->id)
            ->whereIn('vc_activity_id', $tree->flatMap->activities->pluck('id'))->get()->groupBy('vc_activity_id') : collect();

        return view('aula.course', ['cs' => $section, 'tree' => $tree, 'roots' => $roots, 'role' => $role, 'mySubs' => $mySubs, 'allowed' => $this->files->allowedExtensions()]);
    }

    // ---------- Contenidos (docente) ----------
    public function storeSection(Request $request, CourseSection $section)
    {
        $this->teacherOnly($section);
        $data = $request->validate([
            'title' => 'required|string|max:255', 'type' => 'required|in:carpeta,sesion,tema', 'summary' => 'nullable|string|max:5000',
            'parent_id' => ['nullable', Rule::exists('vc_sections', 'id')->where('course_section_id', $section->id)],
        ]);
        VcSection::create($data + ['course_section_id' => $section->id, 'position' => VcSection::where('course_section_id', $section->id)->max('position') + 1]);

        return back()->with('ok', 'Sección creada.');
    }

    public function toggleSection(VcSection $vcSection)
    {
        $this->teacherOnly($vcSection->courseSection);
        $vcSection->update(['visible' => ! $vcSection->visible]);

        return back();
    }

    public function destroySection(VcSection $vcSection)
    {
        $this->teacherOnly($vcSection->courseSection);
        $vcSection->delete();

        return back()->with('ok', 'Sección eliminada.');
    }

    public function storeResource(Request $request, VcSection $vcSection)
    {
        $this->teacherOnly($vcSection->courseSection);
        $request->validate(['title' => 'required|string|max:255', 'kind' => 'required|in:archivo,enlace',
            'file' => $request->input('kind') === 'archivo' ? $this->files->rules(true) : 'nullable',
            'url' => 'nullable|required_if:kind,enlace|url:https,http|max:500']);
        $attrs = ['vc_section_id' => $vcSection->id, 'title' => $request->title, 'kind' => $request->kind, 'uploaded_by' => auth()->id()];
        if ($request->kind === 'archivo') {
            $attrs += $this->files->store($request->file('file'), 'aula/'.$vcSection->course_section_id);
        } else {
            $attrs['url'] = $request->url;
        }
        VcResource::create($attrs);

        return back()->with('ok', 'Recurso publicado.');
    }

    public function destroyResource(VcResource $resource)
    {
        $this->teacherOnly($resource->section->courseSection);
        if ($resource->path) {
            Storage::disk('local')->delete($resource->path);
        }
        $resource->delete();

        return back()->with('ok', 'Recurso eliminado.');
    }

    public function openResource(VcResource $resource)
    {
        $this->role($resource->section->courseSection);
        $resource->increment('views');
        if ($resource->kind === 'enlace') {
            return redirect()->away($resource->url);
        }
        abort_unless(Storage::disk('local')->exists($resource->path), 404);
        $inline = str_starts_with((string) $resource->mime, 'video/') || in_array($resource->mime, ['application/pdf', 'image/png', 'image/jpeg'], true);

        return $inline ? Storage::disk('local')->response($resource->path, $resource->original_name, ['Content-Type' => $resource->mime, 'Content-Security-Policy' => "sandbox; default-src 'none'"])
            : Storage::disk('local')->download($resource->path, $resource->original_name);
    }

    // ---------- Actividades ----------
    public function storeActivity(Request $request, CourseSection $section)
    {
        $this->teacherOnly($section);
        $data = $request->validate([
            'type' => 'required|in:foro,tarea,examen,cuestionario', 'title' => 'required|string|max:255', 'instructions' => 'nullable|string|max:10000',
            'vc_section_id' => ['nullable', Rule::exists('vc_sections', 'id')->where('course_section_id', $section->id)],
            'opens_at' => 'nullable|date', 'closes_at' => 'nullable|date|after:opens_at', 'max_score' => 'required|numeric|min:1|max:20',
            'time_limit_minutes' => 'nullable|integer|min:1|max:600', 'max_attempts' => 'required|integer|min:1|max:10',
            'evaluation_indicator_id' => ['nullable', Rule::exists('evaluation_indicators', 'id')->where('course_section_id', $section->id)],
        ]);
        $a = VcActivity::create($data + ['course_section_id' => $section->id]);

        return redirect()->route('aula.activity', $a)->with('ok', 'Actividad creada.');
    }

    public function activity(VcActivity $activity)
    {
        $role = $this->role($activity->courseSection);
        abort_if($role === 'student' && ! $activity->visible, 404);
        $activity->load(['courseSection.unit', 'questions' => fn ($q) => $q->orderBy('position'), 'posts' => fn ($q) => $q->whereNull('parent_id')->with(['user', 'replies.user'])->latest()]);
        $data = ['a' => $activity, 'role' => $role, 'allowed' => $this->files->allowedExtensions()];
        if ($role === 'student') {
            $data['subs'] = $activity->submissions()->where('student_id', auth()->user()->student->id)->orderBy('attempt')->get();
        } else {
            $data['subs'] = $activity->submissions()->with('student')->orderBy('student_id')->get();
            $data['pendingStudents'] = $activity->courseSection->enrollmentUnits()->where('status', 'matriculado')->with('enrollment.student')->get()
                ->reject(fn ($eu) => $data['subs']->contains('student_id', $eu->enrollment->student_id));
        }

        return view('aula.activity', $data);
    }

    public function storeQuestion(Request $request, VcActivity $activity)
    {
        $this->teacherOnly($activity->courseSection);
        $data = $request->validate(['type' => 'required|in:opcion,vf,abierta', 'statement' => 'required|string|max:5000', 'options' => 'nullable|string|max:5000',
            'answer' => 'nullable|string|max:255', 'points' => 'required|numeric|min:0.25|max:20']);
        $opts = $data['type'] === 'opcion' ? array_values(array_filter(array_map('trim', explode("\n", (string) $data['options'])))) : null;
        if ($data['type'] === 'opcion' && (count($opts) < 2 || ! isset($opts[(int) $data['answer']]))) {
            return back()->withErrors(['options' => 'Ingrese al menos 2 opciones (una por línea) y el N° de la correcta (0 = primera).']);
        }
        $activity->questions()->create(['type' => $data['type'], 'statement' => $data['statement'], 'options' => $opts, 'answer' => $data['answer'], 'points' => $data['points'],
            'position' => $activity->questions()->max('position') + 1, 'institute_id' => $activity->institute_id]);

        return back()->with('ok', 'Pregunta agregada.');
    }

    public function destroyQuestion(VcQuestion $question)
    {
        $this->teacherOnly($question->activity->courseSection);
        $question->delete();

        return back();
    }

    /** Entrega de tarea o respuesta de examen/cuestionario (estudiante). */
    public function submit(Request $request, VcActivity $activity)
    {
        abort_unless($this->role($activity->courseSection) === 'student', 403);
        abort_unless($activity->visible, 404);
        if (($activity->opens_at && $activity->opens_at->isFuture()) || ($activity->closes_at && $activity->closes_at->isPast())) {
            return back()->withErrors(['submit' => 'La actividad no está disponible en este momento.']);
        }
        $student = auth()->user()->student;
        $attempts = $activity->submissions()->where('student_id', $student->id)->count();
        if ($attempts >= $activity->max_attempts) {
            return back()->withErrors(['submit' => 'Alcanzó el número máximo de intentos.']);
        }
        $attrs = ['vc_activity_id' => $activity->id, 'student_id' => $student->id, 'attempt' => $attempts + 1, 'submitted_at' => now()];
        if ($activity->type === 'tarea') {
            $request->validate(['body' => 'nullable|string|max:20000', 'file' => $this->files->rules(false)]);
            abort_if(! $request->filled('body') && ! $request->hasFile('file'), 422, 'Adjunte un archivo o escriba su respuesta.');
            $attrs['body'] = $request->body;
            if ($request->hasFile('file')) {
                $f = $this->files->store($request->file('file'), 'entregas/'.$activity->id);
                $attrs += ['path' => $f['path'], 'original_name' => $f['original_name']];
            }
        } else {
            $answers = (array) $request->input('answers', []);
            $questions = $activity->questions;
            $total = (float) $questions->sum('points');
            $earned = 0;
            $hasOpen = false;
            foreach ($questions as $q) {
                $given = isset($answers[$q->id]) ? substr((string) $answers[$q->id], 0, 5000) : null;
                $answers[$q->id] = $given;
                if ($q->type === 'abierta') {
                    $hasOpen = true;
                } elseif ($given !== null && strtolower(trim($given)) === strtolower(trim((string) $q->answer))) {
                    $earned += (float) $q->points;
                }
            }
            $attrs['answers'] = array_intersect_key($answers, $questions->keyBy('id')->all());
            if (! $hasOpen && $total > 0) { // autocalificación
                $attrs['score'] = round($earned * $activity->max_score / $total, 2);
                $attrs['graded_at'] = now();
            }
        }
        $sub = VcSubmission::create($attrs);
        if ($sub->score !== null) {
            $this->syncIndicator($activity, $sub);
        }

        return back()->with('ok', 'Entrega registrada'.($sub->score !== null ? ". Puntaje: {$sub->score}/{$activity->max_score}" : '.'));
    }

    public function grade(Request $request, VcSubmission $submission)
    {
        $this->teacherOnly($submission->activity->courseSection);
        $data = $request->validate(['score' => 'required|numeric|min:0|max:'.$submission->activity->max_score, 'feedback' => 'nullable|string|max:5000']);
        $submission->update($data + ['graded_by' => auth()->id(), 'graded_at' => now()]);
        $this->syncIndicator($submission->activity, $submission);

        return back()->with('ok', 'Calificación registrada.');
    }

    /** Si la actividad está vinculada a un indicador, la nota (escala 20) se lleva al registro de evaluación. */
    private function syncIndicator(VcActivity $a, VcSubmission $s): void
    {
        $cs = $a->courseSection;
        if (! $a->evaluation_indicator_id || $cs->grades_closed) {
            return;
        }
        $eu = $cs->enrollmentUnits()->where('status', 'matriculado')->whereHas('enrollment', fn ($q) => $q->where('student_id', $s->student_id))->first();
        if (! $eu) {
            return;
        }
        $best = (float) $a->submissions()->where('student_id', $s->student_id)->max('score');
        Grade::updateOrCreate(['enrollment_unit_id' => $eu->id, 'evaluation_indicator_id' => $a->evaluation_indicator_id],
            ['score' => round($best * 20 / (float) $a->max_score, 2), 'recorded_by' => auth()->id(), 'institute_id' => $cs->institute_id]);
        app(GradingService::class)->recompute($cs);
    }

    public function downloadSubmission(VcSubmission $submission)
    {
        $role = $this->role($submission->activity->courseSection);
        abort_if($role === 'student' && $submission->student_id !== auth()->user()->student->id, 403);
        abort_unless($submission->path && Storage::disk('local')->exists($submission->path), 404);

        return Storage::disk('local')->download($submission->path, $submission->original_name);
    }

    public function post(Request $request, VcActivity $activity)
    {
        $role = $this->role($activity->courseSection);
        abort_unless($activity->type === 'foro' && in_array($role, ['teacher', 'student'], true), 403);
        $data = $request->validate(['body' => 'required|string|max:5000', 'parent_id' => ['nullable', Rule::exists('vc_forum_posts', 'id')->where('vc_activity_id', $activity->id)]]);
        VcForumPost::create($data + ['vc_activity_id' => $activity->id, 'user_id' => auth()->id()]);

        return back()->with('ok', 'Publicado.');
    }

    // ---------- Seguimiento y reportes (5.2.9) ----------
    public function monitor(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('aula.seguimiento'), 403);
        $periodId = $request->integer('period') ?: \App\Models\AcademicPeriod::orderByDesc('code')->value('id');
        $rows = CourseSection::with(['unit', 'teacher', 'group.program'])->where('academic_period_id', $periodId)
            ->withCount(['enrollmentUnits as students' => fn ($q) => $q->where('status', 'matriculado'), 'activities', 'attendanceSessions'])
            ->get()->each(function ($cs) {
                $cs->resources = VcResource::whereHas('section', fn ($q) => $q->where('course_section_id', $cs->id))->count();
                $cs->views = (int) VcResource::whereHas('section', fn ($q) => $q->where('course_section_id', $cs->id))->sum('views');
                $expected = $cs->activities_count * $cs->students;
                $done = VcSubmission::whereHas('activity', fn ($q) => $q->where('course_section_id', $cs->id))->distinct()->count(DB::raw('CONCAT(vc_activity_id,"-",student_id)'));
                $cs->completion = $expected ? round($done * 100 / $expected) : null;
            });

        return view('aula.monitor', ['rows' => $rows, 'periods' => \App\Models\AcademicPeriod::orderByDesc('code')->get(), 'periodId' => $periodId]);
    }

    /** Seguimiento académico del estudiante en una UD: entregas, notas y asistencia. */
    public function studentTracking(CourseSection $section)
    {
        abort_if($this->role($section) === 'student', 403);
        $acts = $section->activities()->get();
        $sessions = $section->attendanceSessions()->count();
        $rows = $section->enrollmentUnits()->where('status', 'matriculado')->with('enrollment.student')
            ->withCount(['attendances as absences' => fn ($q) => $q->where('status', 'F')])->get()
            ->map(function ($eu) use ($acts, $sessions) {
                $sid = $eu->enrollment->student_id;
                $subs = VcSubmission::whereIn('vc_activity_id', $acts->pluck('id'))->where('student_id', $sid)->get();

                return ['student' => $eu->enrollment->student, 'delivered' => $subs->pluck('vc_activity_id')->unique()->count(), 'activities' => $acts->count(),
                    'avg_score' => $subs->whereNotNull('score')->avg('score'), 'final' => $eu->final_grade,
                    'absence_pct' => $sessions ? round($eu->absences * 100 / $sessions) : 0];
            })->sortBy('student.last_name');

        return view('aula.tracking', ['cs' => $section->load('unit'), 'rows' => $rows]);
    }
}
