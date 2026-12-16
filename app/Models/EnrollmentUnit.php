<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property int $absences
 * @property int $faltas
 * @property float|null $cr
 * @property float|null $pts
 * @property float|null $best
 * @property int|null $ok
 * @property int|null $en_curso
 */
class EnrollmentUnit extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'enrollment_units';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'approved' => 'boolean',
            'withdrawn_at' => 'datetime',
        ];
    }

    /** @return Relations\BelongsTo<Enrollment, $this> */
    public function enrollment(): Relations\BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /** @return Relations\BelongsTo<CourseSection, $this> */
    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    /** @return Relations\HasMany<Grade, $this> */
    public function grades(): Relations\HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /** @return Relations\HasMany<Attendance, $this> */
    public function attendances(): Relations\HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
