<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Schedule extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'schedules';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<CourseSection, $this> */
    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }
}
