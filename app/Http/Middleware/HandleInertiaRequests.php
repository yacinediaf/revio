<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'locale' => $locale = app()->getLocale(),
            'direction' => Locale::from($locale)->direction(),
            'locales' => array_map(
                fn (Locale $locale): array => ['value' => $locale->value, 'name' => $locale->nativeName()],
                Locale::cases(),
            ),
            'translations' => Inertia::once(fn (): array => $this->translations($locale))->as("translations.{$locale}"),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The JSON translation strings of the given locale, keyed by their English source text.
     *
     * @return array<string, string>
     */
    private function translations(string $locale): array
    {
        return app('translator')->getLoader()->load($locale, '*', '*');
    }
}
