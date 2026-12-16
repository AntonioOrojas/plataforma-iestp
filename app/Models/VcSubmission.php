<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class VcSubmission extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'vc_submissions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }

    public function activity(): Relations\BelongsTo
    {
        return $this->belongsTo(VcActivity::class, 'vc_activity_id');
    }

    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
