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

    public function studyPlan(): Relations\BelongsTo
    {
        return $this->belongsTo(StudyPlan::class);
    }

    public function units(): Relations\HasMany
    {
        return $this->hasMany(DidacticUnit::class);
    }
}
