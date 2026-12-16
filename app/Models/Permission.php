<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Permission extends Model
{
    protected $table = 'permissions';

    protected $guarded = ['id'];

    /** @return Relations\BelongsToMany<Role, $this> */
    public function roles(): Relations\BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
