<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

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

    public function company(): Relations\BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function program(): Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function applications(): Relations\HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
