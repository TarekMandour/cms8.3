<?php

use App\Http\Middleware\ApiLocale;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Define your route redirects here
            Route::middleware(['web'])
                ->prefix('{locale?}/admin')
                ->name('admin.')
                ->namespace('App\Http\Controllers\Admin')
                ->group(base_path('routes/admin.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureAdminRole::class,
            'activeUser' => EnsureActiveUser::class,
            'apiLocale' => ApiLocale::class,
            'setLocale' => SetLocale::class,
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $apiError = fn (string $message, int $status, ?array $errors = null) => response()->json(array_filter([
            'status' => $status,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], fn ($value, $key) => $key !== 'errors' || $value !== null, ARRAY_FILTER_USE_BOTH), $status);

        $exceptions->render(fn (ValidationException $e, Request $request) => $request->is('api/*')
            ? $apiError($e->getMessage(), 422, $e->errors()) : null);
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? $apiError(__('messages.not_found'), 404) : null);
        $exceptions->render(fn (AuthorizationException|AccessDeniedHttpException $e, Request $request) => $request->is('api/*')
            ? $apiError(__('messages.forbidden'), 403) : null);
        $exceptions->render(fn (TooManyRequestsHttpException $e, Request $request) => $request->is('api/*')
            ? $apiError(__('messages.too_many_requests'), 429) : null);

        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 401,
                    'message' => __('messages.You must login first'),
                    'data' => null,
                ], 401);
            }

            return redirect()->guest(route('admin.login'));
        });
    })->create();
