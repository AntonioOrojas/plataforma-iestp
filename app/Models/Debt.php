<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property \Illuminate\Support\Carbon|null $due_on
 */
class Debt extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'debts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
        ];
    }

    /** @return Relations\BelongsTo<Student, $this> */
    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return Relations\BelongsTo<PaymentConcept, $this> */
    public function concept(): Relations\BelongsTo
    {
        return $this->belongsTo(PaymentConcept::class, 'payment_concept_id');
    }

    /** @return Relations\BelongsTo<PaymentSchedule, $this> */
    public function schedule(): Relations\BelongsTo
    {
        return $this->belongsTo(PaymentSchedule::class, 'payment_schedule_id');
    }
}
