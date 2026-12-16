<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class VcActivity extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'vc_activities';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'visible' => 'boolean',
        ];
    }

    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function section(): Relations\BelongsTo
    {
        return $this->belongsTo(VcSection::class, 'vc_section_id');
    }

    public function questions(): Relations\HasMany
    {
        return $this->hasMany(VcQuestion::class);
    }

    public function submissions(): Relations\HasMany
    {
        return $this->hasMany(VcSubmission::class);
    }

    public function posts(): Relations\HasMany
    {
        return $this->hasMany(VcForumPost::class);
    }

    public function indicator(): Relations\BelongsTo
    {
        return $this->belongsTo(EvaluationIndicator::class, 'evaluation_indicator_id');
    }
}
