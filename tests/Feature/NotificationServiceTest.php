<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Employee;
use App\Models\Forum;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Validates: Requirements 4.1–4.4, 5.1–5.3, 6.1–6.5, 9.1, 9.4, 10.1
 */
class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private NotificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NotificationService();
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function createUser(string $name, string $email): User
    {
        return User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => bcrypt('password'),
            'role'     => 'employee',
        ]);
    }

    private function createEmployee(string $name, string $email): Employee
    {
        return Employee::create([
            'display_id'   => rand(1000, 9999),
            'name'         => $name,
            'email'        => $email,
            'department'   => 'Engineering',
            'designation'  => 'Developer',
            'salary'       => 50000,
            'joining_date' => now()->toDateString(),
        ]);
    }

    private function createProject(string $name = 'Test Project'): Project
    {
        return Project::create([
            'name'        => $name,
            'description' => 'A test project',
            'start_date'  => now()->toDateString(),
            'end_date'    => now()->addMonth()->toDateString(),
            'status'      => 'Active',
        ]);
    }

    private function createForum(string $title = 'Test Forum'): Forum
    {
        return Forum::create([
            'title'       => $title,
            'description' => 'A test forum',
        ]);
    }

    // ── notifyChat ────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 4.1, 4.2
     */
    public function test_notify_chat_creates_notifications_for_non_sender_participants(): void
    {
        $sender = $this->createUser('Alice', 'alice@test.com');
        $user2  = $this->createUser('Bob', 'bob@test.com');
        $user3  = $this->createUser('Carol', 'carol@test.com');

        $conversation = Conversation::create([
            'type'       => 'group',
            'name'       => 'Test Group',
            'created_by' => $sender->id,
        ]);

        ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $sender->id]);
        ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $user2->id]);
        ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $user3->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $sender->id,
            'message'         => 'Hello everyone!',
        ]);

        $this->service->notifyChat($message);

        $this->assertSame(2, Notification::count());
        $this->assertSame(0, Notification::where('user_id', $sender->id)->count());
        $this->assertSame(1, Notification::where('user_id', $user2->id)->count());
        $this->assertSame(1, Notification::where('user_id', $user3->id)->count());
    }

    /**
     * Validates: Requirements 4.1, 4.2
     */
    public function test_notify_chat_skips_sender(): void
    {
        $sender = $this->createUser('Alice', 'alice@test.com');
        $user2  = $this->createUser('Bob', 'bob@test.com');

        $conversation = Conversation::create([
            'type'       => 'private',
            'created_by' => $sender->id,
        ]);

        ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $sender->id]);
        ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $user2->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $sender->id,
            'message'         => 'Hey!',
        ]);

        $this->service->notifyChat($message);

        $this->assertSame(0, Notification::where('user_id', $sender->id)->count());
    }

    // ── notifyComment ─────────────────────────────────────────────────────

    /**
     * Validates: Requirements 5.1, 5.3
     */
    public function test_notify_comment_creates_notification_for_post_owner(): void
    {
        $owner     = $this->createUser('Owner', 'owner@test.com');
        $commenter = $this->createUser('Commenter', 'commenter@test.com');
        $forum     = $this->createForum();

        $post = Post::create([
            'forum_id' => $forum->id,
            'user_id'  => $owner->id,
            'title'    => 'My Post',
            'content'  => 'Post content here.',
        ]);

        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'content' => 'Great post!',
        ]);

        $this->service->notifyComment($comment);

        $this->assertSame(1, Notification::count());

        $notification = Notification::first();
        $this->assertSame($owner->id, $notification->user_id);
        $this->assertSame('comment', $notification->type);
        $this->assertSame($commenter->name, $notification->title);
        $this->assertSame('/forums/' . $forum->id . '/posts/' . $post->id, $notification->link);
        $this->assertFalse($notification->is_read);
    }

    /**
     * Validates: Requirements 5.2
     */
    public function test_notify_comment_skips_self_comment(): void
    {
        $owner = $this->createUser('Owner', 'owner@test.com');
        $forum = $this->createForum();

        $post = Post::create([
            'forum_id' => $forum->id,
            'user_id'  => $owner->id,
            'title'    => 'My Post',
            'content'  => 'Post content here.',
        ]);

        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => $owner->id, // same as post owner
            'content' => 'I am commenting on my own post.',
        ]);

        $this->service->notifyComment($comment);

        $this->assertSame(0, Notification::count());
    }

    // ── notifyTask ────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 6.1, 6.4
     */
    public function test_notify_task_creates_notification_on_assignment(): void
    {
        $employee = $this->createEmployee('Dev Employee', 'dev@test.com');
        $user     = $this->createUser('Dev User', 'devuser@test.com');

        // Link user to employee
        DB::table('users')->where('id', $user->id)->update(['employee_id' => $employee->id]);

        $project = $this->createProject('Alpha Project');

        $task = Task::create([
            'project_id'  => $project->id,
            'assigned_to' => $employee->id,
            'title'       => 'Build feature X',
            'description' => 'Details here',
            'status'      => 'Pending',
            'priority'    => 'High',
            'due_date'    => now()->addWeek()->toDateString(),
        ]);

        $this->service->notifyTask($task);

        $this->assertSame(1, Notification::count());

        $notification = Notification::first();
        $this->assertSame($user->id, $notification->user_id);
        $this->assertSame('task', $notification->type);
        $this->assertSame($project->name, $notification->title);
        $this->assertSame($task->title, $notification->message);
        $this->assertSame('/projects/' . $project->id, $notification->link);
        $this->assertFalse($notification->is_read);
    }

    /**
     * Validates: Requirements 6.3
     */
    public function test_notify_task_skips_unchanged_assignment(): void
    {
        $employee = $this->createEmployee('Dev Employee', 'dev2@test.com');
        $user     = $this->createUser('Dev User', 'devuser2@test.com');
        DB::table('users')->where('id', $user->id)->update(['employee_id' => $employee->id]);

        $project = $this->createProject('Beta Project');

        $task = Task::create([
            'project_id'  => $project->id,
            'assigned_to' => $employee->id,
            'title'       => 'Fix bug Y',
            'description' => null,
            'status'      => 'Pending',
            'priority'    => 'Medium',
            'due_date'    => now()->addWeek()->toDateString(),
        ]);

        // Pass same employee id as previousAssignedTo — should skip
        $this->service->notifyTask($task, $employee->id);

        $this->assertSame(0, Notification::count());
    }

    /**
     * Validates: Requirements 6.1 (null guard in service)
     */
    public function test_notify_task_skips_null_assigned_to(): void
    {
        // Build a Task instance without persisting (assigned_to is NOT NULL in DB)
        $task = new Task();
        $task->assigned_to = null;
        $task->title       = 'Unassigned task';

        $this->service->notifyTask($task);

        $this->assertSame(0, Notification::count());
    }

    // ── markRead ──────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 9.1
     */
    public function test_mark_read_marks_correct_notification(): void
    {
        $user = $this->createUser('User A', 'usera@test.com');

        $notification = Notification::create([
            'user_id' => $user->id,
            'type'    => 'chat',
            'title'   => 'Alice',
            'message' => 'Hello!',
            'link'    => '/chat?conversation_id=1',
            'is_read' => false,
        ]);

        $result = $this->service->markRead($notification->id, $user->id);

        $this->assertTrue($result->is_read);
        $this->assertTrue($notification->fresh()->is_read);
    }

    /**
     * Validates: Requirements 9.4
     */
    public function test_mark_read_throws_for_wrong_user(): void
    {
        $owner = $this->createUser('Owner', 'owner2@test.com');
        $other = $this->createUser('Other', 'other@test.com');

        $notification = Notification::create([
            'user_id' => $owner->id,
            'type'    => 'chat',
            'title'   => 'Someone',
            'message' => 'A message',
            'link'    => '/chat?conversation_id=1',
            'is_read' => false,
        ]);

        $this->expectException(AuthorizationException::class);

        $this->service->markRead($notification->id, $other->id);
    }

    // ── markAllRead ───────────────────────────────────────────────────────

    /**
     * Validates: Requirements 10.1
     */
    public function test_mark_all_read_sets_all_to_read(): void
    {
        $user  = $this->createUser('User B', 'userb@test.com');
        $other = $this->createUser('User C', 'userc@test.com');

        foreach (range(1, 3) as $i) {
            Notification::create([
                'user_id' => $user->id,
                'type'    => 'chat',
                'title'   => "Sender $i",
                'message' => "Message $i",
                'link'    => '/chat?conversation_id=' . $i,
                'is_read' => false,
            ]);
        }

        // Another user's notification — should remain unread
        Notification::create([
            'user_id' => $other->id,
            'type'    => 'chat',
            'title'   => 'Other',
            'message' => 'Other message',
            'link'    => '/chat?conversation_id=99',
            'is_read' => false,
        ]);

        $this->service->markAllRead($user->id);

        $this->assertSame(0, Notification::where('user_id', $user->id)->where('is_read', false)->count());
        $this->assertSame(3, Notification::where('user_id', $user->id)->where('is_read', true)->count());

        // Other user's notification untouched
        $this->assertSame(1, Notification::where('user_id', $other->id)->where('is_read', false)->count());
    }

    // ── unreadCount ───────────────────────────────────────────────────────

    /**
     * Validates: Requirements 7.2
     */
    public function test_unread_count_returns_accurate_count(): void
    {
        $user  = $this->createUser('User D', 'userd@test.com');
        $other = $this->createUser('User E', 'usere@test.com');

        // 3 unread for $user
        foreach (range(1, 3) as $i) {
            Notification::create([
                'user_id' => $user->id,
                'type'    => 'chat',
                'title'   => "Sender $i",
                'message' => "Msg $i",
                'link'    => null,
                'is_read' => false,
            ]);
        }

        // 2 read for $user
        foreach (range(1, 2) as $i) {
            Notification::create([
                'user_id' => $user->id,
                'type'    => 'comment',
                'title'   => "Commenter $i",
                'message' => "Comment $i",
                'link'    => null,
                'is_read' => true,
            ]);
        }

        // 5 unread for $other — should not affect $user count
        foreach (range(1, 5) as $i) {
            Notification::create([
                'user_id' => $other->id,
                'type'    => 'task',
                'title'   => "Project $i",
                'message' => "Task $i",
                'link'    => null,
                'is_read' => false,
            ]);
        }

        $this->assertSame(3, $this->service->unreadCount($user->id));
    }

    // ── recent ────────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 8.1
     */
    public function test_recent_returns_at_most_20_ordered_by_created_at_desc(): void
    {
        $user = $this->createUser('User F', 'userf@test.com');

        // Create 25 notifications with staggered timestamps
        foreach (range(1, 25) as $i) {
            Notification::create([
                'user_id' => $user->id,
                'type'    => 'chat',
                'title'   => "Sender $i",
                'message' => "Message $i",
                'link'    => null,
                'is_read' => false,
            ]);
        }

        $results = $this->service->recent($user->id);

        $this->assertCount(20, $results);

        // Verify descending order by created_at
        $timestamps = $results->pluck('created_at')->map(fn($ts) => $ts->timestamp)->values();
        for ($i = 0; $i < count($timestamps) - 1; $i++) {
            $this->assertGreaterThanOrEqual(
                $timestamps[$i + 1],
                $timestamps[$i],
                "Notifications are not ordered by created_at descending at index $i"
            );
        }
    }
}
