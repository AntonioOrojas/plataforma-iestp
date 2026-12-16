<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class SupportTicket extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'support_tickets';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function assignee(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return Relations\HasMany<SupportTicketMessage, $this> */
    public function messages(): Relations\HasMany
    {
        return $this->hasMany(SupportTicketMessage::class);
    }
}
