<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConversationService
{
    /**
     * Find or create a private conversation between two users.
     *
     * @throws ValidationException if $authId === $otherId
     */
    public function findOrCreatePrivate(int $authId, int $otherId): Conversation
    {
        if ($authId <= 0 || $otherId <= 0) {
            throw ValidationException::withMessages([
                'other_id' => 'Invalid user ID.',
            ]);
        }

        if ($authId === $otherId) {
            throw ValidationException::withMessages([
                'other_id' => 'Cannot start a chat with yourself',
            ]);
        }

        $existing = Conversation::where('type', 'private')
            ->whereHas('participants', fn($q) => $q->where('user_id', $authId))
            ->whereHas('participants', fn($q) => $q->where('user_id', $otherId))
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($authId, $otherId) {
            $conversation = Conversation::create([
                'type'       => 'private',
                'created_by' => $authId,
            ]);

            ConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id'         => $authId,
            ]);

            ConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id'         => $otherId,
            ]);

            return $conversation;
        });
    }

    /**
     * Create a group conversation.
     *
     * @throws ValidationException if name or participant_ids are invalid
     */
    public function createGroup(array $data, int $authId): Conversation
    {
        $name = $data['name'] ?? '';
        if (!is_string($name) || trim($name) === '' || strlen($name) > 100) {
            throw ValidationException::withMessages([
                'name' => 'Group name is required and must not exceed 100 characters.',
            ]);
        }

        $participantIds = $data['participant_ids'] ?? [];
        if (!is_array($participantIds) || count($participantIds) < 1) {
            throw ValidationException::withMessages([
                'participant_ids' => 'At least one participant is required.',
            ]);
        }

        return DB::transaction(function () use ($data, $authId, $participantIds) {
            $conversation = Conversation::create([
                'type'       => 'group',
                'name'       => trim($data['name']),
                'created_by' => $authId,
            ]);

            // Deduplicate and include the creator
            $allIds = array_unique(array_merge($participantIds, [$authId]));

            foreach ($allIds as $userId) {
                ConversationParticipant::create([
                    'conversation_id' => $conversation->id,
                    'user_id'         => (int) $userId,
                ]);
            }

            return $conversation;
        });
    }

    /**
     * List all conversations for a user with last message and unread count.
     */
    public function listForUser(int $userId): Collection
    {
        $conversations = Conversation::whereHas('participants', fn($q) => $q->where('user_id', $userId))
            ->with([
                'messages'     => fn($q) => $q->latest()->limit(1),
                'participants' => fn($q) => $q->where('user_id', $userId),
            ])
            ->get();

        return $conversations->map(function (Conversation $conv) use ($userId) {
            $participant = $conv->participants->first();

            $unreadCount = Message::where('conversation_id', $conv->id)
                ->where('id', '>', $participant->last_read_message_id ?? 0)
                ->count();

            if ($conv->type === 'private') {
                // Get the other participant's name
                $other = ConversationParticipant::with('user')
                    ->where('conversation_id', $conv->id)
                    ->where('user_id', '!=', $userId)
                    ->first();
                $displayName = $other?->user?->name ?? 'Unknown';
            } else {
                $displayName = $conv->name;
            }

            $conv->unread_count = $unreadCount;
            $conv->display_name = $displayName;

            return $conv;
        });
    }
}
