<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

/**
 * @property array<string, mixed>|null $settings
 */
class Institute extends Model
{
    use Auditable;

    protected $table = 'institutes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'active' => 'boolean',
        ];
    }

    /** @return Relations\HasMany<Program, $this> */
    public function programs(): Relations\HasMany
    {
        return $this->hasMany(Program::class);
    }

    /** @return Relations\HasMany<User, $this> */
    public function users(): Relations\HasMany
    {
        return $this->hasMany(User::class);
    }

    public const DEFAULT_SETTINGS = [
        'allowed_extensions' => ['pdf', 'docx', 'doc', 'xlsx', 'pptx', 'mp4', 'html', 'zip', 'jpg', 'jpeg', 'png'],
        'max_upload_mb' => 50,
        'passing_grade' => 13,
        'student_code_format' => '{INST}{YEAR}{PROG}{SEQ}',
        'receipt_series' => 'R001',
        'max_absence_percent' => 30,
    ];

    public function setting(string $key, mixed $default = null): mixed
    {
        $settings = is_array($this->settings) ? $this->settings : [];

        return $settings[$key] ?? self::DEFAULT_SETTINGS[$key] ?? $default;
    }
}
