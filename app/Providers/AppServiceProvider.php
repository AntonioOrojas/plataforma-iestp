<?php

namespace App\Providers;

use App\Listeners\AuthEventSubscriber;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Tenant::class);
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https'); // TDR 5.1.5 / 5.17: HTTPS obligatorio
        }

        Paginator::useBootstrapFive();

        // Política de contraseñas (OWASP ASVS 2.1)
        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers()
            ->when($this->app->environment('production'), fn ($r) => $r->uncompromised()));

        // RBAC: cualquier ability con "modulo.accion" se resuelve contra los permisos del rol.
        Gate::before(function (User $user, string $ability) {
            if (str_contains($ability, '.')) {
                return $user->hasPermission($ability);
            }

            return null;
        });

        Event::subscribe(AuthEventSubscriber::class);

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(30)->by($r->ip()),
        ]);
        RateLimiter::for('public-forms', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id ?: $r->ip()));

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $menu = [];
            $pendingHeader = null;
            foreach (config('menu') as [$label, $route, $perm, $icon]) {
                if (str_starts_with($label, '_')) {
                    $pendingHeader = substr($label, 1);

                    continue;
                }
                if (! $user?->canSeeMenu($perm)) {
                    continue;
                }
                if ($pendingHeader) {
                    $menu[] = ['header' => $pendingHeader];
                    $pendingHeader = null;
                }
                [$name, $param] = array_pad(explode(':', $route, 2), 2, null);
                $menu[] = ['label' => $label, 'url' => route($name, $param ? ['resource' => $param] : []), 'icon' => $icon,
                    'active' => request()->routeIs($name) && (! $param || request()->route('resource') === $param)];
            }
            $view->with('menu', $menu)->with('currentInstitute', \App\Models\Institute::find(app(Tenant::class)->id()));
        });
    }
}
