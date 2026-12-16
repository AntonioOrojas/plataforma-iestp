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

    public function period(): Relations\BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function program(): Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function studyPlan(): Relations\BelongsTo
    {
        return $this->belongsTo(StudyPlan::class);
    }

    public function courseSections(): Relations\HasMany
    {
        return $this->hasMany(CourseSection::class);
    }

    public function enrollments(): Relations\HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
