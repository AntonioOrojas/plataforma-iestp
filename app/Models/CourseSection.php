<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property int $students
 * @property int $activities_count
 * @property int $resources
 * @property int $views
 * @property int|float|null $completion
 */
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

    /** @return Relations\BelongsTo<AcademicPeriod, $this> */
    public function period(): Relations\BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /** @return Relations\BelongsTo<EnrollmentGroup, $this> */
    public function group(): Relations\BelongsTo
    {
        return $this->belongsTo(EnrollmentGroup::class, 'enrollment_group_id');
    }

    /** @return Relations\BelongsTo<DidacticUnit, $this> */
    public function unit(): Relations\BelongsTo
    {
        return $this->belongsTo(DidacticUnit::class, 'didactic_unit_id');
    }

    /** @return Relations\BelongsTo<Teacher, $this> */
    public function teacher(): Relations\BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /** @return Relations\HasMany<Schedule, $this> */
    public function schedules(): Relations\HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /** @return Relations\HasMany<EvaluationIndicator, $this> */
    public function indicators(): Relations\HasMany
    {
        return $this->hasMany(EvaluationIndicator::class);
    }

    /** @return Relations\HasMany<EnrollmentUnit, $this> */
    public function enrollmentUnits(): Relations\HasMany
    {
        return $this->hasMany(EnrollmentUnit::class);
    }

    /** @return Relations\HasMany<AttendanceSession, $this> */
    public function attendanceSessions(): Relations\HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    /** @return Relations\HasMany<VcSection, $this> */
    public function vcSections(): Relations\HasMany
    {
        return $this->hasMany(VcSection::class);
    }

    /** @return Relations\HasMany<VcActivity, $this> */
    public function activities(): Relations\HasMany
    {
        return $this->hasMany(VcActivity::class);
    }
}
