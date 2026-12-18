<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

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

    public function programs(): Relations\HasMany
    {
        return $this->hasMany(Program::class);
    }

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
        return ($this->settings ?? [])[$key] ?? self::DEFAULT_SETTINGS[$key] ?? $default;
    }

    // ---------- Marca propia de la institución (login, panel, documentos) ----------

    /** Color validado (#rrggbb). Nunca se imprime un valor que no cumpla el patrón (evita inyección CSS). */
    private static function color(?string $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
    }

    public function brandPrimary(): string
    {
        return self::color(($this->settings['brand'] ?? [])['primary'] ?? null, config('branding.primary'));
    }

    public function brandSecondary(): string
    {
        return self::color(($this->settings['brand'] ?? [])['secondary'] ?? null, config('branding.secondary'));
    }

    public function brandWelcome(): ?string
    {
        return ($this->settings['brand'] ?? [])['welcome'] ?? null;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset('storage/'.$this->logo_path) : null;
    }

    public function loginUrl(): string
    {
        return route('login.institute', strtolower($this->code));
    }
}
