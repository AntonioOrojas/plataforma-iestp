<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class ProcedureRequest extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'procedure_requests';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'attended_at' => 'datetime',
        ];
    }

    /** @return Relations\HasMany<ProcedureMovement, $this> */
    public function movements(): Relations\HasMany
    {
        return $this->hasMany(ProcedureMovement::class);
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function currentUser(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'current_user_id');
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
