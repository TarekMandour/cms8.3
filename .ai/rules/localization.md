---
paths:
  - lang/**
  - app/Http/Middleware/SetLocale.php
  - app/Http/Middleware/ApiLocale.php
  - app/Helpers/**
  - app/Models/Setting.php
  - app/Http/Controllers/Admin/SettingsController.php
  - database/seeders/SettingSeeder.php
  - resources/views/admin/settings/**
  - config/app.php
---

# Languages (Arabic / English) and settings

## The enabled languages are data, not code
- Settings rows `locales` (e.g. `ar,en`, `ar` or `en`) and `default_locale` are edited from **Settings -> Languages** in the dashboard. The set of languages the code knows about is `config('app.available_locales')` (`ar` RTL, `en` LTR). To support another language, add it there and add `lang/<code>/`.
- Read them only through the helpers in `app/Helpers/Helper.php`: `supportedLocales()`, `defaultLocale()`, `isArabic()`, `localeUrl($locale)`, and `setting($key, $default)` / `settingMedia($key)`. Never query the `settings` table directly in views.
- Settings are cached forever under `Setting::CACHE_KEY` and flushed by the model's `saved`/`deleted` events. If you write settings with `DB::table()` or raw queries the cache goes stale; use the model.
- Validation (`SettingsRequest`) rejects a default language that is not enabled and an empty language list.

## Dashboard URLs
- Always `/{locale}/admin/...`. `SetLocale` takes the first segment: enabled -> sets app locale + `URL::defaults(['locale'])`; known but disabled -> redirects to the default language keeping the path; missing -> redirects to the session/default language.
- With a single enabled language the prefix stays, but the header's language menu is hidden.
- Generate URLs with `route(...)`; for the language switcher use `localeUrl()`.

## API languages
`ApiLocale` middleware reads `Accept-Language`; an unsupported or disabled language falls back to `defaultLocale()`. Content that has Arabic/English variants is stored as separate settings (`name_ar`, `name_en`, ...) and picked with `setting('name_'.app()->getLocale())`.

## Translation files
- `lang/{ar,en}/lang.php`: every dashboard string, flat snake_case keys, **both files must have identical keys** (a generated module appends its keys to both).
- `lang/{ar,en}/messages.php`: API messages and authentication errors (`messages.invalid_credentials`, `messages.not_found`...).
- Keep Laravel's own `validation.php`/`auth.php` for the framework messages.
- Never leave a hard-coded user-facing string in PHP or Blade.

## Settings groups (seeded by `SettingSeeder`)
`language` (locales, default_locale), `general` (names, descriptions, contact, address, map lat/lng), `social` (facebook ... snapchat), `seo` (meta keywords/description per language), `media` (logo, logoDark, fav, breadcrumb - stored with Medialibrary on the `Setting` row of the same key). A new setting = a new seeded row + a field in `settings/edit.blade.php` + validation in `SettingsRequest`.
