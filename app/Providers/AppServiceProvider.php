<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\AccessService::class);
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        Paginator::useTailwind();

        // Central authorisation: inactive => deny all; Super Admin => allow all; dotted abilities ("bookings.view")
        // are resolved by AccessService (deny overrides > allow overrides > roles); everything else falls through to policies.
        \Illuminate\Support\Facades\Gate::before(function (?\App\Models\User $user, string $ability) {
            if (! $user) {
                return null;
            }
            if (! $user->isActive()) {
                return false;
            }
            if ($user->isSuperAdmin()) {
                return true;
            }

            return str_contains($ability, '.') ? app(\App\Services\AccessService::class)->can($user, $ability) : null;
        });
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(
            fn ($user, string $token) => route('admin.password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()])
        );

        View::composer(['layouts.*', 'pdf.*', 'public.*', 'booking.*', 'admin.*'], function ($view) {
            $view->with('site', Setting::all_());
        });

        RateLimiter::for('booking-submit', fn (Request $r) => Limit::perMinute(6)->by($r->ip()));
        RateLimiter::for('status-lookup', fn (Request $r) => [
            Limit::perMinute(5)->by($r->ip()),
            Limit::perHour(20)->by($r->ip()),
        ]);
        RateLimiter::for('admin-login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
    }
}
