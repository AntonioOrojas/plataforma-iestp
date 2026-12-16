<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Services\RegistraService;
use App\Services\TreasuryService;
use Illuminate\Http\Request;

/** TDR 5.3.2 - 5.3.6: consultas de la app móvil. Solo datos del propio estudiante. */
class StudentApiController extends Controller
{
    private function student(Request $r)
    {
        abort_unless($r->user()->tokenCan('student') && $r->user()->student, 403);

        return $r->user()->student;
    }

    /** 5.3.2 Historial de matrículas */
    public function enrollments(Request $request)
    {
        $s = $this->student($request);

        return $s->enrollments()->with(['period', 'group'])->withCount('units')->get()->sortByDesc('period.code')->values()
            ->map(fn ($e) => ['id' => $e->id, 'period' => $e->period->code, 'semester' => RegistraService::romanOf($e->semester), 'section' => $e->group?->section,
                'shift' => $e->group?->shift, 'type' => $e->type, 'status' => $e->status, 'enrolled_on' => $e->enrolled_on->toDateString(), 'units' => $e->units_count]);
    }

    /** 5.3.3 Unidades didácticas (de la matrícula indicada o la más reciente) con docente y horario */
    public function units(Request $request)
    {
        $s = $this->student($request);
        $e = $request->integer('enrollment') ? $s->enrollments()->findOrFail($request->integer('enrollment')) : $s->enrollments()->with('period')->get()->sortByDesc('period.code')->first();
        if (! $e) {
            return [];
        }

        return $e->units()->with(['courseSection.unit', 'courseSection.teacher', 'courseSection.schedules'])->get()->map(fn ($u) => [
            'id' => $u->id, 'code' => $u->courseSection->unit->code, 'name' => $u->courseSection->unit->name, 'credits' => $u->courseSection->unit->credits,
            'teacher' => $u->courseSection->teacher?->full_name, 'status' => $u->status,
            'schedule' => $u->courseSection->schedules->map(fn ($h) => ['weekday' => $h->weekday, 'start' => substr($h->starts_at, 0, 5), 'end' => substr($h->ends_at, 0, 5), 'room' => $h->room]),
        ]);
    }

    /** 5.3.4 Notas por periodo, con detalle por indicador */
    public function grades(Request $request)
    {
        $s = $this->student($request);

        return $s->enrollments()->with(['period', 'units.courseSection.unit', 'units.courseSection.indicators', 'units.grades'])->get()->sortByDesc('period.code')->values()
            ->map(fn ($e) => ['period' => $e->period->code, 'average' => $s->weightedAverage($e->academic_period_id),
                'units' => $e->units->map(function ($u) {
                    $g = $u->grades->keyBy('evaluation_indicator_id');

                    return ['name' => $u->courseSection->unit->name, 'credits' => $u->courseSection->unit->credits, 'final' => $u->final_grade !== null ? (int) $u->final_grade : null,
                        'approved' => $u->approved, 'status' => $u->status,
                        'indicators' => $u->courseSection->indicators->map(fn ($i) => ['name' => $i->name, 'weight' => (float) $i->weight, 'score' => isset($g[$i->id]) ? (float) $g[$i->id]->score : null])];
                })]);
    }

    /** 5.3.5 Pagos y deudas */
    public function payments(Request $request, TreasuryService $treasury)
    {
        $st = $treasury->statement($this->student($request));

        return ['total_debt' => $st['total_debt'], 'overdue' => $st['overdue'], 'total_paid' => $st['total_paid'],
            'debts' => $st['debts']->map(fn ($d) => ['description' => $d->description, 'amount' => (float) $d->amount, 'balance' => (float) $d->balance, 'due_on' => $d->due_on?->toDateString(), 'status' => $d->status]),
            'payments' => $st['documents']->map(fn ($d) => ['number' => $d->series.'-'.str_pad($d->number, 6, '0', STR_PAD_LEFT), 'date' => $d->issued_on->toDateString(), 'total' => (float) $d->total, 'status' => $d->status,
                'items' => $d->items->map(fn ($i) => ['description' => $i->description, 'amount' => (float) $i->amount])])];
    }

    /** 5.3.6 Calendario académico */
    public function calendar(Request $request)
    {
        $this->student($request);

        return CalendarEvent::with('period')->where('starts_on', '>=', today()->subMonths(1))->orderBy('starts_on')->limit(200)->get()
            ->map(fn ($e) => ['title' => $e->title, 'type' => $e->type, 'starts_on' => $e->starts_on->toDateString(), 'ends_on' => $e->ends_on?->toDateString(), 'period' => $e->period?->code, 'description' => $e->description]);
    }
}
