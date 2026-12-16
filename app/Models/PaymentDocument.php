<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class PaymentDocument extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'payment_documents';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function items(): Relations\HasMany
    {
        return $this->hasMany(PaymentDocumentItem::class);
    }

    public function issuer(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
