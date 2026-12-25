<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the interface language for the request: the one picked in this
 * session, else the signed-in user's saved language, else the default.
 * Only languages listed in config/rabt.php are accepted.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('rabt.locales'));

        $candidate = $request->session()->get('locale') ?? $request->user()?->locale;

        app()->setLocale(in_array($candidate, $supported, true) ? $candidate : config('app.locale'));

        return $next($request);
    }
}
