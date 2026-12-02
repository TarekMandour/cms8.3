<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('apiLocale')->name('api.v1.')->group(base_path('routes/api/v1.php'));
