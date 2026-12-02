<?php

namespace App\Providers;

use App\Enums\UserRole;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Super Admins pass every Gate / Policy check.
        Gate::before(function ($user, $ability) {
            return method_exists($user, 'effectiveRole')
                && $user->effectiveRole() === UserRole::SUPER_ADMIN ? true : null;
        });

        // Always generate https:// links in production (behind cPanel proxy).
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Strong password policy for every admin account.
        Password::defaults(fn () => Password::min(12)->letters()->mixedCase()->numbers()->symbols());

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // Login: 5 attempts / minute per (email + IP), and 20 / minute per IP
        // across all emails (stops credential stuffing from one address).
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by('login:'.$email.'|'.$request->ip()),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
            ];
        });

        // Public forms (contact, job applications): 3 / minute, 20 / day per IP.
        RateLimiter::for('forms', function (Request $request) {
            return [
                Limit::perMinute(3)->by('forms:'.$request->ip()),
                Limit::perDay(20)->by('forms-day:'.$request->ip()),
            ];
        });

        // Authenticated admin traffic: generous, but caps scripted abuse.
        RateLimiter::for('admin', function (Request $request) {
            return Limit::perMinute(120)->by('admin:'.($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        // Everything public: 120 requests / minute per IP.
        RateLimiter::for('public', function (Request $request) {
            return Limit::perMinute(120)->by('public:'.$request->ip());
        });
    }
}
