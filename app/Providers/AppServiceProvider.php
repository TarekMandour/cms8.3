<?php

namespace App\Providers;

use App\Contracts\OtpSender;
use App\Models\Admin;
use App\Support\LogOtpSender;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Replace with your SMS / WhatsApp provider when a project needs real OTP delivery.
        $this->app->bind(OtpSender::class, LogOtpSender::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The active locale and the URL locale default are set per request
        // by App\Http\Middleware\SetLocale (based on the dashboard settings).

        // The super admin always passes every permission check, including
        // permissions that are added to the project later.
        Gate::before(fn ($user) => $user instanceof Admin && $user->isSuperAdmin() ? true : null);
    }
}
