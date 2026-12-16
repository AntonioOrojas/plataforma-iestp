<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\AcademicRecordService;
use App\Services\TreasuryService;
use Illuminate\Http\Request;

/** Portal del estudiante: matrículas, UD, evaluaciones, asistencias, récord, avance, pagos. */
class PortalController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:estudiante.portal');
    }

    private function student(Request $r)
    {
        return $r->user()->student ?? abort(403, 'Su usuario no está vinculado a un estudiante.');
    }

    public function index(Request $request, AcademicRecordService $records)
    {
        $s = $this->student($request)->load('program', 'studyPlan');
        $enrollments = $s->enrollments()->with(['period', 'group', 'units.courseSection.unit', 'units.courseSection.teacher', 'units.courseSection.indicators', 'units.grades'])
            ->get()->sortByDesc('period.code');
        $current = $enrollments->first();
        $attendance = $current ? Attendance::query()->whereIn('enrollment_unit_id', $current->units->pluck('id'))
            ->selectRaw('enrollment_unit_id, status, COUNT(*) n')->groupBy('enrollment_unit_id', 'status')->get()->groupBy('enrollment_unit_id') : collect();

        return view('portal.index', ['s' => $s, 'enrollments' => $enrollments, 'current' => $current, 'attendance' => $attendance,
            'record' => $records->record($s), 'progress' => $records->progress($s), 'avg' => $s->weightedAverage()]);
    }

    public function payments(Request $request, TreasuryService $treasury)
    {
        $s = $this->student($request);

        return view('portal.payments', ['s' => $s] + $treasury->statement($s));
    }
}
