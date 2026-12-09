<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\InteractsWithRoles;
use Tests\TestCase;

/**
 * Validates: Requirements 9.1–9.4, 10.1–10.2, 11.2
 */
class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithRoles;

    // ── Helpers ──────────────────────────────────────────────────────────

    private function createUser(string $name, string $email, string $role = 'employee'): User
    {
        return User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => bcrypt('password'),
            'role'     => $role,
        ]);
    }

    private function makeNotification(int $userId, array $overrides = []): Notification
    {
        return Notification::create(array_merge([
            'user_id' => $userId,
            'type'    => 'chat',
            'title'   => 'Test Sender',
            'message' => 'Test message body',
            'link'    => '/chat?conversation_id=1',
            'is_read' => false,
        ], $overrides));
    }

    private function sessionFor(User $user): array
    {
        return [
            'id'          => $user->id,
            'role'        => $user->role,
            'name'        => $user->name,
            'email'       => $user->email,
            'employee_id' => null,
        ];
    }

    // ── GET /notifications/unread-count ───────────────────────────────────

    /**
     * Validates: Requirements 11.2
     */
    public function test_unread_count_returns_correct_json_shape(): void
    {
        $user = $this->createUser('Alice', 'alice@test.com');

        $response = $this->withSession(['auth_user' => $this->sessionFor($user)])
            ->getJson('/notifications/unread-count');

        $response->assertStatus(200);
        $response->assertJsonStructure(['notification_count', 'chat_count']);
    }

    /**
     * Validates: Requirements 7.2, 11.2
     */
    public function test_unread_count_returns_correct_notification_count(): void
    {
        $user = $this->createUser('Bob', 'bob@test.com');

        foreach (range(1, 3) as $i) {
            $this->makeNotification($user->id, ['title' => "Sender $i"]);
        }

        $response = $this->withSession(['auth_user' => $this->sessionFor($user)])
            ->getJson('/notifications/unread-count');

        $response->assertStatus(200);
        $response->assertJson(['notification_count' => 3]);
    }

    // ── GET /notifications ────────────────────────────────────────────────

    /**
     * Validates: Requirements 8.1
     */
    public function test_index_returns_recent_notifications(): void
    {
        $user = $this->createUser('Carol', 'carol@test.com');

        $this->makeNotification($user->id, ['title' => 'First']);
        $this->makeNotification($user->id, ['title' => 'Second']);

        $response = $this->withSession(['auth_user' => $this->sessionFor($user)])
            ->getJson('/notifications');

        $response->assertStatus(200);
        $response->assertJsonIsArray();
        $this->assertCount(2, $response->json());
    }

    // ── POST /notifications/{id}/read ─────────────────────────────────────

    /**
     * Validates: Requirements 9.1, 9.2
     */
    public function test_mark_read_redirects_to_notification_link(): void
    {
        $user         = $this->createUser('Dave', 'dave@test.com');
        $notification = $this->makeNotification($user->id, ['link' => '/projects/5']);

        $response = $this->withSession(['auth_user' => $this->sessionFor($user)])
            ->postJson("/notifications/{$notification->id}/read");

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertStringContainsString('/projects/5', $response->json('link'));
    }

    /**
     * Validates: Requirements 9.4
     */
    public function test_mark_read_returns_403_for_wrong_user(): void
    {
        $owner        = $this->createUser('Eve', 'eve@test.com');
        $attacker     = $this->createUser('Mallory', 'mallory@test.com');
        $notification = $this->makeNotification($owner->id);

        $response = $this->withSession(['auth_user' => $this->sessionFor($attacker)])
            ->postJson("/notifications/{$notification->id}/read");

        $response->assertStatus(403);
    }

    /**
     * Validates: Requirements 9.3
     */
    public function test_mark_read_returns_dashboard_link_when_link_is_null(): void
    {
        $user         = $this->createUser('Frank', 'frank@test.com');
        $notification = $this->makeNotification($user->id, ['link' => null]);

        $response = $this->withSession(['auth_user' => $this->sessionFor($user)])
            ->postJson("/notifications/{$notification->id}/read");

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertStringContainsString(route('dashboard'), $response->json('link'));
    }

    // ── POST /notifications/read-all ──────────────────────────────────────

    /**
     * Validates: Requirements 10.1
     */
    public function test_mark_all_read_returns_success(): void
    {
        $user = $this->createUser('Grace', 'grace@test.com');

        $this->makeNotification($user->id);
        $this->makeNotification($user->id);

        $response = $this->withSession(['auth_user' => $this->sessionFor($user)])
            ->postJson('/notifications/read-all');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    /**
     * Validates: Requirements 10.1, 10.2
     */
    public function test_mark_all_read_zeroes_unread_count(): void
    {
        $user = $this->createUser('Heidi', 'heidi@test.com');

        foreach (range(1, 4) as $i) {
            $this->makeNotification($user->id, ['title' => "Sender $i"]);
        }

        $session = ['auth_user' => $this->sessionFor($user)];

        // Confirm there are unread notifications before
        $before = $this->withSession($session)->getJson('/notifications/unread-count');
        $this->assertSame(4, $before->json('notification_count'));

        // Mark all read
        $this->withSession($session)->postJson('/notifications/read-all');

        // Unread count should now be 0
        $after = $this->withSession($session)->getJson('/notifications/unread-count');
        $after->assertJson(['notification_count' => 0]);
    }
}
