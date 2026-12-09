<?php

namespace Tests\Feature;

use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\InteractsWithRoles;
use Tests\TestCase;

/**
 * Validates: Requirements 12.1, 12.2, 12.3, 12.4, 13.3, 15.1, 15.2
 */
class AnnouncementExpiryTest extends TestCase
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
            'title'       => 'Test Announcement',
            'content'     => 'Test content body.',
            'type'        => 'Announcement',
            'visibility'  => 'All',
            'created_by'  => null,
            'is_active'   => true,
            'is_pinned'   => false,
            'expiry_date' => null,
        ], $overrides));
    }

    // ── Tests ─────────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 12.1, 12.3
     *
     * Employee index must exclude announcements whose expiry_date is in the past.
     */
    public function test_employee_index_excludes_expired_announcements(): void
    {
        $this->makeAnnouncement(['title' => 'Expired One',   'expiry_date' => today()->subDay()->toDateString()]);
        $this->makeAnnouncement(['title' => 'Expired Two',   'expiry_date' => today()->subYear()->toDateString()]);
        $this->makeAnnouncement(['title' => 'Active No Exp', 'expiry_date' => null]);

        $response = $this->actingAsEmployee()->get('/announcements');

        $response->assertStatus(200);

        $announcements = $response->viewData('announcements');
        $titles = $announcements->pluck('title')->toArray();

        $this->assertNotContains('Expired One', $titles);
        $this->assertNotContains('Expired Two', $titles);
        $this->assertContains('Active No Exp', $titles);
    }

    /**
     * Validates: Requirements 12.1, 12.4
     *
     * Employee index must include announcements whose expiry_date is today or in the future.
     */
    public function test_employee_index_includes_non_expired_announcements(): void
    {
        $this->makeAnnouncement(['title' => 'Expires Today',   'expiry_date' => today()->toDateString()]);
        $this->makeAnnouncement(['title' => 'Expires Tomorrow', 'expiry_date' => today()->addDay()->toDateString()]);
        $this->makeAnnouncement(['title' => 'Expires Future',  'expiry_date' => today()->addYear()->toDateString()]);

        $response = $this->actingAsEmployee()->get('/announcements');

        $response->assertStatus(200);

        $announcements = $response->viewData('announcements');
        $titles = $announcements->pluck('title')->toArray();

        $this->assertContains('Expires Today', $titles);
        $this->assertContains('Expires Tomorrow', $titles);
        $this->assertContains('Expires Future', $titles);
    }

    /**
     * Validates: Requirements 12.3
     *
     * Employee index must include announcements with expiry_date = NULL (when is_active = true).
     */
    public function test_employee_index_includes_null_expiry_announcements(): void
    {
        $this->makeAnnouncement(['title' => 'No Expiry Active',   'expiry_date' => null, 'is_active' => true]);
        $this->makeAnnouncement(['title' => 'No Expiry Inactive', 'expiry_date' => null, 'is_active' => false]);

        $response = $this->actingAsEmployee()->get('/announcements');

        $response->assertStatus(200);

        $announcements = $response->viewData('announcements');
        $titles = $announcements->pluck('title')->toArray();

        $this->assertContains('No Expiry Active', $titles);
        $this->assertNotContains('No Expiry Inactive', $titles);
    }

    /**
     * Validates: Requirements 12.2, 15.1, 15.2
     *
     * Admin index must include expired announcements — expiry does not delete records.
     */
    public function test_admin_index_includes_expired_announcements(): void
    {
        $this->makeAnnouncement(['title' => 'Expired Past',   'expiry_date' => today()->subDay()->toDateString()]);
        $this->makeAnnouncement(['title' => 'Active Current', 'expiry_date' => null]);

        $response = $this->actingAsAdmin()->get('/announcements');

        $response->assertStatus(200);

        $announcements = $response->viewData('announcements');
        $titles = $announcements->pluck('title')->toArray();

        $this->assertContains('Expired Past', $titles);
        $this->assertContains('Active Current', $titles);
    }

    /**
     * Validates: Requirements 13.3, 15.1, 15.2
     *
     * expiry_date is stored and retrieved correctly via store() and update().
     */
    public function test_expiry_date_is_stored_and_retrieved_correctly(): void
    {
        $adminSession = $this->createAdminUser(1);

        // Store via POST
        $storeResponse = $this->withSession(['auth_user' => $adminSession])
            ->post('/announcements', [
                'title'       => 'Expiry Round-Trip',
                'content'     => 'Some content.',
                'type'        => 'Announcement',
                'visibility'  => 'All',
                'is_active'   => '1',
                'is_pinned'   => '0',
                'expiry_date' => '2099-06-15',
            ]);

        $storeResponse->assertRedirect('/announcements');

        $announcement = Announcement::where('title', 'Expiry Round-Trip')->firstOrFail();
        $this->assertNotNull($announcement->expiry_date);
        $this->assertEquals('2099-06-15', $announcement->expiry_date->format('Y-m-d'));

        // Update via PUT — change the expiry date
        $updateResponse = $this->withSession(['auth_user' => $adminSession])
            ->put("/announcements/{$announcement->id}", [
                'title'       => 'Expiry Round-Trip',
                'content'     => 'Some content.',
                'type'        => 'Announcement',
                'visibility'  => 'All',
                'is_active'   => '1',
                'is_pinned'   => '0',
                'expiry_date' => '2099-12-31',
            ]);

        $updateResponse->assertRedirect('/announcements');

        $announcement->refresh();
        $this->assertEquals('2099-12-31', $announcement->expiry_date->format('Y-m-d'));

        // Update — clear the expiry date
        $this->withSession(['auth_user' => $adminSession])
            ->put("/announcements/{$announcement->id}", [
                'title'       => 'Expiry Round-Trip',
                'content'     => 'Some content.',
                'type'        => 'Announcement',
                'visibility'  => 'All',
                'is_active'   => '1',
                'is_pinned'   => '0',
                'expiry_date' => '',
            ]);

        $announcement->refresh();
        $this->assertNull($announcement->expiry_date);
    }

    /**
     * Validates: Requirements 12.2
     *
     * Admin dashboard query (Announcement::query() with no expiry filter) includes expired announcements.
     */
    public function test_admin_dashboard_query_includes_expired_announcements(): void
    {
        $this->makeAnnouncement(['title' => 'Expired Dashboard', 'expiry_date' => today()->subDay()->toDateString()]);
        $this->makeAnnouncement(['title' => 'Active Dashboard',  'expiry_date' => null]);

        // Simulate the admin dashboard query — no expiry filter applied
        $results = Announcement::query()
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        $titles = $results->pluck('title')->toArray();

        $this->assertContains('Expired Dashboard', $titles);
        $this->assertContains('Active Dashboard', $titles);
    }

    /**
     * Validates: Requirements 12.2, 12.3
     *
     * Employee dashboard query excludes expired announcements and includes null-expiry ones.
     */
    public function test_employee_dashboard_query_excludes_expired_and_includes_null_expiry(): void
    {
        $this->makeAnnouncement(['title' => 'Expired Dash',    'expiry_date' => today()->subDay()->toDateString()]);
        $this->makeAnnouncement(['title' => 'Future Dash',     'expiry_date' => today()->addDay()->toDateString()]);
        $this->makeAnnouncement(['title' => 'Null Expiry Dash', 'expiry_date' => null]);

        // Simulate the employee dashboard query (same logic as DashboardController::employeeDashboard)
        $results = Announcement::where('is_active', true)
            ->whereIn('visibility', ['All', 'Employee Only'])
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                  ->orWhereDate('expiry_date', '>=', today());
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        $titles = $results->pluck('title')->toArray();

        $this->assertNotContains('Expired Dash', $titles);
        $this->assertContains('Future Dash', $titles);
        $this->assertContains('Null Expiry Dash', $titles);
    }
}
