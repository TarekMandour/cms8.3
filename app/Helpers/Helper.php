<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

if (! function_exists('setting')) {

    function setting($key, $default = null)
    {
        try {
            $settings = Cache::rememberForever(Setting::CACHE_KEY, function () {
                return Setting::pluck('value', 'key')->toArray();
            });
        } catch (Throwable) {
            return $default;
        }

        return $settings[$key] ?? $default;
    }

}

if (! function_exists('supportedLocales')) {

    /**
     * Locales enabled from the dashboard settings (falls back to config).
     *
     * @return array<int, string>
     */
    function supportedLocales(): array
    {
        $all = array_keys(config('app.available_locales', ['en' => 'English']));
        $enabled = array_values(array_intersect(explode(',', (string) setting('locales', '')), $all));

        return $enabled ?: array_values(array_intersect(config('app.supported_locales', ['en']), $all)) ?: ['en'];
    }

}

if (! function_exists('defaultLocale')) {

    function defaultLocale(): string
    {
        $supported = supportedLocales();
        $default = setting('default_locale', config('app.locale'));

        return in_array($default, $supported, true) ? $default : $supported[0];
    }

}

if (! function_exists('settingMedia')) {

    function settingMedia($key, $default = null)
    {
        $url = Setting::where('key', $key)->first()?->getFirstMediaUrl($key);

        return $url ?: $default;
    }

}

if (! function_exists('isArabic')) {

    function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

}

if (! function_exists('localeUrl')) {

    function localeUrl(string $locale): string
    {
        $supported = array_keys(config('app.available_locales', []));
        $segments = explode('/', trim(request()->path(), '/'));

        if (! empty($segments) && in_array($segments[0], $supported)) {
            array_shift($segments);
        }

        $newPath = $locale.(count($segments) && $segments[0] !== '' ? '/'.implode('/', $segments) : '');

        return url($newPath);
    }

}
