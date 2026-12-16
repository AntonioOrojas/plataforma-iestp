<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class JobApplication extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'job_applications';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<JobOffer, $this> */
    public function offer(): Relations\BelongsTo
    {
        return $this->belongsTo(JobOffer::class, 'job_offer_id');
    }

    /** @return Relations\BelongsTo<Student, $this> */
    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
