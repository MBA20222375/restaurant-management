<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        if (in_array($locale, SetLocale::LOCALES, true)) {
            $request->session()->put('locale', $locale);
            app()->setLocale($locale);
        }

        return back()->with('status', __('app.common.language_switched'));
    }
}
