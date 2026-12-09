<?php

namespace App\Services;

use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessageService
{
    public function __construct(
        private NotificationService $notificationService
    ) {
    }

    /**
     * Send a message to a conversation.
     *
     * @throws AuthorizationException if $senderId is not a participant
     * @throws ValidationException if $text is empty or exceeds 2000 chars
     */
    public function send(int $convId, int $senderId, string $text): Message
    {
        $isParticipant = ConversationParticipant::where([
            'conversation_id' => $convId,
            'user_id'         => $senderId,
        ])->exists();

        if (!$isParticipant) {
            throw new AuthorizationException('You are not a participant of this conversation.');
        }

        $trimmed = trim($text);

        if ($trimmed === '' || strlen($trimmed) > 2000) {
            throw ValidationException::withMessages([
                'message' => 'Message must be between 1 and 2000 characters.',
            ]);
        }

        $message = DB::transaction(function () use ($convId, $senderId, $trimmed) {
            return Message::create([
                'conversation_id' => $convId,
                'sender_id'       => $senderId,
                'message'         => $trimmed,
            ]);
        });

        // Load relationships needed by NotificationService
        $message->load(['conversation.participants', 'sender']);

        // Notify participants about the new message
        $this->notificationService->notifyChat($message);

        return $message;
    }

    /**
     * Get new messages since $lastId and current typing users.
     *
     * @throws AuthorizationException if $userId is not a participant
     */
    public function getNewMessages(int $convId, int $lastId, int $userId): array
    {
        $isParticipant = ConversationParticipant::where([
            'conversation_id' => $convId,
            'user_id'         => $userId,
        ])->exists();

        if (!$isParticipant) {
            throw new AuthorizationException('You are not a participant of this conversation.');
        }

        $messages = Message::where('conversation_id', $convId)
            ->where('id', '>', $lastId)
            ->orderBy('created_at', 'asc')
            ->with('sender')
            ->get();

        $typingUsers = DB::table('typing_indicators')
            ->join('users', 'typing_indicators.user_id', '=', 'users.id')
            ->where('typing_indicators.conversation_id', $convId)
            ->where('typing_indicators.updated_at', '>=', now()->subSeconds(5))
            ->where('typing_indicators.user_id', '!=', $userId)
            ->pluck('users.name')
            ->toArray();

        return [
            'messages'     => $messages->map(fn($m) => [
                'id'          => $m->id,
                'sender_id'   => $m->sender_id,
                'sender_name' => $m->sender?->name,
                'message'     => $m->message,
                'created_at'  => $m->created_at?->format('H:i'),
            ]),
            'typing_users' => $typingUsers,
        ];
    }

    /**
     * Mark all messages in a conversation as read for a user.
     */
    public function markRead(int $convId, int $userId): void
    {
        $latestId = Message::where('conversation_id', $convId)->max('id');

        ConversationParticipant::where([
            'conversation_id' => $convId,
            'user_id'         => $userId,
        ])->update(['last_read_message_id' => $latestId]);
    }

    /**
     * Record that a user is currently typing in a conversation.
     */
    public function recordTyping(int $convId, int $userId): void
    {
        DB::table('typing_indicators')->updateOrInsert(
            ['conversation_id' => $convId, 'user_id' => $userId],
            ['updated_at' => now()]
        );
    }
}
