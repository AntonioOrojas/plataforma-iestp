<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class VcQuestion extends Model
{
    use BelongsToInstitute;

    protected $table = 'vc_questions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }

    /** @return Relations\BelongsTo<VcActivity, $this> */
    public function activity(): Relations\BelongsTo
    {
        return $this->belongsTo(VcActivity::class, 'vc_activity_id');
    }
}
