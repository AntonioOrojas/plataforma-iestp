<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Grade extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'grades';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<EnrollmentUnit, $this> */
    public function enrollmentUnit(): Relations\BelongsTo
    {
        return $this->belongsTo(EnrollmentUnit::class);
    }

    /** @return Relations\BelongsTo<EvaluationIndicator, $this> */
    public function indicator(): Relations\BelongsTo
    {
        return $this->belongsTo(EvaluationIndicator::class, 'evaluation_indicator_id');
    }
}
