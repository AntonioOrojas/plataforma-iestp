<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class StudentCv extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'student_cvs';

    protected $guarded = ['id'];

    /** @return Relations\BelongsTo<Student, $this> */
    public function student(): Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
