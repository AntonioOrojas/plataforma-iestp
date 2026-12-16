<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class AttendanceSession extends Model
{
    use BelongsToInstitute;

    protected $table = 'attendance_sessions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
        ];
    }

    /** @return Relations\BelongsTo<CourseSection, $this> */
    public function courseSection(): Relations\BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    /** @return Relations\HasMany<Attendance, $this> */
    public function attendances(): Relations\HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
