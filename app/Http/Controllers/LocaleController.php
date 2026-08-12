<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Language switcher. The chosen locale is stored in the session and applied by
 * the SetLocale middleware on the next request.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('portfolio.locales', [])), 404);

        $request->session()->put('locale', $locale);

        return back();
    }
}
