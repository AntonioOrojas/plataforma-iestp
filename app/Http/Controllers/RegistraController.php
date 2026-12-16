<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Services\RegistraService;
use Illuminate\Http\Request;

/** TDR 5.1.7 / 5.2.2: importación de data registrada en REGISTRA y reportes compatibles. */
class RegistraController extends Controller
{
    public function __construct(private RegistraService $registra)
    {
        $this->middleware('can:matricula.importar');
    }

    public function index()
    {
        return view('enrollments.registra', ['periods' => AcademicPeriod::where('status', '!=', 'cerrado')->orderByDesc('code')->get(), 'columns' => config('registra.import_columns'), 'historyColumns' => config('registra.history_columns')]);
    }

    public function import(Request $request)
    {
        $data = $request->validate([
            'academic_period_id' => 'required|integer',
            'file' => 'required|file|max:10240|extensions:xlsx,xls,csv',
            'dry_run' => 'nullable|boolean',
        ]);
        $period = AcademicPeriod::findOrFail($data['academic_period_id']);
        try {
            $res = $this->registra->import($request->file('file')->getRealPath(), $period, $request->boolean('dry_run'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('result', $res)->with('dry', $request->boolean('dry_run'));
    }

    /** TDR 5.1.3: migración del histórico académico. */
    public function importHistory(Request $request)
    {
        $request->validate(['file' => 'required|file|max:20480|extensions:xlsx,xls,csv', 'dry_run' => 'nullable|boolean']);
        try {
            $res = $this->registra->importHistory($request->file('file')->getRealPath(), $request->boolean('dry_run'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('history', $res)->with('dry', $request->boolean('dry_run'));
    }

    public function export(Request $request)
    {
        $period = AcademicPeriod::findOrFail($request->integer('period'));
        $ss = $request->query('type') === 'notas' ? $this->registra->exportGrades($period) : $this->registra->exportEnrollments($period);

        return $this->registra->download($ss, 'registra-'.$request->query('type', 'matricula').'-'.$period->code.'.xlsx');
    }
}
