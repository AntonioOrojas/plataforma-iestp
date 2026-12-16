<?php

namespace App\Http\Controllers;

use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\CourseSection;
use App\Models\Student;
use App\Services\FileUploadService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** TDR 5.2.6: justificación de inasistencias por docente y por administrativo. */
class JustificationController extends Controller
{
    public function __construct(private Tenant $tenant)
    {
        $this->middleware('can:seguimiento.justificaciones');
    }

    /** Docente sin rol administrativo: solo sus UD. */
    private function teacherScope(): ?int
    {
        $u = auth()->user();

        return ($u->teacher && ! $u->hasPermission('matricula.gestionar') && ! $u->hasPermission('seguimiento.denuncias')) ? $u->teacher->id : null;
    }

    public function index(Request $request)
    {
        $tid = $this->teacherScope();
        $rows = AbsenceJustification::with(['student', 'courseSection.unit', 'reviewer'])
            ->when($tid, fn ($q) => $q->whereHas('courseSection', fn ($c) => $c->where('teacher_id', $tid)))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest()->paginate(25)->withQueryString();
        $sections = CourseSection::with(['unit', 'group'])->when($tid, fn ($q) => $q->where('teacher_id', $tid))
            ->whereHas('period', fn ($q) => $q->where('status', 'abierto'))->get();

        return view('justifications.index', compact('rows', 'sections'));
    }

    public function store(Request $request, FileUploadService $files)
    {
        $tid = $this->teacherScope();
        $data = $request->validate([
            'student_code' => 'required|string|max:30',
            'course_section_id' => [$tid ? 'required' : 'nullable', Rule::exists('course_sections', 'id')->where('institute_id', $this->tenant->id())->when($tid, fn ($r) => $r->where('teacher_id', $tid))],
            'from_date' => 'required|date', 'to_date' => 'required|date|after_or_equal:from_date', 'reason' => 'required|string|max:255',
            'attachment' => 'nullable|file|max:5120|extensions:pdf,jpg,jpeg,png',
        ]);
        $student = Student::where('code', $data['student_code'])->orWhere('dni', $data['student_code'])->firstOrFail();
        AbsenceJustification::create([
            'student_id' => $student->id, 'course_section_id' => $data['course_section_id'] ?? null, 'from_date' => $data['from_date'], 'to_date' => $data['to_date'],
            'reason' => $data['reason'], 'origin' => $tid ? 'docente' : 'administrativo', 'created_by' => $request->user()->id,
            'attachment_path' => $request->hasFile('attachment') ? $files->store($request->file('attachment'), 'justificaciones', ['pdf', 'jpg', 'jpeg', 'png'])['path'] : null,
        ]);

        return back()->with('ok', 'Justificación registrada.');
    }

    /** Aprobar: cambia F→J en las sesiones del rango (todas las UD o la indicada). */
    public function review(Request $request, AbsenceJustification $justification)
    {
        $tid = $this->teacherScope();
        abort_if($tid && $justification->courseSection?->teacher_id !== $tid, 403);
        $decision = $request->validate(['decision' => 'required|in:aprobada,rechazada'])['decision'];
        $updated = 0;
        DB::transaction(function () use ($justification, $decision, &$updated) {
            $justification->update(['status' => $decision, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
            if ($decision === 'aprobada') {
                $updated = Attendance::query()->where('status', 'F')
                    ->whereHas('enrollmentUnit.enrollment', fn ($q) => $q->where('student_id', $justification->student_id))
                    ->when($justification->course_section_id, fn ($q) => $q->whereHas('enrollmentUnit', fn ($e) => $e->where('course_section_id', $justification->course_section_id)))
                    ->whereHas('session', fn ($q) => $q->whereBetween('session_date', [$justification->from_date, $justification->to_date]))
                    ->update(['status' => 'J', 'note' => 'Justificada: '.$justification->reason]);
            }
        });

        return back()->with('ok', "Justificación $decision. Asistencias actualizadas: $updated.");
    }
}
