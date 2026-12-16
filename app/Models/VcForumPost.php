<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class VcForumPost extends Model
{
    use BelongsToInstitute;

    protected $table = 'vc_forum_posts';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<VcActivity, $this> */
    public function activity(): Relations\BelongsTo
    {
        return $this->belongsTo(VcActivity::class, 'vc_activity_id');
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return Relations\HasMany<VcForumPost, $this> */
    public function replies(): Relations\HasMany
    {
        return $this->hasMany(VcForumPost::class, 'parent_id');
    }
}
