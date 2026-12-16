<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property \Illuminate\Support\Carbon $enrolled_on
 */
class Enrollment extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'enrollments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'enrolled_on' => 'date',
            'withdrawn_at' => 'datetime',
        ];
    }

    /** @return Relations\BelongsTo<AcademicPeriod, $this> */
    public function period(): Relations\BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /** @return Relations\BelongsTo<Student, $this> */
    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return Relations\BelongsTo<EnrollmentGroup, $this> */
    public function group(): Relations\BelongsTo
    {
        return $this->belongsTo(EnrollmentGroup::class, 'enrollment_group_id');
    }

    /** @return Relations\HasMany<EnrollmentUnit, $this> */
    public function units(): Relations\HasMany
    {
        return $this->hasMany(EnrollmentUnit::class);
    }
}
