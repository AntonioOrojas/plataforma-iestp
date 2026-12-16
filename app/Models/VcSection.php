<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class VcSection extends Model
{
    use BelongsToInstitute;

    protected $table = 'vc_sections';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
        ];
    }

    /** @return Relations\BelongsTo<CourseSection, $this> */
    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    /** @return Relations\BelongsTo<VcSection, $this> */
    public function parent(): Relations\BelongsTo
    {
        return $this->belongsTo(VcSection::class, 'parent_id');
    }

    /** @return Relations\HasMany<VcSection, $this> */
    public function children(): Relations\HasMany
    {
        return $this->hasMany(VcSection::class, 'parent_id');
    }

    /** @return Relations\HasMany<VcResource, $this> */
    public function resources(): Relations\HasMany
    {
        return $this->hasMany(VcResource::class);
    }

    /** @return Relations\HasMany<VcActivity, $this> */
    public function activities(): Relations\HasMany
    {
        return $this->hasMany(VcActivity::class);
    }
}
