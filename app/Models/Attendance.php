<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Attendance extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'attendances';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<AttendanceSession, $this> */
    public function session(): Relations\BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    /** @return Relations\BelongsTo<EnrollmentUnit, $this> */
    public function enrollmentUnit(): Relations\BelongsTo
    {
        return $this->belongsTo(EnrollmentUnit::class);
    }
}
