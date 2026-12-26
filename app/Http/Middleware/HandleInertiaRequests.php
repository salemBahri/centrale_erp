<?php

namespace App\Http\Middleware;

use App\Support\Access\EffectivePermissions;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $locales = config('rabt.locales');

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
            ],
            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'email', 'locale']),
                // Only for usability in the interface: the server checks every action itself.
                'permissions' => EffectivePermissions::for($request->user()),
            ],
            'locale' => $locale,
            'direction' => $locales[$locale]['dir'] ?? 'ltr',
            'locales' => collect($locales)
                ->map(fn (array $l, string $code): array => ['code' => $code, 'name' => $l['name'], 'dir' => $l['dir']])
                ->values()
                ->all(),
            'displayTimezone' => config('rabt.display_timezone'),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }
}
