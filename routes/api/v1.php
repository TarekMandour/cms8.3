<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DevicesController;
use App\Http\Controllers\Api\V1\NotificationsController;
use App\Http\Controllers\Api\V1\PagesController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('settings', [SettingsController::class, 'index'])->name('settings');
Route::get('pages', [PagesController::class, 'index'])->name('pages.index');
Route::get('pages/{slug}', [PagesController::class, 'show'])->name('pages.show');

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login');
    Route::post('otp/request', [AuthController::class, 'requestOtp'])->middleware('throttle:3,1')->name('otp.request');
    Route::post('otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('otp.verify');
    Route::post('password/forgot', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1')->name('password.forgot');
    Route::post('password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.reset');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('logout');
});

Route::middleware(['auth:sanctum', 'activeUser'])->group(function () {
    Route::get('me', [ProfileController::class, 'show'])->name('me.show');
    Route::put('me', [ProfileController::class, 'update'])->name('me.update');
    Route::put('me/password', [ProfileController::class, 'changePassword'])->name('me.password');
    Route::delete('me', [ProfileController::class, 'destroy'])->name('me.destroy');

    Route::get('notifications', [NotificationsController::class, 'index'])->name('notifications.index');
    Route::get('notifications/unread-count', [NotificationsController::class, 'unreadCount'])->name('notifications.unread');
    Route::post('notifications/read-all', [NotificationsController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{id}/read', [NotificationsController::class, 'read'])->name('notifications.read');

    Route::post('devices', [DevicesController::class, 'store'])->name('devices.store');
    Route::delete('devices', [DevicesController::class, 'destroy'])->name('devices.destroy');
});
