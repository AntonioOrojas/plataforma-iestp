<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\Admission;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Services\CodeGenerator;
use App\Services\RegistraService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** TDR 5.2.1: inscripciones, traslados, reingresos, generación de código, consultas y reportes. */
class AdmissionController extends Controller
{
    public const TYPES = ['ordinario' => 'Ordinario', 'exonerado' => 'Exonerado', 'traslado_interno' => 'Traslado interno', 'traslado_externo' => 'Traslado externo', 'reingreso' => 'Reingreso'];

    public function __construct(private Tenant $tenant)
    {
        $this->middleware('can:admision.gestionar')->except('report');
        $this->middleware('can:admision.reportes')->only('report');
    }

    public function index(Request $request)
    {
        $periods = AcademicPeriod::orderByDesc('code')->get();
        $periodId = $request->integer('period') ?: $periods->first()?->id;
        $rows = Admission::with(['program', 'student'])->where('academic_period_id', $periodId)
            ->when($request->program, fn ($q, $p) => $q->where('program_id', $p))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('dni', $s)->orWhere('last_name', 'like', "%$s%")->orWhere('first_name', 'like', "%$s%")))
            ->orderBy('last_name')->paginate(30)->withQueryString();

        return view('admissions.index', ['rows' => $rows, 'periods' => $periods, 'periodId' => $periodId, 'programs' => Program::orderBy('name')->get(), 'types' => self::TYPES]);
    }

    public function create()
    {
        return view('admissions.form', ['adm' => new Admission, 'periods' => AcademicPeriod::where('status', '!=', 'cerrado')->orderByDesc('code')->get(),
            'programs' => Program::where('active', true)->orderBy('name')->get(), 'types' => self::TYPES]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if ($data['type'] === 'reingreso') {
            $prev = Student::where('dni', $data['dni'])->first();
            if (! $prev) {
                return back()->withInput()->withErrors(['dni' => 'Reingreso: no existe un estudiante previo con ese DNI en el IESTP.']);
            }
            $data['previous_student_id'] = $prev->id;
        }
        Admission::create($data);

        return redirect()->route('admissions.index', ['period' => $data['academic_period_id']])->with('ok', 'Inscripción registrada.');
    }

    public function edit(Admission $admission)
    {
        return view('admissions.form', ['adm' => $admission, 'periods' => AcademicPeriod::orderByDesc('code')->get(),
            'programs' => Program::orderBy('name')->get(), 'types' => self::TYPES]);
    }

    public function update(Request $request, Admission $admission)
    {
        abort_if($admission->student_id && $request->input('status') !== 'admitido', 422, 'El postulante ya generó estudiante.');
        $admission->update($this->validated($request, $admission));

        return redirect()->route('admissions.index', ['period' => $admission->academic_period_id])->with('ok', 'Inscripción actualizada.');
    }

    /** Admite al postulante: genera el código de estudiante y su cuenta de acceso. */
    public function admit(Admission $admission, CodeGenerator $codes, RegistraService $registra)
    {
        if ($admission->student_id) {
            return back()->withErrors(['admit' => 'Ya fue admitido.']);
        }
        DB::transaction(function () use ($admission, $codes, $registra) {
            $program = $admission->program;
            if ($admission->type === 'reingreso' && $admission->previous_student_id) {
                $student = Student::findOrFail($admission->previous_student_id);
                $student->update(['status' => 'activo', 'program_id' => $program->id]);
            } else {
                $student = Student::where('dni', $admission->dni)->first() ?? Student::create([
                    'program_id' => $program->id, 'study_plan_id' => $program->studyPlans()->where('active', true)->orderByDesc('year')->value('id'),
                    'code' => $codes->studentCode($program, (int) substr($admission->period->code, 0, 4)),
                    'dni' => $admission->dni, 'first_name' => $admission->first_name, 'last_name' => $admission->last_name, 'sex' => $admission->sex,
                    'birth_date' => $admission->birth_date, 'email' => $admission->email, 'phone' => $admission->phone, 'address' => $admission->address,
                    'admission_type' => $admission->type, 'admission_period' => $admission->period->code,
                ]);
            }
            $registra->ensureUser($student, Role::whereNull('institute_id')->where('slug', 'estudiante')->first());
            $admission->update(['status' => 'admitido', 'student_id' => $student->id]);
        });

        return back()->with('ok', 'Admitido. Código de estudiante: '.$admission->fresh()->student->code);
    }

    /** Consultas y reportes: consolidado por programa / modalidad / estado + exportación Excel. */
    public function report(Request $request, RegistraService $registra)
    {
        $periodId = $request->integer('period') ?: AcademicPeriod::orderByDesc('code')->value('id');
        $base = Admission::query()->where('academic_period_id', $periodId);
        $byProgram = (clone $base)->join('programs', 'programs.id', '=', 'admissions.program_id')
            ->selectRaw("programs.name, COUNT(*) total, SUM(admissions.status='admitido') admitidos, SUM(admissions.sex='F') mujeres, SUM(admissions.sex='M') hombres")
            ->groupBy('programs.name')->get();
        $byType = (clone $base)->selectRaw('type, status, COUNT(*) n')->groupBy('type', 'status')->get();
        if ($request->query('export') === 'xlsx') {
            $rows = (clone $base)->with('program')->get()->map(fn ($a) => [$a->dni, $a->last_name, $a->first_name, $a->sex, $a->program->name, self::TYPES[$a->type] ?? $a->type, $a->score, $a->status, $a->student?->code]);

            return $registra->download($registra->sheet('ADMISION', ['DNI', 'APELLIDOS', 'NOMBRES', 'SEXO', 'PROGRAMA', 'MODALIDAD', 'PUNTAJE', 'ESTADO', 'CODIGO'], $rows->all()), 'admision.xlsx');
        }

        return view('admissions.report', ['byProgram' => $byProgram, 'byType' => $byType, 'periods' => AcademicPeriod::orderByDesc('code')->get(), 'periodId' => $periodId, 'types' => self::TYPES]);
    }

    private function validated(Request $request, ?Admission $adm = null): array
    {
        $t = $this->tenant->id();

        return $request->validate([
            'academic_period_id' => ['required', Rule::exists('academic_periods', 'id')->where('institute_id', $t)],
            'program_id' => ['required', Rule::exists('programs', 'id')->where('institute_id', $t)],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'dni' => ['required', 'digits_between:8,12', Rule::unique('admissions')->where('academic_period_id', $request->academic_period_id)->where('program_id', $request->program_id)->ignore($adm?->id)],
            'first_name' => 'required|string|max:120', 'last_name' => 'required|string|max:120',
            'sex' => 'nullable|in:M,F', 'birth_date' => 'nullable|date|before:today',
            'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:255',
            'school_origin' => 'nullable|string|max:255',
            'origin_institution' => 'nullable|required_if:type,traslado_externo|string|max:255',
            'score' => 'nullable|numeric|min:0|max:100',
            'status' => ['required', Rule::in(['inscrito', 'admitido', 'no_admitido', 'anulado'])],
            'observations' => 'nullable|string|max:2000',
        ]);
    }
}
