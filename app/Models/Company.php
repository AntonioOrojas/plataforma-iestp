<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Company extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'companies';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /** @return Relations\HasMany<JobOffer, $this> */
    public function offers(): Relations\HasMany
    {
        return $this->hasMany(JobOffer::class);
    }
}
