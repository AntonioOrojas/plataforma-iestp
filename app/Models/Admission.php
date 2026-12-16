<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Admission extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'admissions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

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

    /** @return Relations\BelongsTo<Student, $this> */
    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->last_name.', '.$this->first_name);
    }
}
