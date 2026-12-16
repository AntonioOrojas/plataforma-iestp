<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Cierra la sesión de cuentas dadas de baja y fuerza el cambio de contraseña inicial. */
class EnsureAccountUsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->active) {
            if ($request->expectsJson()) {
                $user->currentAccessToken()?->delete(); // @phpstan-ignore nullsafe.neverNull (null en sesiones web)

                return response()->json(['message' => 'Cuenta inactiva.'], 403);
            }
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Su cuenta ha sido desactivada.']);
        }
        if ($user && $user->must_change_password && ! $request->expectsJson()
            && ! $request->routeIs('password.change', 'password.change.update', 'logout')) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
