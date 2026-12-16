<?php

namespace App\Http\Middleware;

use App\Models\LoginEvent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** TDR 5.17: tiempo de actividad. Actualiza last_activity_at como máximo una vez por minuto. */
class TrackActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->user() && $request->hasSession()) {
            $key = 'activity_touched_at';
            if (now()->timestamp - (int) $request->session()->get($key, 0) >= 60) {
                $request->session()->put($key, now()->timestamp);
                LoginEvent::query()
                    ->where('session_id', $request->session()->getId())
                    ->where('event', 'login')
                    ->update(['last_activity_at' => now()]);
            }
        }

        return $response;
    }
}
