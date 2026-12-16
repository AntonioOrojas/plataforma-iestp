<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/** TDR 5.17: registro de acciones con trazabilidad a la identidad. */
trait Auditable
{
    /** Campos que nunca se registran en el log. */
    protected static array $auditExclude = ['password', 'remember_token', 'updated_at', 'created_at', 'tracking_token'];

    public static function bootAuditable(): void
    {
        static::created(fn ($m) => $m->writeAudit('created', [], $m->getAttributes()));
        static::updated(function ($m) {
            $changes = $m->getChanges();
            if (array_diff(array_keys($changes), static::$auditExclude) === []) {
                return;
            }
            $m->writeAudit('updated', array_intersect_key($m->getOriginal(), $changes), $changes);
        });
        static::deleted(fn ($m) => $m->writeAudit('deleted', $m->getOriginal(), []));
    }

    protected function writeAudit(string $action, array $old, array $new): void
    {
        $strip = fn (array $a) => array_diff_key($a, array_flip(static::$auditExclude));
        $request = app()->runningInConsole() ? null : request();
        AuditLog::create([
            'institute_id' => $this->institute_id ?? auth()->user()?->institute_id,
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => static::class,
            'auditable_id' => $this->getKey(),
            'old_values' => $strip($old) ?: null,
            'new_values' => $strip($new) ?: null,
            'ip' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 255) ?: null,
            'url' => $request ? substr($request->path(), 0, 255) : null,
        ]);
    }
}
