<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('vendor.pagination.custom');
        Paginator::defaultSimpleView('vendor.pagination.custom-simple');

        View::composer('*', function ($view) {
            $view->with('appSetting', Setting::current());
        });

        // Admin has unrestricted access to every ability.
        Gate::before(fn (User $user, string $ability) => $user->isAdmin() ? true : null);

        // Abilities available to both admin and staff.
        foreach (['manage-customers', 'manage-suppliers', 'manage-ledgers', 'manage-transactions', 'manage-reminders', 'view-reports'] as $ability) {
            Gate::define($ability, fn (User $user) => $user->isActive() && in_array($user->role, ['admin', 'staff'], true));
        }

        // Admin-only abilities.
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
    }
}
