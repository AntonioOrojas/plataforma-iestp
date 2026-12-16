<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class CourseSection extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'course_sections';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'grades_closed' => 'boolean',
        ];
    }

    public function period(): Relations\BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function group(): Relations\BelongsTo
    {
        return $this->belongsTo(EnrollmentGroup::class, 'enrollment_group_id');
    }

    public function unit(): Relations\BelongsTo
    {
        return $this->belongsTo(DidacticUnit::class, 'didactic_unit_id');
    }

    public function teacher(): Relations\BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function schedules(): Relations\HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function indicators(): Relations\HasMany
    {
        return $this->hasMany(EvaluationIndicator::class);
    }

    public function enrollmentUnits(): Relations\HasMany
    {
        return $this->hasMany(EnrollmentUnit::class);
    }

    public function attendanceSessions(): Relations\HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function vcSections(): Relations\HasMany
    {
        return $this->hasMany(VcSection::class);
    }

    public function activities(): Relations\HasMany
    {
        return $this->hasMany(VcActivity::class);
    }
}
