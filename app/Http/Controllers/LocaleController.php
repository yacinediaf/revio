<?php

namespace App\Http\Controllers;

use App\Http\Middleware\HandleLocale;
use App\Http\Requests\LocaleUpdateRequest;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    /**
     * Switch the visitor's locale, remembering it on their account when they are logged in.
     */
    public function update(LocaleUpdateRequest $request): RedirectResponse
    {
        $locale = $request->locale();

        $request->session()->put(HandleLocale::SESSION_KEY, $locale->value);

        $request->user()?->update(['locale' => $locale]);

        return back();
    }
}
