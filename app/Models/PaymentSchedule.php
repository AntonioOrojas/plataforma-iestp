<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class PaymentSchedule extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'payment_schedules';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'generated' => 'boolean',
        ];
    }

    public function period(): Relations\BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function concept(): Relations\BelongsTo
    {
        return $this->belongsTo(PaymentConcept::class, 'payment_concept_id');
    }

    public function program(): Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
