<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * API language from the Accept-Language header, falling back to the
 * signed-in user's saved preference.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales', ['en', 'ar']);
        $header = strtolower(substr((string) $request->header('Accept-Language', ''), 0, 2));

        $locale = in_array($header, $supported, true)
            ? $header
            : ($request->user() !== null ? $request->user()->locale : config('app.locale', 'en'));

        App::setLocale(in_array($locale, $supported, true) ? $locale : 'en');

        return $next($request);
    }
}
