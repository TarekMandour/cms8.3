<?php

use App\Http\Controllers\Auth\AdminAuthController;
use Illuminate\Support\Facades\Route;


Route::prefix('{locale?}')->middleware('setLocale')->group(function () {

    Route::get('/', function () {
    return view('welcome');
})->name('welcome');

});
