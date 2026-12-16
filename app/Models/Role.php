<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Role extends Model
{
    use Auditable;

    protected $table = 'roles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /** @return Relations\BelongsToMany<Permission, $this> */
    public function permissions(): Relations\BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /** @return Relations\BelongsToMany<User, $this> */
    public function users(): Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
