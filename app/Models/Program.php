<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Program extends Model
{
    use BelongsToInstitute, Auditable;

    protected $table = 'programs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /** @return Relations\HasMany<StudyPlan, $this> */
    public function studyPlans(): Relations\HasMany
    {
        return $this->hasMany(StudyPlan::class);
    }

    /** @return Relations\HasMany<Student, $this> */
    public function students(): Relations\HasMany
    {
        return $this->hasMany(Student::class);
    }
}
