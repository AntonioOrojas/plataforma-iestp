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

    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function parent(): Relations\BelongsTo
    {
        return $this->belongsTo(VcSection::class, 'parent_id');
    }

    public function children(): Relations\HasMany
    {
        return $this->hasMany(VcSection::class, 'parent_id');
    }

    public function resources(): Relations\HasMany
    {
        return $this->hasMany(VcResource::class);
    }

    public function activities(): Relations\HasMany
    {
        return $this->hasMany(VcActivity::class);
    }
}
