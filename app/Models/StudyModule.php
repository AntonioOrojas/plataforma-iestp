<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class StudyModule extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'study_modules';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<StudyPlan, $this> */
    public function studyPlan(): Relations\BelongsTo
    {
        return $this->belongsTo(StudyPlan::class);
    }

    /** @return Relations\HasMany<DidacticUnit, $this> */
    public function units(): Relations\HasMany
    {
        return $this->hasMany(DidacticUnit::class);
    }
}
