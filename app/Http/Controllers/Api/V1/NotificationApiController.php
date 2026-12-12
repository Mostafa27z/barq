<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = UserNotification::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        $unreadCount = $notifications->where('is_read', false)->count();

        return $this->successResponse([
            'unread_count' => $unreadCount,
            'notifications' => $notifications->map(fn (UserNotification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'date' => $n->created_at?->format('d/m/Y'),
                'is_read' => (bool) $n->is_read,
            ])->values(),
        ], __('api.notifications.fetched'));
    }

    public function markAsRead(Request $request, UserNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return $this->errorResponse(__('api.forbidden'), 403);
        }

        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        $unreadCount = UserNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return $this->successResponse([
            'id' => $notification->id,
            'is_read' => true,
            'unread_count' => $unreadCount,
        ], __('api.notifications.marked_read'));
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        UserNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return $this->successResponse([
            'unread_count' => 0,
        ], __('api.notifications.marked_all_read'));
    }
}
