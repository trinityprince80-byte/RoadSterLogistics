<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\{Order,Vehicle,Payment,Shipment};
use App\Policies\{OrderPolicy,VehiclePolicy,PaymentPolicy,ShipmentPolicy};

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
        Gate::policy(Order::class,OrderPolicy::class);
        Gate::policy(Vehicle::class,VehiclePolicy::class);
        Gate::policy(Payment::class,PaymentPolicy::class);
        Gate::policy(Shipment::class,ShipmentPolicy::class);
    }
}
