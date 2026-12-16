<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Student extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'students';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function program(): Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function studyPlan(): Relations\BelongsTo
    {
        return $this->belongsTo(StudyPlan::class);
    }

    public function enrollments(): Relations\HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function debts(): Relations\HasMany
    {
        return $this->hasMany(Debt::class);
    }

    public function cv(): Relations\HasOne
    {
        return $this->hasOne(StudentCv::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->last_name.', '.$this->first_name);
    }

    /** Promedio ponderado por créditos de las UD aprobadas/cerradas (récord de notas). */
    public function weightedAverage(?int $periodId = null): ?float
    {
        $q = EnrollmentUnit::query()
            ->join('enrollments', 'enrollments.id', '=', 'enrollment_units.enrollment_id')
            ->join('course_sections', 'course_sections.id', '=', 'enrollment_units.course_section_id')
            ->join('didactic_units', 'didactic_units.id', '=', 'course_sections.didactic_unit_id')
            ->where('enrollments.student_id', $this->id)
            ->where('enrollment_units.status', 'matriculado')
            ->whereNotNull('enrollment_units.final_grade');
        if ($periodId) {
            $q->where('enrollments.academic_period_id', $periodId);
        }
        $row = $q->selectRaw('SUM(enrollment_units.final_grade * didactic_units.credits) AS pts, SUM(didactic_units.credits) AS cr')->first();

        return $row && $row->cr > 0 ? round($row->pts / $row->cr, 2) : null;
    }
}
