<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\EnrollmentGroup;
use App\Models\EnrollmentUnit;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** TDR 5.2.2: matrícula individual / en bloque, enrolamiento por estudiante y por grupo, retiros. */
class EnrollmentService
{
    public function enroll(Student $student, EnrollmentGroup $group, array $opts = []): Enrollment
    {
        $period = AcademicPeriod::findOrFail($group->academic_period_id);
        if ($period->status === 'cerrado') {
            throw ValidationException::withMessages(['period' => "El periodo {$period->code} está cerrado."]);
        }
        if ($student->program_id !== $group->program_id) {
            throw ValidationException::withMessages(['group' => "El estudiante {$student->code} no pertenece al programa del grupo."]);
        }
        if ($student->status === 'retirado' || $student->status === 'egresado') {
            throw ValidationException::withMessages(['student' => "El estudiante {$student->code} está {$student->status}."]);
        }

        return DB::transaction(function () use ($student, $group, $period, $opts) {
            $existing = Enrollment::where('academic_period_id', $period->id)->where('student_id', $student->id)->first();
            if ($existing && $existing->status !== 'anulado') {
                throw ValidationException::withMessages(['student' => "{$student->full_name} ya está matriculado en {$period->code}."]);
            }
            $current = $group->enrollments()->where('status', 'matriculado')->count();
            if ($current >= $group->capacity) {
                throw ValidationException::withMessages(['group' => 'El grupo alcanzó su capacidad máxima.']);
            }
            $enrollment = $existing ?? new Enrollment;
            $enrollment->fill([
                'academic_period_id' => $period->id, 'student_id' => $student->id, 'enrollment_group_id' => $group->id,
                'semester' => $group->semester, 'type' => $opts['type'] ?? 'regular', 'status' => 'matriculado',
                'source' => $opts['source'] ?? 'plataforma', 'enrolled_on' => $opts['enrolled_on'] ?? now()->toDateString(),
                'created_by' => auth()->id(),
            ])->save();

            // Enrolamiento por grupo: todas las UD del grupo (o las indicadas)
            $sections = $group->courseSections()->when(! empty($opts['course_section_ids']), fn ($q) => $q->whereIn('id', $opts['course_section_ids']))->get();
            foreach ($sections as $cs) {
                $this->addUnit($enrollment, $cs);
            }
            if ($student->user && ! $student->user->hasRole('estudiante')) {
                // nada: rol se asigna en admisión
            }

            return $enrollment;
        });
    }

    /** Enrolamiento de UD por estudiante (incluye UD de otros grupos: repitencia/rezagados). */
    public function addUnit(Enrollment $enrollment, CourseSection $cs): EnrollmentUnit
    {
        if ($cs->academic_period_id !== $enrollment->academic_period_id) {
            throw ValidationException::withMessages(['course_section' => 'La unidad didáctica no pertenece al periodo de la matrícula.']);
        }
        $unit = $cs->unit;
        if ($unit?->prerequisite_id) {
            $passed = EnrollmentUnit::query()->join('enrollments', 'enrollments.id', '=', 'enrollment_units.enrollment_id')
                ->join('course_sections', 'course_sections.id', '=', 'enrollment_units.course_section_id')
                ->where('enrollments.student_id', $enrollment->student_id)
                ->where('course_sections.didactic_unit_id', $unit->prerequisite_id)
                ->where('enrollment_units.approved', true)->exists();
            if (! $passed) {
                throw ValidationException::withMessages(['course_section' => "No cumple el prerrequisito de {$unit->name}."]);
            }
        }

        return EnrollmentUnit::updateOrCreate(
            ['enrollment_id' => $enrollment->id, 'course_section_id' => $cs->id],
            ['status' => 'matriculado', 'withdrawal_type' => null, 'withdrawal_reason' => null, 'withdrawn_at' => null, 'institute_id' => $enrollment->institute_id]
        );
    }

    /** Retiro parcial (una UD), por reglamento (inasistencia), o total (toda la matrícula). */
    public function withdrawUnit(EnrollmentUnit $eu, string $type, string $reason): void
    {
        if ($eu->courseSection->grades_closed) {
            throw ValidationException::withMessages(['withdraw' => 'No se puede retirar: notas ya cerradas.']);
        }
        $eu->update(['status' => 'retirado', 'withdrawal_type' => $type, 'withdrawal_reason' => $reason, 'withdrawn_at' => now(), 'final_grade' => null, 'approved' => null]);
    }

    public function withdrawTotal(Enrollment $enrollment, string $reason): void
    {
        DB::transaction(function () use ($enrollment, $reason) {
            foreach ($enrollment->units()->where('status', 'matriculado')->get() as $eu) {
                $this->withdrawUnit($eu, 'total', $reason);
            }
            $enrollment->update(['status' => 'retiro_total', 'withdrawal_reason' => $reason, 'withdrawn_at' => now()]);
        });
    }

    /** Retiro por reglamento: estudiantes que superan el % máximo de inasistencias (DPI ≥ 30% por defecto). */
    public function studentsOverAbsenceLimit(CourseSection $cs, float $maxPercent): array
    {
        $sessions = $cs->attendanceSessions()->count();
        if ($sessions === 0) {
            return [];
        }
        $out = [];
        foreach ($cs->enrollmentUnits()->where('status', 'matriculado')->withCount(['attendances as faltas' => fn ($q) => $q->where('status', 'F')])->get() as $eu) {
            $pct = $eu->faltas * 100 / $sessions;
            if ($pct >= $maxPercent) {
                $out[] = ['enrollment_unit' => $eu, 'percent' => round($pct, 1)];
            }
        }

        return $out;
    }
}
