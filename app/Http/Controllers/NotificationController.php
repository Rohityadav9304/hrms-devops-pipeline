<?php

namespace App\Http\Controllers;

use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Auth\Access\AuthorizationException;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    /**
     * GET /notifications/unread-count
     * Returns notification_count and chat_count for the authenticated user.
     */
    public function unreadCount(): JsonResponse
    {
        $userId = (int) session('auth_user.id');

        $notificationCount = $this->notificationService->unreadCount($userId);

        $chatCount = ConversationParticipant::where('user_id', $userId)
            ->get()
            ->sum(fn($cp) => Message::where('conversation_id', $cp->conversation_id)
                ->where('id', '>', $cp->last_read_message_id ?? 0)
                ->count());

        return response()->json([
            'notification_count' => $notificationCount,
            'chat_count'         => $chatCount,
        ]);
    }

    /**
     * GET /notifications
     * Returns the 20 most recent notifications for the authenticated user.
     */
    public function index(): JsonResponse
    {
        $userId = (int) session('auth_user.id');

        $notifications = $this->notificationService->recent($userId)->map(fn($n) => [
            'id'         => $n->id,
            'type'       => $n->type,
            'title'      => $n->title,
            'message'    => $n->message,
            'link'       => $n->link,
            'is_read'    => $n->is_read,
            'created_at' => Carbon::parse($n->created_at)->diffForHumans(),
        ]);

        return response()->json($notifications);
    }

    /**
     * POST /notifications/{id}/read
     * Marks a single notification as read and returns the redirect link.
     */
    public function markRead(int $id): JsonResponse
    {
        $userId = (int) session('auth_user.id');

        try {
            $notification = $this->notificationService->markRead($id, $userId);
        } catch (AuthorizationException) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json([
            'success' => true,
            'link'    => $notification->link ?: route('dashboard'),
        ]);
    }

    /**
     * POST /notifications/read-all
     * Marks all notifications as read for the authenticated user.
     */
    public function markAllRead(): JsonResponse
    {
        $userId = (int) session('auth_user.id');

        $this->notificationService->markAllRead($userId);

        return response()->json(['success' => true]);
    }
}
