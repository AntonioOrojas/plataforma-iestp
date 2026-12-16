<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class SupportTicketMessage extends Model
{
    protected $table = 'support_ticket_messages';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<SupportTicket, $this> */
    public function ticket(): Relations\BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
