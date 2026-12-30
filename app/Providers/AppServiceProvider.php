<?php

namespace App\Providers;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Policies\ProductPolicy;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Sellers\Policies\VendorPolicy;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Support\Facades\Event;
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
        Event::listen(Registered::class, SendEmailVerificationNotification::class);

        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        Gate::policy(Vendor::class, VendorPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
    }
}
