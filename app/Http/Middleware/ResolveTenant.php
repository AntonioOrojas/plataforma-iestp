<?php

namespace App\Http\Middleware;

use App\Models\Institute;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resuelve el IESTP activo. Usuarios de un IESTP quedan fijados a su institute_id;
 * superadmin / supervisor PP147 eligen la institución activa (sesión o cabecera X-Institute en API).
 */
class ResolveTenant
{
    public function __construct(private Tenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Sesión web o token Bearer (Sanctum). Se resuelve aquí porque este middleware corre antes del binding.
        $user = $request->user() ?? ($request->bearerToken() ? auth('sanctum')->user() : null);
        if (! $user) {
            return $next($request);
        }

        if ($user->isCrossTenant()) {
            $id = (int) ($request->hasSession() ? $request->session()->get('tenant_id') : $request->header('X-Institute'));
            // Si la institución elegida fue eliminada, se vuelve a la primera disponible.
            $id = ($id && Institute::whereKey($id)->exists() ? $id : null) ?: $user->institute_id ?: Institute::query()->orderBy('id')->value('id');
            $this->tenant->set($id ? (int) $id : null);
        } else {
            $this->tenant->set($user->institute_id);
        }

        return $next($request);
    }
}
