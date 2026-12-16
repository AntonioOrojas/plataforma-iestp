<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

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

    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function concept(): Relations\BelongsTo
    {
        return $this->belongsTo(PaymentConcept::class, 'payment_concept_id');
    }

    public function schedule(): Relations\BelongsTo
    {
        return $this->belongsTo(PaymentSchedule::class, 'payment_schedule_id');
    }
}
