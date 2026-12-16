<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property \Illuminate\Support\Carbon $issued_on
 * @property \Illuminate\Support\Carbon|null $voided_at
 */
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

    /** @return Relations\BelongsTo<Student, $this> */
    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return Relations\HasMany<PaymentDocumentItem, $this> */
    public function items(): Relations\HasMany
    {
        return $this->hasMany(PaymentDocumentItem::class);
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function issuer(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
