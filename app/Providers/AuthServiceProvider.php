<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        // Additional gates
        Gate::define('access-admin', function (User $user) {
            return $user->hasRole('admin');
        });

        Gate::define('manage-quran-content', function (User $user) {
            return $user->hasPermissionTo('manage quran content');
        });

        Gate::define('view-reports', function (User $user) {
            return $user->hasPermissionTo('view reports');
        });

        $this->registerRateLimiters();
    }

    /**
     * حدود المحاولات على نقاط الدخول العامة (منع تخمين كلمات المرور وإغراق البريد).
     */
    protected function registerRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(3)->by($key);
        });
    }
}
