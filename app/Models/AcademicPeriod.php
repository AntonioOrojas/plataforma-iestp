<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property int $open_sections
 */
class AcademicPeriod extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'academic_periods';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'enrollment_starts_on' => 'date',
            'enrollment_ends_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    /** @return Relations\HasMany<EnrollmentGroup, $this> */
    public function groups(): Relations\HasMany
    {
        return $this->hasMany(EnrollmentGroup::class);
    }

    /** @return Relations\HasMany<CalendarEvent, $this> */
    public function events(): Relations\HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'abierto';
    }
}
