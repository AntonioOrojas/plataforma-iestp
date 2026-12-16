<?php

namespace App\Models\Concerns;

use App\Models\Institute;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToInstitute
{
    public static function bootBelongsToInstitute(): void
    {
        static::addGlobalScope('institute', function (Builder $builder) {
            $tenant = app(Tenant::class);
            if ($tenant->bypassing()) {
                return;
            }
            // Fail-closed: sin tenant resuelto no se devuelve ningún registro.
            $builder->where($builder->getModel()->qualifyColumn('institute_id'), $tenant->id() ?? 0);
        });

        static::creating(function ($model) {
            if (empty($model->institute_id)) {
                $model->institute_id = app(Tenant::class)->id();
            }
            if (empty($model->institute_id)) {
                throw new \LogicException('No se puede crear '.static::class.' sin institute_id (tenant no resuelto).');
            }
        });
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }
}
