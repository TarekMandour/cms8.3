<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Success response after create/update that works for both page forms
 * (redirect back to the list) and AJAX modal forms (JSON).
 *
 * The using controller must define $route (e.g. "admin.categories").
 */
trait CrudResponses
{
    protected function savedResponse(Request $request, string $messageKey): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => __($messageKey)]);
        }

        return redirect(route($this->route.'.index'))
            ->with('message', __($messageKey))
            ->with('status', 'success');
    }
}
