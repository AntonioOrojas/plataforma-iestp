<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class AbsenceJustification extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'absence_justifications';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return Relations\BelongsTo<Student, $this> */
    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return Relations\BelongsTo<CourseSection, $this> */
    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function reviewer(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
