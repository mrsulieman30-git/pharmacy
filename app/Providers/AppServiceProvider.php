<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use App\Models\Bill;               // <--- Import Bill Model
use App\Observers\BillObserver;    // <--- Import the Observer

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
        Vite::prefetch(concurrency: 3);

        // --- REGISTER OBSERVERS ---
        // This makes the "Payment -> Unlock Lab Order" magic happen automatically.
        Bill::observe(BillObserver::class);
    }
}
