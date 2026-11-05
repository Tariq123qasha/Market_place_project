<?php

namespace App\Providers;

use App\Models\SupportTicket;
use App\Policies\TicketPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        SupportTicket::class => TicketPolicy::class,
        
    // ... الموجود

    \App\Models\DeliveryTask::class   => \App\Policies\Delivery\DeliveryTaskPolicy::class,
    \App\Models\DeliveryAgent::class  => \App\Policies\Delivery\DeliveryAgentPolicy::class,
    \App\Models\DeliveryProof::class  => \App\Policies\Delivery\DeliveryProofPolicy::class,
// ✅ إضافة هذا السطر
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Super Admin has all permissions (bypass all checks)
        Gate::before(function ($user, $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }
        });

        // Define Gates for specific abilities
        Gate::define('view-dashboard', function ($user) {
            return $user->isActive();
        });
Gate::define('access-agent-panel', function ($user) {
    return $user->isDeliveryAgent()
        && $user->deliveryAgent?->status->value === 'active';
});
        Gate::define('manage-users', function ($user) {
            return $user->isAdmin();
        });

        Gate::define('manage-branches', function ($user) {
            return $user->isAdmin() || $user->isSupportAgent();
        });

        Gate::define('manage-products', function ($user) {
            return $user->isAdmin() || $user->isBranch();
        });

        Gate::define('manage-orders', function ($user) {
            return $user->isAdmin() || $user->isBranch() || $user->isSupportAgent();
        });

        Gate::define('view-reports', function ($user) {
            return $user->isAdmin() || $user->isBranch();
        });

        Gate::define('manage-settings', function ($user) {
            return $user->isAdmin();
        });

        Gate::define('access-admin', function ($user) {
            return $user->isAdmin();
        });

        Gate::define('access-branch-panel', function ($user) {
            return $user->isBranch() && $user->isActive();
        });

        Gate::define('access-support-panel', function ($user) {
            return $user->isSupportAgent() && $user->isActive();
        });
    }
}