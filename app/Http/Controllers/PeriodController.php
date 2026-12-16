<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** TDR 5.2.3.5: apertura y cierre de periodo académico. */
class PeriodController extends Controller
{
    public function __construct(private Tenant $tenant)
    {
        $this->middleware('can:academico.periodos');
    }

    public function index()
    {
        $periods = AcademicPeriod::withCount(['groups'])->orderByDesc('code')->get()->each(function ($p) {
            $p->open_sections = CourseSection::where('academic_period_id', $p->id)->where('grades_closed', false)->count();
        });

        return view('academic.periods', compact('periods'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'regex:/^\d{4}-(I|II|III)$/', Rule::unique('academic_periods')->where('institute_id', $this->tenant->id())],
            'starts_on' => 'required|date', 'ends_on' => 'required|date|after:starts_on',
            'enrollment_starts_on' => 'nullable|date', 'enrollment_ends_on' => 'nullable|date|after_or_equal:enrollment_starts_on',
        ]);
        AcademicPeriod::create($data + ['status' => 'planificado']);

        return back()->with('ok', 'Periodo creado.');
    }

    public function open(AcademicPeriod $period)
    {
        abort_if($period->status === 'cerrado' && ! auth()->user()->hasPermission('admin.roles'), 403, 'Solo el administrador puede reabrir un periodo cerrado.');
        $period->update(['status' => 'abierto', 'closed_at' => null, 'closed_by' => null]);

        return back()->with('ok', "Periodo {$period->code} abierto.");
    }

    public function close(Request $request, AcademicPeriod $period)
    {
        $open = CourseSection::where('academic_period_id', $period->id)->where('grades_closed', false)->count();
        if ($open > 0 && ! $request->boolean('force')) {
            return back()->withErrors(['close' => "Hay $open unidades didácticas sin cierre de notas. Ciérrelas o fuerce el cierre."]);
        }
        $period->update(['status' => 'cerrado', 'closed_at' => now(), 'closed_by' => $request->user()->id]);

        return back()->with('ok', "Periodo {$period->code} cerrado: se bloquea el registro de notas y matrícula.");
    }
}
