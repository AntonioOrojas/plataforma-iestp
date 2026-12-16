<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property \Illuminate\Support\Carbon|null $opens_at
 * @property \Illuminate\Support\Carbon|null $closes_at
 */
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

    /** @return Relations\BelongsTo<CourseSection, $this> */
    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    /** @return Relations\BelongsTo<VcSection, $this> */
    public function section(): Relations\BelongsTo
    {
        return $this->belongsTo(VcSection::class, 'vc_section_id');
    }

    /** @return Relations\HasMany<VcQuestion, $this> */
    public function questions(): Relations\HasMany
    {
        return $this->hasMany(VcQuestion::class);
    }

    /** @return Relations\HasMany<VcSubmission, $this> */
    public function submissions(): Relations\HasMany
    {
        return $this->hasMany(VcSubmission::class);
    }

    /** @return Relations\HasMany<VcForumPost, $this> */
    public function posts(): Relations\HasMany
    {
        return $this->hasMany(VcForumPost::class);
    }

    /** @return Relations\BelongsTo<EvaluationIndicator, $this> */
    public function indicator(): Relations\BelongsTo
    {
        return $this->belongsTo(EvaluationIndicator::class, 'evaluation_indicator_id');
    }
}
