<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Create a chat notification for every non-sender participant in the conversation.
     */
    public function notifyChat(Message $message): void
    {
        try {
            $conversation = $message->conversation;
            $senderId     = $message->sender_id;
            $senderName   = $message->sender->name ?? 'Someone';
            $body         = mb_substr($message->message, 0, 100);
            $link         = '/chat?conversation_id=' . $conversation->id;

            $conversation->participants()
                ->where('user_id', '!=', $senderId)
                ->get()
                ->each(function ($participant) use ($senderName, $body, $link, $conversation) {
                    Notification::create([
                        'user_id' => $participant->user_id,
                        'type'    => 'chat',
                        'title'   => $senderName,
                        'message' => $body,
                        'link'    => $link,
                        'is_read' => false,
                    ]);
                });
        } catch (\Throwable $e) {
            Log::error('NotificationService::notifyChat failed: ' . $e->getMessage());
        }
    }

    /**
     * Create a comment notification for the post owner (skip if commenter == owner).
     * Also notify all other users who have commented on this post.
     */
    public function notifyComment(Comment $comment): void
    {
        try {
            $post = $comment->post;

            $commenterName = $comment->user->name ?? 'Someone';
            $body          = mb_substr($comment->content, 0, 100);
            $link          = '/forums/' . $post->forum_id . '/posts/' . $post->id;

            // Collect all unique user IDs who should be notified
            $notifyUserIds = collect();

            // 1. Notify post owner (skip if commenter == owner)
            if ($comment->user_id !== $post->user_id) {
                $notifyUserIds->push($post->user_id);
            }

            // 2. Notify all other users who commented on this post (excluding the current commenter)
            $previousCommenters = Comment::where('post_id', $post->id)
                ->where('user_id', '!=', $comment->user_id)
                ->where('id', '!=', $comment->id) // exclude the current comment
                ->pluck('user_id')
                ->unique();

            $notifyUserIds = $notifyUserIds->merge($previousCommenters)->unique();

            // Create notifications for all unique users
            foreach ($notifyUserIds as $userId) {
                Notification::create([
                    'user_id' => $userId,
                    'type'    => 'comment',
                    'title'   => $commenterName,
                    'message' => $body,
                    'link'    => $link,
                    'is_read' => false,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('NotificationService::notifyComment failed: ' . $e->getMessage());
        }
    }

    /**
     * Create a forum post notification for all users except the post author.
     * 
     * When a new post is created:
     * - If Admin creates post: Notify ALL employees
     * - If Employee creates post: Notify Admin + all other employees
     */
    public function notifyPost(Post $post): void
    {
        try {
            $authorName = $post->user->name ?? 'Someone';
            $forumName  = $post->forum->title ?? 'Forum';
            $body       = $post->title;
            $link       = '/forums/' . $post->forum_id . '/posts/' . $post->id;

            // Get all active users except the post author
            $users = User::where('is_active', true)
                ->where('id', '!=', $post->user_id)
                ->get();

            foreach ($users as $user) {
                Notification::create([
                    'user_id' => $user->id,
                    'type'    => 'post',
                    'title'   => $forumName,
                    'message' => $body,
                    'link'    => $link,
                    'is_read' => false,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('NotificationService::notifyPost failed: ' . $e->getMessage());
        }
    }

    /**
     * Create a task notification for the newly assigned employee's linked User.
     */
    public function notifyTask(Task $task, ?int $previousAssignedTo = null): void
    {
        try {
            // Skip if no assignee
            if ($task->assigned_to === null) {
                return;
            }

            // Skip if assignment is unchanged
            if ($task->assigned_to === $previousAssignedTo) {
                return;
            }

            $employee = $task->employee;

            // Find the linked User for this employee
            $user = User::where('employee_id', $employee->id)->first();

            if ($user === null) {
                Log::warning('NotificationService::notifyTask — employee has no linked user', [
                    'employee_id' => $employee->id,
                    'task_id'     => $task->id,
                ]);
                return;
            }

            $projectName = $task->project->name ?? 'Unknown Project';
            $link        = '/projects/' . $task->project_id;

            Notification::create([
                'user_id' => $user->id,
                'type'    => 'task',
                'title'   => $projectName,
                'message' => $task->title,
                'link'    => $link,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            Log::error('NotificationService::notifyTask failed: ' . $e->getMessage());
        }
    }

    /**
     * Count unread notifications for a user.
     */
    public function unreadCount(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Return the most recent $limit notifications for a user, newest first.
     */
    public function recent(int $userId, int $limit = 20): Collection
    {
        return Notification::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Mark a single notification as read.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function markRead(int $notificationId, int $userId): Notification
    {
        $notification = Notification::findOrFail($notificationId);

        if ($notification->user_id !== $userId) {
            throw new \Illuminate\Auth\Access\AuthorizationException(
                'You do not have permission to mark this notification as read.'
            );
        }

        $notification->is_read = true;
        $notification->save();

        return $notification;
    }

    /**
     * Mark all notifications for a user as read.
     */
    public function markAllRead(int $userId): void
    {
        Notification::where('user_id', $userId)
            ->update(['is_read' => true]);
    }
}
