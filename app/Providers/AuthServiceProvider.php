<?php

namespace App\Providers;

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
        \App\Models\LabOrder::class => \App\Policies\LabPolicy::class,
        \App\Models\Order::class => \App\Policies\OrderPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Define specific Gates if needed
        Gate::define('view-lab', function ($user) {
            return $user->hasPermission('view_lab_dashboard')
                || in_array($user->role, ['Lab Technician', 'Pathologist', 'Admin', 'Super Admin']);
        });
    }
}
