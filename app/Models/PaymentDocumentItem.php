<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class PaymentDocumentItem extends Model
{
    protected $table = 'payment_document_items';

    protected $guarded = ['id'];

    public function document(): Relations\BelongsTo
    {
        return $this->belongsTo(PaymentDocument::class, 'payment_document_id');
    }

    public function concept(): Relations\BelongsTo
    {
        return $this->belongsTo(PaymentConcept::class, 'payment_concept_id');
    }

    public function debt(): Relations\BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }
}
