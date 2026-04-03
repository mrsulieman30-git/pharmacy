<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use App\Models\Bill;
use App\Models\User;
use App\Models\Clinic;
use App\Observers\BillObserver;
use App\Observers\UserObserver;
use App\Observers\ClinicObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // --- REGISTER OBSERVERS ---
        Bill::observe(BillObserver::class);
        User::observe(UserObserver::class);
        Clinic::observe(ClinicObserver::class);
    }
}
