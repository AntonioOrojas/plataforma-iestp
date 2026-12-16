<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class VcResource extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'vc_resources';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<VcSection, $this> */
    public function section(): Relations\BelongsTo
    {
        return $this->belongsTo(VcSection::class, 'vc_section_id');
    }
}
