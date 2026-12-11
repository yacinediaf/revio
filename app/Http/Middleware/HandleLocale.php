<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleLocale
{
    /**
     * The session key holding a visitor's chosen locale.
     */
    public const string SESSION_KEY = 'locale';

    /**
     * Apply the locale chosen by the user, the session or the browser, in that order.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale->value);
        View::share('direction', $locale->direction());

        return $next($request);
    }

    /**
     * Determine the locale for the current request.
     */
    private function resolveLocale(Request $request): Locale
    {
        return $request->user()->locale
            ?? Locale::tryFrom((string) $request->session()->get(self::SESSION_KEY))
            ?? Locale::from($request->getPreferredLanguage($this->supportedLocalesWithFallbackFirst()) ?? Locale::fallback()->value);
    }

    /**
     * The supported locale codes, led by the fallback, which the browser negotiation picks when nothing matches.
     *
     * @return list<string>
     */
    private function supportedLocalesWithFallbackFirst(): array
    {
        return array_values(array_unique([Locale::fallback()->value, ...Locale::values()]));
    }
}
