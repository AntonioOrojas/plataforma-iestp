<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class RepositoryAccess extends Model
{
    use BelongsToInstitute;

    protected $table = 'repository_accesses';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return Relations\BelongsTo<RepositoryItem, $this> */
    public function item(): Relations\BelongsTo
    {
        return $this->belongsTo(RepositoryItem::class, 'repository_item_id');
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
