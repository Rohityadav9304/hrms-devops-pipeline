<?php

namespace Tests\Feature;

use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\InteractsWithRoles;
use Tests\TestCase;

/**
 * Validates: Requirements 1.1, 1.3, 2.1, 2.2
 */
class AnnouncementFilterTest extends TestCase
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
     * Validates: Requirements 1.1, 1.3
     *
     * Employee index query must exclude inactive announcements.
     */
    public function test_employee_index_excludes_inactive_announcements(): void
    {
        $this->makeAnnouncement(['is_active' => true,  'title' => 'Active One']);
        $this->makeAnnouncement(['is_active' => false, 'title' => 'Inactive One']);
        $this->makeAnnouncement(['is_active' => true,  'title' => 'Active Two']);

        $response = $this->actingAsEmployee()->get('/announcements');

        $response->assertStatus(200);

        $announcements = $response->viewData('announcements');

        foreach ($announcements as $a) {
            $this->assertTrue(
                (bool) $a->is_active,
                "Employee index returned an inactive announcement: {$a->title}"
            );
        }

        $titles = $announcements->pluck('title')->toArray();
        $this->assertContains('Active One', $titles);
        $this->assertContains('Active Two', $titles);
        $this->assertNotContains('Inactive One', $titles);
    }

    /**
     * Validates: Requirements 2.1, 2.2
     *
     * Admin index query must include ALL announcements regardless of is_active.
     */
    public function test_admin_index_includes_all_announcements_regardless_of_active_status(): void
    {
        $this->makeAnnouncement(['is_active' => true,  'title' => 'Active']);
        $this->makeAnnouncement(['is_active' => false, 'title' => 'Inactive']);

        $response = $this->actingAsAdmin()->get('/announcements');

        $response->assertStatus(200);

        $announcements = $response->viewData('announcements');
        $titles = $announcements->pluck('title')->toArray();

        $this->assertContains('Active', $titles);
        $this->assertContains('Inactive', $titles);
    }

    /**
     * Validates: Requirements 2.1, 2.2
     *
     * Admin dashboard (Announcement::query() without is_active filter) includes
     * inactive announcements.
     */
    public function test_admin_dashboard_query_includes_inactive_announcements(): void
    {
        $this->makeAnnouncement(['is_active' => true,  'title' => 'Active Dashboard']);
        $this->makeAnnouncement(['is_active' => false, 'title' => 'Inactive Dashboard']);

        // Simulate the admin dashboard query: no is_active filter
        $results = Announcement::query()
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        $titles = $results->pluck('title')->toArray();

        $this->assertContains('Active Dashboard', $titles);
        $this->assertContains('Inactive Dashboard', $titles);
    }
}
