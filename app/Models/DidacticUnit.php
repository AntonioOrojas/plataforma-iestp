<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property float|null $best_grade
 * @property string $state
 */
class DidacticUnit extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'didactic_units';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<StudyPlan, $this> */
    public function studyPlan(): Relations\BelongsTo
    {
        return $this->belongsTo(StudyPlan::class);
    }

    /** @return Relations\BelongsTo<StudyModule, $this> */
    public function module(): Relations\BelongsTo
    {
        return $this->belongsTo(StudyModule::class, 'study_module_id');
    }

    /** @return Relations\BelongsTo<DidacticUnit, $this> */
    public function prerequisite(): Relations\BelongsTo
    {
        return $this->belongsTo(DidacticUnit::class, 'prerequisite_id');
    }
}
