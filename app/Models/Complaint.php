<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Complaint extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'complaints';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'anonymous' => 'boolean',
        ];
    }

    /** @return Relations\HasMany<ComplaintFollowup, $this> */
    public function followups(): Relations\HasMany
    {
        return $this->hasMany(ComplaintFollowup::class);
    }

    /** @return Relations\BelongsTo<User, $this> */
    public function assignee(): Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
