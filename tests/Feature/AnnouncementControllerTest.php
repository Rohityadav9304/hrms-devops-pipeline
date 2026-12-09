<?php

namespace Tests\Feature;

use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\InteractsWithRoles;
use Tests\TestCase;

class AnnouncementControllerTest extends TestCase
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

    protected function makeAnnouncement(array $overrides = []): Announcement
    {
        return Announcement::create(array_merge([
            'title'      => 'Test Announcement',
            'content'    => 'Test content body.',
            'type'       => 'Announcement',
            'visibility' => 'All',
            'created_by' => null,
            'is_active'  => true,
            'is_pinned'  => false,
        ], $overrides));
    }

    // ── Tests ─────────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 2.1
     */
    public function test_admin_can_create_announcement(): void
    {
        $response = $this->actingAsAdmin(1)->post('/announcements', [
            'title'      => 'New Announcement',
            'content'    => 'Some content here.',
            'type'       => 'Announcement',
            'visibility' => 'All',
        ]);

        $response->assertRedirect(route('announcements.index'));

        $this->assertDatabaseHas('announcements', [
            'title'      => 'New Announcement',
            'created_by' => 1,
        ]);
    }

    /**
     * Validates: Requirements 2.1
     */
    public function test_store_sets_created_by_from_session(): void
    {
        $this->actingAsAdmin(5)->post('/announcements', [
            'title'      => 'Session Test',
            'content'    => 'Content.',
            'type'       => 'Notice',
            'visibility' => 'All',
        ]);

        $this->assertDatabaseHas('announcements', [
            'title'      => 'Session Test',
            'created_by' => 5,
        ]);
    }

    /**
     * Validates: Requirements 2.2
     */
    public function test_admin_can_update_announcement(): void
    {
        $announcement = $this->makeAnnouncement();

        $response = $this->actingAsAdmin()->put("/announcements/{$announcement->id}", [
            'title'      => 'Updated Title',
            'content'    => 'Updated content.',
            'type'       => 'Event',
            'visibility' => 'All',
        ]);

        $response->assertRedirect(route('announcements.index'));

        $this->assertDatabaseHas('announcements', [
            'id'    => $announcement->id,
            'title' => 'Updated Title',
            'type'  => 'Event',
        ]);
    }

    /**
     * Validates: Requirements 2.3
     */
    public function test_admin_can_delete_announcement(): void
    {
        $announcement = $this->makeAnnouncement();

        $response = $this->actingAsAdmin()->delete("/announcements/{$announcement->id}");

        $response->assertRedirect(route('announcements.index'));

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    /**
     * Validates: Requirements 3.1, 3.5
     */
    public function test_validation_fails_without_title(): void
    {
        $response = $this->actingAsAdmin()->post('/announcements', [
            'content'    => 'Some content.',
            'type'       => 'Announcement',
            'visibility' => 'All',
        ]);

        $response->assertSessionHasErrors('title');
    }

    /**
     * Validates: Requirements 3.1, 3.5
     */
    public function test_validation_fails_with_title_too_long(): void
    {
        $response = $this->actingAsAdmin()->post('/announcements', [
            'title'      => str_repeat('a', 256),
            'content'    => 'Some content.',
            'type'       => 'Announcement',
            'visibility' => 'All',
        ]);

        $response->assertSessionHasErrors('title');
    }

    /**
     * Validates: Requirements 4.3
     */
    public function test_employee_cannot_access_create_page(): void
    {
        $response = $this->actingAsEmployee()->get('/announcements/create');

        $response->assertStatus(403);
    }

    /**
     * Validates: Requirements 4.4
     */
    public function test_employee_cannot_post_store(): void
    {
        $response = $this->actingAsEmployee()->post('/announcements', [
            'title'      => 'Sneaky Post',
            'content'    => 'Content.',
            'type'       => 'Announcement',
            'visibility' => 'All',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Validates: Requirements 6.3
     */
    public function test_admin_and_employee_can_view_all_announcement(): void
    {
        $announcement = $this->makeAnnouncement(['visibility' => 'All']);

        $this->actingAsAdmin()->get("/announcements/{$announcement->id}")
            ->assertStatus(200);

        $this->actingAsEmployee()->get("/announcements/{$announcement->id}")
            ->assertStatus(200);
    }

    /**
     * Validates: Requirements 6.4
     */
    public function test_employee_cannot_view_admin_only_announcement(): void
    {
        $announcement = $this->makeAnnouncement(['visibility' => 'Admin Only']);

        $this->actingAsEmployee()->get("/announcements/{$announcement->id}")
            ->assertStatus(403);
    }

    /**
     * Validates: Requirements 6.3
     */
    public function test_nonexistent_announcement_returns_404(): void
    {
        $this->actingAsAdmin()->get('/announcements/99999')
            ->assertStatus(404);
    }
}
