<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * The bell in the dashboard header: the signed-in admin's own notifications.
 */
class InboxController extends Controller
{
    public function index(): JsonResponse
    {
        $admin = Auth::guard('admin')->user();

        return response()->json([
            'unread' => $admin->unreadNotifications()->count(),
            'items' => $admin->notifications()->latest()->limit(10)->get()->map(fn ($notification) => [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? '',
                'body' => str($notification->data['body'] ?? '')->limit(90)->toString(),
                'url' => $notification->data['url'] ?? null,
                'read' => $notification->read_at !== null,
                'time' => $notification->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function read(string $id): JsonResponse
    {
        Auth::guard('admin')->user()->notifications()->whereKey($id)->first()?->markAsRead();

        return response()->json(['message' => 'success']);
    }

    public function readAll(): JsonResponse
    {
        Auth::guard('admin')->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'success']);
    }
}
