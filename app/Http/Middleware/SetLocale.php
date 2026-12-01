<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;

/**
 * Resolves the locale from the first URL segment (/ar/admin/...).
 *
 * The enabled languages and the default one come from the dashboard settings.
 * The prefix is always present; with a single enabled language the language
 * switcher is simply hidden.
 */
class SetLocale
{
    public function handle($request, Closure $next)
    {
        $supported = supportedLocales();
        $default = defaultLocale();
        $available = array_keys(config('app.available_locales', []));

        $segments = $request->segments();
        $first = $segments[0] ?? null;
        $hasLocalePrefix = $first !== null && in_array($first, $available, true);

        if ($hasLocalePrefix && in_array($first, $supported, true)) {
            session(['locale' => $first]);
            App::setLocale($first);
            URL::defaults(['locale' => $first]);

            $request->route()?->forgetParameter('locale');

            array_shift($segments);
            $request->server->set('REQUEST_URI', '/'.implode('/', $segments));

            return $next($request);
        }

        // A known but disabled language: keep the path, switch to the default language.
        if ($hasLocalePrefix) {
            array_shift($segments);

            return redirect('/'.implode('/', array_merge([$default], $segments)));
        }

        $locale = session('locale');
        $locale = in_array($locale, $supported, true) ? $locale : $default;

        return redirect('/'.$locale.'/'.ltrim($request->path(), '/'));
    }
}
