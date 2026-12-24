<?php

namespace App\Providers;

use App\Domain\Sellers\Models\Vendor;
use App\Domain\Sellers\Policies\VendorPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register application bindings here as the modules grow.
    }

    public function boot(): void
    {
        Gate::policy(Vendor::class, VendorPolicy::class);
    }
}
