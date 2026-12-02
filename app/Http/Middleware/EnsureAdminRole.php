<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('admin')->check()) {
            return redirect()->route('admin.login');
        }

        if (Auth::guard('admin')->user()->is_active !== 'active') {
            Auth::guard('admin')->logout();

            return redirect()->route('admin.login');
        }

        // Make the admin guard the default so Gate::check / @can / permission middleware
        // work correctly throughout admin routes without specifying the guard explicitly.
        Auth::shouldUse('admin');

        return $next($request);
    }
}
