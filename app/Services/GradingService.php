<?php

namespace App\Services;

use App\Models\CourseSection;
use App\Models\EnrollmentUnit;
use App\Models\Grade;
use App\Models\Institute;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Sistemas de evaluación: escala vigesimal, promedio ponderado por indicadores (TDR 5.2.3.4 / 5.2.4). */
class GradingService
{
    public function passingGrade(CourseSection $section): float
    {
        return (float) Institute::find($section->institute_id)?->setting('passing_grade', 13);
    }

    public function assertEditable(CourseSection $section): void
    {
        if ($section->grades_closed) {
            throw ValidationException::withMessages(['grades' => 'Las notas de esta unidad didáctica están cerradas.']);
        }
        if ($section->period?->status === 'cerrado') {
            throw ValidationException::withMessages(['grades' => 'El periodo académico está cerrado.']);
        }
    }

    /**
     * @param  array<int, array<int, numeric|string|null>>  $scores  [enrollment_unit_id => [indicator_id => score]]
     */
    public function saveScores(CourseSection $section, array $scores, int $userId): void
    {
        $this->assertEditable($section);
        $validUnits = $section->enrollmentUnits()->where('status', 'matriculado')->pluck('id')->all();
        $validIndicators = $section->indicators()->pluck('id')->all();

        DB::transaction(function () use ($scores, $validUnits, $validIndicators, $userId, $section) {
            foreach ($scores as $euId => $row) {
                if (! in_array((int) $euId, $validUnits, true)) {
                    continue; // ignora IDs ajenos (mass-assignment / IDOR)
                }
                foreach ((array) $row as $indId => $score) {
                    if (! in_array((int) $indId, $validIndicators, true)) {
                        continue;
                    }
                    if ($score === null || $score === '') {
                        Grade::where('enrollment_unit_id', $euId)->where('evaluation_indicator_id', $indId)->delete();

                        continue;
                    }
                    $score = round((float) $score, 2);
                    if ($score < 0 || $score > 20) {
                        throw ValidationException::withMessages(['scores' => 'Las notas deben estar entre 0 y 20.']);
                    }
                    Grade::updateOrCreate(
                        ['enrollment_unit_id' => $euId, 'evaluation_indicator_id' => $indId],
                        ['score' => $score, 'recorded_by' => $userId, 'institute_id' => $section->institute_id]
                    );
                }
            }
            $this->recompute($section);
        });
    }

    /** Recalcula promedio final (redondeo a entero, criterio usual IES: 0.5 a favor del estudiante). */
    public function recompute(CourseSection $section): void
    {
        $indicators = $section->indicators()->get(['id', 'weight']);
        $totalWeight = (float) $indicators->sum('weight');
        $passing = $this->passingGrade($section);

        $section->enrollmentUnits()->with('grades')->where('status', 'matriculado')->get()
            ->each(function (EnrollmentUnit $eu) use ($indicators, $totalWeight, $passing) {
                if ($indicators->isEmpty() || $totalWeight <= 0) {
                    return;
                }
                $byInd = $eu->grades->keyBy('evaluation_indicator_id');
                $complete = $indicators->every(fn ($i) => $byInd->has($i->id));
                $sum = $indicators->sum(fn ($i) => (float) ($byInd[$i->id]->score ?? 0) * (float) $i->weight);
                $final = round($sum / $totalWeight, 0, PHP_ROUND_HALF_UP);
                $eu->update([
                    'final_grade' => $complete ? $final : null,
                    'approved' => $complete ? $final >= $passing : null,
                ]);
            });
    }

    public function close(CourseSection $section): void
    {
        $this->recompute($section);
        $pending = $section->enrollmentUnits()->where('status', 'matriculado')->whereNull('final_grade')->count();
        if ($pending > 0) {
            throw ValidationException::withMessages(['grades' => "Hay $pending estudiante(s) con evaluaciones incompletas."]);
        }
        $section->update(['grades_closed' => true]);
    }

    /** Rectificación: reabre el registro de notas (solo si el periodo no está cerrado). Queda en auditoría. */
    public function reopen(CourseSection $section, string $reason): void
    {
        if ($section->period?->status === 'cerrado') {
            throw ValidationException::withMessages(['grades' => 'El periodo está cerrado; no se pueden rectificar notas.']);
        }
        $section->update(['grades_closed' => false]);
        \App\Models\AuditLog::create([
            'institute_id' => $section->institute_id, 'user_id' => auth()->id(), 'action' => 'reabrir_notas',
            'auditable_type' => CourseSection::class, 'auditable_id' => $section->id,
            'new_values' => ['motivo' => $reason], 'ip' => request()->ip(),
        ]);
    }
}
