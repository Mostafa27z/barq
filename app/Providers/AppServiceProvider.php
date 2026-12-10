<?php

namespace App\Providers;

use App\Contracts\SocialTokenVerifierInterface;
use App\Models\User;
use App\Services\SocialTokenVerifier;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SocialTokenVerifierInterface::class, SocialTokenVerifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-bookings', function (User $user): bool {
            if (! $user->is_active || ! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_CUSTOMER_SERVICE], true)) {
                return false;
            }

            if ($user->currentAccessToken()) {
                return $user->tokenCan('manage-bookings');
            }

            return true;
        });
    }
}
