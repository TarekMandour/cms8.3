<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Optional channels
    |--------------------------------------------------------------------------
    | The dashboard bell (database channel) is always on. Mail and FCM are
    | switched on per project from .env when the project needs them.
    */
    'mail_enabled' => (bool) env('NOTIFICATIONS_MAIL', false),

    'fcm_enabled' => (bool) env('NOTIFICATIONS_FCM', false),

    /*
    | Path of the Firebase service-account JSON (used by kreait/laravel-firebase).
    */
    'fcm_credentials' => env('FIREBASE_CREDENTIALS'),

];
