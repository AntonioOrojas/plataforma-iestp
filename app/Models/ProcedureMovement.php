<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class ProcedureMovement extends Model
{
    protected $table = 'procedure_movements';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<ProcedureRequest, $this> */
    public function procedure(): Relations\BelongsTo
    {
        return $this->belongsTo(ProcedureRequest::class, 'procedure_request_id');
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function fromUser(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function toUser(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
