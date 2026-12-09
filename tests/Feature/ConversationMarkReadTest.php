<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\InteractsWithRoles;
use Tests\TestCase;

/**
 * Validates: Requirements 1.1, 1.2, 1.4, 2.2
 */
class ConversationMarkReadTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithRoles;

    // ── Helpers ──────────────────────────────────────────────────────────

    protected function actingAsAdmin(int $userId = 1): static
    {
        $sessionData = $this->createAdminUser($userId);
        return $this->withSession(['auth_user' => $sessionData]);
    }

    protected function actingAsEmployee(int $userId = 2): static
    {
        $sessionData = $this->createEmployeeUser($userId);
        return $this->withSession(['auth_user' => $sessionData]);
    }

    /**
     * Create a conversation and add a user as a participant with an optional initial last_read_message_id.
     */
    protected function createConversationWithParticipant(int $userId, ?int $lastReadMessageId = null): Conversation
    {
        $conversation = Conversation::create([
            'type'       => 'private',
            'name'       => null,
            'created_by' => $userId,
        ]);

        ConversationParticipant::create([
            'conversation_id'     => $conversation->id,
            'user_id'             => $userId,
            'last_read_message_id' => $lastReadMessageId,
        ]);

        return $conversation;
    }

    // ── Tests ─────────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 1.1, 2.2
     *
     * Opening a conversation with messages should update last_read_message_id
     * to the latest message id for the authenticated user.
     */
    public function test_opening_conversation_marks_messages_as_read(): void
    {
        $userId = 1;
        // Ensure user exists before creating conversation (FK constraint)
        $sessionData = $this->createAdminUser($userId);
        $conversation = $this->createConversationWithParticipant($userId, 0);

        // Create 3 messages in the conversation
        $msg1 = Message::create(['conversation_id' => $conversation->id, 'sender_id' => $userId, 'message' => 'Hello']);
        $msg2 = Message::create(['conversation_id' => $conversation->id, 'sender_id' => $userId, 'message' => 'World']);
        $msg3 = Message::create(['conversation_id' => $conversation->id, 'sender_id' => $userId, 'message' => 'Bye']);

        $response = $this->withSession(['auth_user' => $sessionData])->get("/conversations/{$conversation->id}");

        $response->assertStatus(200);

        $this->assertDatabaseHas('conversation_participants', [
            'conversation_id'     => $conversation->id,
            'user_id'             => $userId,
            'last_read_message_id' => $msg3->id,
        ]);
    }

    /**
     * Validates: Requirements 1.2
     *
     * Opening a conversation with no messages should set last_read_message_id to null.
     */
    public function test_opening_conversation_with_no_messages_sets_unread_to_zero(): void
    {
        $userId = 1;
        $sessionData = $this->createAdminUser($userId);
        $conversation = $this->createConversationWithParticipant($userId, null);

        $response = $this->withSession(['auth_user' => $sessionData])->get("/conversations/{$conversation->id}");

        $response->assertStatus(200);

        $this->assertDatabaseHas('conversation_participants', [
            'conversation_id'     => $conversation->id,
            'user_id'             => $userId,
            'last_read_message_id' => null,
        ]);
    }

    /**
     * Validates: Requirements 1.4
     *
     * A user who is not a participant of the conversation should receive a 403.
     */
    public function test_non_participant_receives_403(): void
    {
        // Create user 1 (owner) and the conversation
        $ownerId = 1;
        $this->createAdminUser($ownerId);
        $conversation = $this->createConversationWithParticipant($ownerId, null);

        // User 2 is NOT a participant — use employee session
        $response = $this->actingAsEmployee(2)->get("/conversations/{$conversation->id}");

        $response->assertStatus(403);
    }
}
