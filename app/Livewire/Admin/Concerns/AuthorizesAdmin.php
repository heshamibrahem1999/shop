<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Support\Facades\Gate;

/**
 * Defense in depth for admin components: the routes already require
 * the admin middleware, and this re-checks the same rule on every
 * Livewire request (initial render and later actions), so a component
 * can never be driven by a non-admin account.
 */
trait AuthorizesAdmin
{
    public function bootAuthorizesAdmin(): void
    {
        Gate::authorize('admin');
    }
}
