<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class StudyPlan extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'study_plans';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /** @return Relations\BelongsTo<Program, $this> */
    public function program(): Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return Relations\HasMany<StudyModule, $this> */
    public function modules(): Relations\HasMany
    {
        return $this->hasMany(StudyModule::class);
    }

    /** @return Relations\HasMany<DidacticUnit, $this> */
    public function units(): Relations\HasMany
    {
        return $this->hasMany(DidacticUnit::class);
    }
}
