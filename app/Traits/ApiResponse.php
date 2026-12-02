<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * One response shape for the whole API: {status, message, data[, meta|errors]}.
 */
trait ApiResponse
{
    protected function success(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'message' => $message ?? __('messages.successful'),
            'data' => $data,
        ], $status);
    }

    /**
     * @param  array<string, array<int, string>>|null  $errors
     */
    protected function error(string $message, int $status = 400, ?array $errors = null): JsonResponse
    {
        return response()->json(array_filter([
            'status' => $status,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], fn ($value, $key) => $key !== 'errors' || $value !== null, ARRAY_FILTER_USE_BOTH), $status);
    }

    protected function paginated(AnonymousResourceCollection $collection, ?string $message = null): JsonResponse
    {
        $paginator = $collection->resource;

        return response()->json([
            'status' => 200,
            'message' => $message ?? __('messages.successful'),
            'data' => $collection->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
