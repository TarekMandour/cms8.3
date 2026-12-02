<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in user's own notifications; other users' ids simply return 404.
 */
class NotificationsController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->paginated(NotificationResource::collection(
            $request->user()->notifications()->latest()->paginate(15)
        ));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->success(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return $this->success(null, __('messages.marked_read'));
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return $this->success(null, __('messages.marked_read'));
    }
}
