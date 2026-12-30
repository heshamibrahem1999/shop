<?php

namespace App\Providers;

use App\Application\Storefront\PriceDropService;
use App\Application\Storefront\StorefrontCache;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Policies\ProductPolicy;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Sellers\Policies\VendorPolicy;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        Gate::define('viewHorizon', fn (User $user): bool => $user->isAdmin());

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)
            ->by($request->user()?->getKey() ?: $request->ip()));

        RateLimiter::for('api-auth', fn (Request $request): Limit => Limit::perMinute(10)
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        // Public storefront caches (homepage sections, category nav,
        // sitemap) are versioned; any catalog/store change bumps the
        // version so the next request rebuilds them.
        $flushStorefront = fn () => app(StorefrontCache::class)->flush();

        foreach ([Product::class, Category::class, Vendor::class] as $model) {
            $model::saved($flushStorefront);
            $model::deleted($flushStorefront);
        }

        // Saved-item price drops: checked whenever a product is
        // saved (price edits, flash deals starting, and so on).
        Product::saved(fn (Product $product) => app(PriceDropService::class)->checkProduct($product));
    }
}
