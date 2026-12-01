<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Bulk delete used by every list screen (DataTable checkboxes + "delete" button).
 *
 * The using controller must define $objectModel (the model class or instance).
 */
trait BulkDestroy
{
    public function destroy(Request $request): JsonResponse
    {
        $ids = $request->validate([
            'id' => ['required', 'array'],
            'id.*' => ['integer'],
        ])['id'];

        try {
            $this->objectModel::whereIn('id', $this->deletableIds($ids))->delete();
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'error']);
        }

        return response()->json(['message' => 'success']);
    }

    /**
     * Override to protect records from being deleted (e.g. the current user).
     *
     * @param  array<int, int|string>  $ids
     * @return array<int, int|string>
     */
    protected function deletableIds(array $ids): array
    {
        return $ids;
    }
}
