<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSellerAccount
{
    /**
     * The seller workspace is for seller accounts and for team members
     * invited into a store from a buyer account. Everyone else shops on
     * the storefront; per-store policies still gate each screen.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && ($user->isSeller() || $user->hasActiveVendorMembership()),
            403,
            'This area is for seller accounts.',
        );

        return $next($request);
    }
}
