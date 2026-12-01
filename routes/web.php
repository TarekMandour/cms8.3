<?php

use Illuminate\Support\Facades\Route;

Route::prefix('{locale?}')->middleware('setLocale')->group(function () {

    Route::get('/', function () {
        return view('welcome');
    })->name('welcome');

});

// /admin/... without a language prefix: SetLocale redirects to /{locale}/admin/...
Route::middleware(['web', 'setLocale'])
    ->any('admin/{path?}', fn () => abort(404))
    ->where('path', '.*');
