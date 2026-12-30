<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /**
     * Store the shopper's language choice in the session and, for
     * signed-in users, on their account so it follows them.
     */
    public function update(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, config('app.supported_locales', ['en', 'ar']), true), 404);

        $request->session()->put('locale', $locale);

        $request->user()?->forceFill(['locale' => $locale])->save();

        return back();
    }
}
