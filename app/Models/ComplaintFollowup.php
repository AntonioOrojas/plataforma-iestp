<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class ComplaintFollowup extends Model
{
    protected $table = 'complaint_followups';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'visible_to_reporter' => 'boolean',
        ];
    }

    /** @return Relations\BelongsTo<Complaint, $this> */
    public function complaint(): Relations\BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
