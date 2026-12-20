<?php

namespace App\Providers;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Reminder;
use App\Models\Setting;
use App\Models\Sheet;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AppCache;
use App\Support\SheetContext;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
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

        Setting::applyTimezone();

        Paginator::defaultView('vendor.pagination.custom');
        Paginator::defaultSimpleView('vendor.pagination.custom-simple');

        View::composer('*', function ($view) {
            $view->with('appSetting', Setting::current());
        });

        View::composer([
            'layouts.app',
            'layouts.partials.sidebar',
            'layouts.partials.topbar',
            'layouts.partials.sheet-modal',
        ], function ($view) {
            if (auth()->check()) {
                $view->with('activeSheet', SheetContext::active());
                $view->with('accessibleSheets', SheetContext::accessibleFor(auth()->user()));
            }
        });

        // Super Admin and Admin have unrestricted access to all abilities.
        Gate::before(fn (User $user, string $ability) => $user->isAdmin() ? true : null);

        // Abilities available to both admin and staff.
        foreach (['manage-customers', 'manage-suppliers', 'manage-ledgers', 'manage-transactions', 'manage-reminders', 'view-reports'] as $ability) {
            Gate::define($ability, fn (User $user) => $user->isActive() && in_array($user->role, ['super_admin', 'admin', 'staff'], true));
        }

        // Admin / Super Admin abilities.
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('manage-sheets', fn (User $user) => $user->isAdmin());

        // Invalidate short-TTL read caches whenever core entities change.
        foreach ([Customer::class, Supplier::class, Ledger::class, Transaction::class, Area::class, Reminder::class, Setting::class] as $model) {
            $model::saved(fn () => AppCache::bump());
            $model::deleted(fn () => AppCache::bump());
        }

        Setting::saved(fn () => Setting::applyTimezone());

        Event::listen(TransactionRolledBack::class, fn () => AppCache::rollbackPendingBump());

        Sheet::saved(function () {
            SheetContext::reset(true, false);
            AppCache::bump();
        });
        Sheet::deleted(function () {
            SheetContext::reset(true, false);
            AppCache::bump();
        });
    }
}
