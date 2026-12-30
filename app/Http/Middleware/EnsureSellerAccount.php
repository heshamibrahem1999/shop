<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSellerAccount
{
    /**
     * The seller workspace is only for seller accounts. Buyer accounts shop
     * on the storefront and never enter vendor management screens.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isSeller(), 403, 'This area is for seller accounts.');

        return $next($request);
    }
}
