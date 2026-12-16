<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class EnrollmentGroup extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'enrollment_groups';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<AcademicPeriod, $this> */
    public function period(): Relations\BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /** @return Relations\BelongsTo<Program, $this> */
    public function program(): Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return Relations\BelongsTo<StudyPlan, $this> */
    public function studyPlan(): Relations\BelongsTo
    {
        return $this->belongsTo(StudyPlan::class);
    }

    /** @return Relations\HasMany<CourseSection, $this> */
    public function courseSections(): Relations\HasMany
    {
        return $this->hasMany(CourseSection::class);
    }

    /** @return Relations\HasMany<Enrollment, $this> */
    public function enrollments(): Relations\HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
