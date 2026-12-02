<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops tokens of accounts that were deactivated after the token was issued.
 */
class EnsureActiveUser
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_active !== 'active') {
            return response()->json([
                'status' => 403,
                'message' => __('messages.account_inactive'),
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
