<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property \Illuminate\Support\Carbon|null $closes_on
 */
class JobOffer extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'job_offers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'closes_on' => 'date',
        ];
    }

    /** @return Relations\BelongsTo<Company, $this> */
    public function company(): Relations\BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return Relations\BelongsTo<Program, $this> */
    public function program(): Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return Relations\HasMany<JobApplication, $this> */
    public function applications(): Relations\HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
