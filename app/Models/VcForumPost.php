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

    public function activity(): Relations\BelongsTo
    {
        return $this->belongsTo(VcActivity::class, 'vc_activity_id');
    }

    public function user(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): Relations\HasMany
    {
        return $this->hasMany(VcForumPost::class, 'parent_id');
    }
}
