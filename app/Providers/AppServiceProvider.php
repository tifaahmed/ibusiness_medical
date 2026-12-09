<?php

namespace App\Providers;

use App\Enums\User\UserRoleEnum;
use App\Models\Facility;
use App\Models\FacilityBranch;
use App\Models\FacilityManager;
use App\Models\User;
use App\Observers\FacilityAuditObserver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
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

        \Illuminate\Support\Facades\Gate::policy(\App\Models\Store::class, \App\Policies\StorePolicy::class);
        \Illuminate\Support\Facades\Gate::define('merchant-access', function (User $user): bool {
            return $user->activeMerchantStores()->exists();
        });

        \Illuminate\Support\Facades\Route::model('change', \App\Models\NationalIdChangeRequest::class);

        Vite::prefetch(concurrency: 3);

        // Remember the request's first logged error so failed admin saves can show it (see CapturedError).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Log\Events\MessageLogged::class, [\App\Support\CapturedError::class, 'listen']);

        // Silent unless a bulk tool names itself — see App\Support\FacilityAudit.
        Facility::observe(FacilityAuditObserver::class);
        FacilityBranch::observe(FacilityAuditObserver::class);
        FacilityManager::observe(FacilityAuditObserver::class);

        // Tell the iCafe storefront when its products/offers/orders change (no-op without ICAFE_WEBHOOK_URL).
        \App\Models\Product::observe(\App\Observers\IcafeSyncObserver::class);
        \App\Models\Offer::observe(\App\Observers\IcafeSyncObserver::class);
        \App\Models\ProductType::observe(\App\Observers\IcafeSyncObserver::class);
        \App\Models\Order::observe(\App\Observers\IcafeSyncObserver::class);

        /*
         * The super admin passes every permission check, by virtue of the role
         * rather than by what happens to be in `role_has_permissions`.
         *
         * Before this, "super admin" meant "a role that was synced with every
         * permission the last time somebody ran PermissionSeeder". Adding a
         * permission to UserPermissionEnum and shipping the feature that uses
         * it therefore locked the super admin out of it until the seeder was
         * re-run — which is exactly how `manage settings` came to 403 the one
         * account that is supposed to be able to reach everything.
         *
         * `spatie/laravel-permission`'s route middleware asks `canAny()`, which
         * goes through the Gate, so this covers the `permission:` middleware,
         * `@can` in templates and every policy check alike.
         *
         * It returns null rather than false for everyone else: false here would
         * be a verdict, ending the check before the real permission lookup ever
         * ran. Null means "no opinion — carry on", which is what a non-super
         * admin needs.
         */
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole(UserRoleEnum::SUPER_ADMIN) ? true : null;
        });
    }
}
