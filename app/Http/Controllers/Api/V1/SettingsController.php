<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\ApiController;
use Illuminate\Http\JsonResponse;

class SettingsController extends ApiController
{
    /**
     * Public settings the apps need on start-up, in the request language.
     */
    public function index(): JsonResponse
    {
        $locale = app()->getLocale();

        return $this->success([
            'name' => setting('name_'.$locale),
            'description' => setting('description_'.$locale),
            'locales' => supportedLocales(),
            'default_locale' => defaultLocale(),
            'contact' => [
                'email' => setting('email'),
                'email2' => setting('email2'),
                'phone' => setting('phone'),
                'phone2' => setting('phone2'),
                'whatsapp' => setting('whatsapp'),
                'address' => setting('address'),
                'lat' => setting('lat'),
                'lng' => setting('lng'),
            ],
            'social' => collect(['facebook', 'twitter', 'instagram', 'linkedin', 'youtube', 'tiktok', 'snapchat'])
                ->mapWithKeys(fn ($key) => [$key => setting($key)])
                ->all(),
            'logo' => settingMedia('logo'),
            'logo_dark' => settingMedia('logoDark'),
        ]);
    }
}
