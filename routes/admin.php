<?php

use App\Http\Controllers\Admin\AdminsController;
use App\Http\Controllers\Admin\BroadcastsController;
use App\Http\Controllers\Admin\CategoriesController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Auth\AdminAuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('setLocale')->group(function () {

    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::group(['middleware' => ['admin']], function () {

        Route::get('/', [DashboardController::class, 'index']);
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // ── Admins ────────────────────────────────────────────────
        Route::name('admins.')->prefix('admins')->middleware('permission:admins view')->group(function () {
            Route::get('/', [AdminsController::class, 'index'])->name('index');
            Route::get('/export', [AdminsController::class, 'export'])->name('export');
            Route::get('/show/{id}', [AdminsController::class, 'show'])->name('show');
            Route::post('/delete', [AdminsController::class, 'destroy'])->name('delete')->middleware('permission:admins delete');
            Route::get('/create', [AdminsController::class, 'create'])->name('create')->middleware('permission:admins create');
            Route::post('/store', [AdminsController::class, 'store'])->name('store')->middleware('permission:admins create');
            Route::get('/edit/{id}', [AdminsController::class, 'edit'])->name('edit')->middleware('permission:admins edit');
            Route::post('/update', [AdminsController::class, 'update'])->name('update')->middleware('permission:admins edit');
        });

        Route::name('settings.')->prefix('settings')->group(function () {
            Route::get('/', fn () => redirect()->route('admin.settings.edit'))->name('index')->middleware('permission:settings edit');
            Route::get('/edit', 'SettingsController@edit')->name('edit')->middleware('permission:settings edit');
            Route::post('/update', 'SettingsController@update')->name('update')->middleware('permission:settings edit');
        });

        // ── Roles ─────────────────────────────────────────────────────────────
        Route::name('roles.')->prefix('roles')->middleware('permission:roles view')->group(function () {
            Route::get('/', 'RolesController@index')->name('index');
            Route::post('/delete', 'RolesController@destroy')->name('delete')->middleware('permission:roles delete');
            Route::get('/create', 'RolesController@create')->name('create')->middleware('permission:roles create');
            Route::post('/store', 'RolesController@store')->name('store')->middleware('permission:roles create');
            Route::get('/edit/{id}', 'RolesController@edit')->name('edit')->middleware('permission:roles edit');
            Route::post('/update', 'RolesController@update')->name('update')->middleware('permission:roles edit');
        });

        // ── Users ─────────────────────────────────────────────────────────────
        Route::name('users.')->prefix('users')->middleware('permission:users view')->group(function () {
            Route::get('/', [UsersController::class, 'index'])->name('index');
            Route::get('/export', [UsersController::class, 'export'])->name('export');
            Route::get('/show/{id}', [UsersController::class, 'show'])->name('show');
            Route::post('/delete', [UsersController::class, 'destroy'])->name('delete')->middleware('permission:users delete');
            Route::get('/create', [UsersController::class, 'create'])->name('create')->middleware('permission:users create');
            Route::post('/store', [UsersController::class, 'store'])->name('store')->middleware('permission:users create');
            Route::get('/edit/{id}', [UsersController::class, 'edit'])->name('edit')->middleware('permission:users edit');
            Route::post('/update', [UsersController::class, 'update'])->name('update')->middleware('permission:users edit');
        });

        // ── Bell (the signed-in admin's own notifications) ────────────────────
        Route::name('inbox.')->prefix('inbox')->group(function () {
            Route::get('/', [InboxController::class, 'index'])->name('index');
            Route::post('/read-all', [InboxController::class, 'readAll'])->name('read-all');
            Route::post('/read/{id}', [InboxController::class, 'read'])->name('read');
        });

        // ── Notifications (broadcasts to users / admins) ─────────────────────────────────────────────────────
        Route::name('notifications.')->prefix('notifications')->middleware('permission:notifications view')->group(function () {
            Route::get('/', [BroadcastsController::class, 'index'])->name('index');
            Route::get('/export', [BroadcastsController::class, 'export'])->name('export');
            Route::get('/show/{id}', [BroadcastsController::class, 'show'])->name('show');
            Route::post('/delete', [BroadcastsController::class, 'destroy'])->name('delete')->middleware('permission:notifications delete');
            Route::get('/create', [BroadcastsController::class, 'create'])->name('create')->middleware('permission:notifications create');
            Route::post('/store', [BroadcastsController::class, 'store'])->name('store')->middleware('permission:notifications create');
        });

        // ── Categories (sample "modal" module) ────────────────────────────────
        Route::name('categories.')->prefix('categories')->middleware('permission:categories view')->group(function () {
            Route::get('/', [CategoriesController::class, 'index'])->name('index');
            Route::get('/export', [CategoriesController::class, 'export'])->name('export');
            Route::post('/import', [CategoriesController::class, 'import'])->name('import')->middleware('permission:categories create');
            Route::post('/delete', [CategoriesController::class, 'destroy'])->name('delete')->middleware('permission:categories delete');
            Route::post('/store', [CategoriesController::class, 'store'])->name('store')->middleware('permission:categories create');
            Route::get('/edit/{id}', [CategoriesController::class, 'edit'])->name('edit')->middleware('permission:categories edit');
            Route::post('/update', [CategoriesController::class, 'update'])->name('update')->middleware('permission:categories edit');
        });

        // <modules:routes>

        // ── Pages ─────────────────────────────────────────────────────────────
        Route::name('pages.')->prefix('pages')->middleware('permission:pages view')->group(function () {
            Route::get('/', [PageController::class, 'index'])->name('index');
            Route::get('/show/{id}', [PageController::class, 'show'])->name('show');
            Route::post('/delete', [PageController::class, 'destroy'])->name('delete')->middleware('permission:pages delete');
            Route::get('/create', [PageController::class, 'create'])->name('create')->middleware('permission:pages create');
            Route::post('/store', [PageController::class, 'store'])->name('store')->middleware('permission:pages create');
            Route::get('/edit/{id}', [PageController::class, 'edit'])->name('edit')->middleware('permission:pages edit');
            Route::post('/update', [PageController::class, 'update'])->name('update')->middleware('permission:pages edit');
        });

    });

});
