<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property \Illuminate\Support\Carbon|null $locked_until
 * @property \Illuminate\Support\Carbon|null $last_login_at
 */
class User extends Authenticatable
{
    use Auditable, HasApiTokens, HasFactory, Notifiable;

    /** Roles de sistema con alcance multi-IESTP. */
    public const SUPERADMIN = 'superadmin';

    public const SUPERVISOR = 'supervisor-pp147';

    protected $fillable = ['institute_id', 'name', 'dni', 'email', 'phone', 'password', 'active', 'must_change_password'];

    protected $hidden = ['password', 'remember_token'];

    private ?Collection $permissionCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',   // bcrypt/argon2id: hash irreversible (TDR 5.1.5)
            'active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /** @return Relations\BelongsTo<Institute, $this> */
    public function institute(): Relations\BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    /** @return Relations\BelongsToMany<Role, $this> */
    public function roles(): Relations\BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /** @return Relations\HasOne<Student, $this> */
    public function student(): Relations\HasOne
    {
        return $this->hasOne(Student::class);
    }

    /** @return Relations\HasOne<Teacher, $this> */
    public function teacher(): Relations\HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function hasRole(string ...$slugs): bool
    {
        return $this->roles->whereIn('slug', $slugs)->isNotEmpty();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::SUPERADMIN);
    }

    /** Usuarios con alcance sobre varios IESTP (pueden cambiar de institución activa). */
    public function isCrossTenant(): bool
    {
        return $this->hasRole(self::SUPERADMIN, self::SUPERVISOR);
    }

    public function permissionSlugs(): Collection
    {
        return $this->permissionCache ??= Permission::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $this->roles->pluck('id')))
            ->pluck('slug');
    }

    public function hasPermission(string $slug): bool
    {
        return $this->isSuperAdmin() || $this->permissionSlugs()->contains($slug);
    }

    /** Ítems de menú personales: solo si la cuenta está vinculada a un estudiante/docente. */
    public function canSeeMenu(?string $perm): bool
    {
        if (! $perm) {
            return true;
        }
        if (in_array($perm, ['estudiante.portal', 'bolsa.postular'], true)) {
            return (bool) $this->student && $this->hasPermission($perm);
        }
        if ($perm === 'docente.portal') {
            return (bool) $this->teacher && $this->hasPermission($perm);
        }
        if ($perm === 'aula.participar') {
            return ($this->student || $this->teacher) && ($this->hasPermission($perm) || $this->hasPermission('aula.gestionar'));
        }

        return $this->hasPermission($perm);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}
