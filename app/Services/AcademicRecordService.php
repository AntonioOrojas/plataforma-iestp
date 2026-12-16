<?php

namespace App\Services;

use App\Models\DidacticUnit;
use App\Models\EnrollmentUnit;
use App\Models\Student;

/** Récord de notas y avance curricular del estudiante (TDR 5.2.2 / 5.2.9). */
class AcademicRecordService
{
    public function record(Student $student)
    {
        return EnrollmentUnit::query()->with(['enrollment.period', 'courseSection.unit', 'courseSection.teacher'])
            ->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id))
            ->get()->sortBy(fn ($eu) => $eu->enrollment->period->code.'|'.$eu->courseSection->unit->semester.'|'.$eu->courseSection->unit->code)
            ->groupBy(fn ($eu) => $eu->enrollment->period->code);
    }

    /** @return array{units:\Illuminate\Support\Collection, approved_credits:int, total_credits:int, percent:float} */
    public function progress(Student $student): array
    {
        $units = DidacticUnit::where('study_plan_id', $student->study_plan_id)->orderBy('semester')->orderBy('code')->get();
        $best = EnrollmentUnit::query()->join('enrollments', 'enrollments.id', '=', 'enrollment_units.enrollment_id')
            ->join('course_sections', 'course_sections.id', '=', 'enrollment_units.course_section_id')
            ->where('enrollments.student_id', $student->id)->where('enrollment_units.status', 'matriculado')
            ->selectRaw('course_sections.didactic_unit_id AS uid, MAX(enrollment_units.final_grade) AS best, MAX(enrollment_units.approved) AS ok, MAX(enrollment_units.final_grade IS NULL) AS en_curso')
            ->groupBy('course_sections.didactic_unit_id')->get()->keyBy('uid');
        $units->each(function ($u) use ($best) {
            $b = $best[$u->id] ?? null;
            $u->best_grade = $b?->best;
            $u->state = ! $b ? 'pendiente' : ($b->ok ? 'aprobado' : ($b->en_curso ? 'en_curso' : 'desaprobado'));
        });
        $total = (int) $units->sum('credits');
        $approved = (int) $units->where('state', 'aprobado')->sum('credits');

        return ['units' => $units, 'approved_credits' => $approved, 'total_credits' => $total, 'percent' => $total ? round($approved * 100 / $total, 1) : 0];
    }
}
