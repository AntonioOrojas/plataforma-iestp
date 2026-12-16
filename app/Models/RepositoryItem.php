<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class RepositoryItem extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'repository_items';

    protected $guarded = ['id'];

    public function program(): Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function accesses(): Relations\HasMany
    {
        return $this->hasMany(RepositoryAccess::class);
    }
}
