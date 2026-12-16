<?php

namespace App\Listeners;

use App\Models\LoginEvent;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;

/** TDR 5.17: control de accesos (ingresos), tiempo de actividad y trazabilidad. */
class AuthEventSubscriber
{
    public function onLogin(Login $event): void
    {
        $req = request();
        /** @var \App\Models\User|null $user */
        $user = $event->user;
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $req->ip(), 'failed_logins' => 0, 'locked_until' => null])->saveQuietly();
        LoginEvent::create([
            'user_id' => $user->id, 'institute_id' => $user->institute_id, 'email' => $user->email,
            'event' => 'login', 'channel' => 'web', 'ip' => $req->ip(),
            'user_agent' => substr((string) $req->userAgent(), 0, 255),
            'logged_in_at' => now(), 'last_activity_at' => now(),
            'session_id' => $req->hasSession() ? $req->session()->getId() : null,
        ]);
    }

    public function onLogout(Logout $event): void
    {
        $req = request();
        if ($req->hasSession()) {
            LoginEvent::query()->where('session_id', $req->session()->getId())->where('event', 'login')
                ->whereNull('logged_out_at')->update(['logged_out_at' => now(), 'last_activity_at' => now()]);
        }
    }

    public function onFailed(Failed $event): void
    {
        $req = request();
        /** @var \App\Models\User|null $user */
        $user = $event->user;
        if ($user) {
            $fails = $user->failed_logins + 1;
            $user->forceFill([
                'failed_logins' => $fails,
                // Bloqueo progresivo de cuenta tras 5 intentos (mitiga fuerza bruta / credential stuffing)
                'locked_until' => $fails >= 5 ? now()->addMinutes(min(60, 5 * ($fails - 4))) : null,
            ])->saveQuietly();
        }
        LoginEvent::create([
            'user_id' => $user?->id, 'institute_id' => $user?->institute_id,
            'email' => substr((string) ($event->credentials['email'] ?? ''), 0, 255),
            'event' => 'failed', 'channel' => $req->is('api/*') ? 'api' : 'web', 'ip' => $req->ip(),
            'user_agent' => substr((string) $req->userAgent(), 0, 255),
        ]);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [Login::class => 'onLogin', Logout::class => 'onLogout', Failed::class => 'onFailed'];
    }
}
