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

    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function reviewer(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
