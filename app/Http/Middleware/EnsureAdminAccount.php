<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAdminAccount
{
    /**
     * Marketplace administration is restricted to accounts flagged as
     * administrators. Buyer and seller accounts never enter this area.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isAdmin(), 403, 'This area is for administrators.');

        return $next($request);
    }
}
