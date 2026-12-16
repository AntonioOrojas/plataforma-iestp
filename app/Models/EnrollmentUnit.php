<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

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

    public function enrollment(): Relations\BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function grades(): Relations\HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function attendances(): Relations\HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
