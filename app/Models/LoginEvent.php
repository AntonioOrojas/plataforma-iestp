<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class LoginEvent extends Model
{
    protected $table = 'login_events';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'logged_in_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'logged_out_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
