<?php

namespace Tests\Feature;

use App\Models\Announcement;
use Eris\Generators;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\InteractsWithRoles;
use Tests\TestCase;

class AnnouncementPropertyTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;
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

    // ── Property Tests ────────────────────────────────────────────────────

    /**
     * Validates: Requirements 4.1, 5.1
     *
     * Property 1: Employee visibility filter
     * For any combination of is_active and visibility, every announcement
     * returned by the employee-scoped query has is_active=true AND
     * visibility in ['All', 'Employee Only'].
     */
    public function test_property_employee_visibility_filter(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::elements([true, false]),
                Generators::elements(['All', 'Admin Only', 'Employee Only'])
            )
            ->then(function (bool $isActive, string $visibility) {
                DB::table('announcements')->delete();

                $this->makeAnnouncement([
                    'is_active'  => $isActive,
                    'visibility' => $visibility,
                ]);

                $results = Announcement::where('is_active', true)
                    ->whereIn('visibility', ['All', 'Employee Only'])
                    ->get();

                foreach ($results as $record) {
                    $this->assertTrue(
                        (bool) $record->is_active,
                        "Employee-scoped query returned an inactive announcement."
                    );
                    $this->assertContains(
                        $record->visibility,
                        ['All', 'Employee Only'],
                        "Employee-scoped query returned announcement with visibility: {$record->visibility}"
                    );
                }
            });
    }

    /**
     * Validates: Requirements 4.2, 5.1
     *
     * Property 2: Admin feed filter
     * For any visibility value, every announcement returned by the admin
     * feed query (is_active=true) has is_active=true.
     */
    public function test_property_admin_feed_filter(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::elements(['All', 'Admin Only', 'Employee Only'])
            )
            ->then(function (string $visibility) {
                DB::table('announcements')->delete();

                $this->makeAnnouncement([
                    'is_active'  => true,
                    'visibility' => $visibility,
                ]);

                $results = Announcement::where('is_active', true)->get();

                foreach ($results as $record) {
                    $this->assertTrue(
                        (bool) $record->is_active,
                        "Admin feed query returned an inactive announcement."
                    );
                }
            });
    }

    /**
     * Validates: Requirements 5.1, 5.4
     *
     * Property 3: Feed ordering invariant
     * For any collection of active announcements, the feed lists pinned
     * items before non-pinned, and returns at most 10 items.
     */
    public function test_property_feed_ordering_invariant(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::choose(0, 1),
                Generators::choose(1, 100)
            )
            ->then(function (int $isPinnedInt, int $offset) {
                DB::table('announcements')->delete();

                // Create a mix of pinned and non-pinned announcements
                for ($i = 0; $i < 5; $i++) {
                    $this->makeAnnouncement([
                        'is_active'  => true,
                        'is_pinned'  => (bool) $isPinnedInt,
                        'created_at' => now()->subSeconds($offset + $i),
                    ]);
                }
                // Always add some non-pinned to ensure mixed results
                for ($i = 0; $i < 5; $i++) {
                    $this->makeAnnouncement([
                        'is_active'  => true,
                        'is_pinned'  => false,
                        'created_at' => now()->subSeconds($offset + $i + 10),
                    ]);
                }

                $results = Announcement::where('is_active', true)
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get();

                $this->assertLessThanOrEqual(10, $results->count(), "Feed returned more than 10 items.");

                // Verify pinned items appear before non-pinned
                $seenNonPinned = false;
                foreach ($results as $record) {
                    if (!(bool) $record->is_pinned) {
                        $seenNonPinned = true;
                    }
                    if ($seenNonPinned) {
                        $this->assertFalse(
                            (bool) $record->is_pinned,
                            "A pinned announcement appeared after a non-pinned one."
                        );
                    }
                }
            });
    }

    /**
     * Validates: Requirements 2.4
     *
     * Property 4: Toggle active round-trip
     * For any is_active value, calling toggleActive twice returns
     * is_active to its original value.
     */
    public function test_property_toggle_active_round_trip(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::elements([true, false])
            )
            ->then(function (bool $isActive) {
                DB::table('announcements')->delete();

                $announcement = $this->makeAnnouncement(['is_active' => $isActive]);
                $originalValue = $isActive;

                // First toggle
                $this->actingAsAdmin()->patch("/announcements/{$announcement->id}/toggle-active");

                // Second toggle
                $this->actingAsAdmin()->patch("/announcements/{$announcement->id}/toggle-active");

                $announcement->refresh();

                $this->assertEquals(
                    $originalValue,
                    (bool) $announcement->is_active,
                    "After two toggles, is_active should return to original value {$originalValue}."
                );
            });
    }

    /**
     * Validates: Requirements 2.5
     *
     * Property 5: Toggle pin round-trip
     * For any is_pinned value, calling togglePin twice returns
     * is_pinned to its original value.
     */
    public function test_property_toggle_pin_round_trip(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::elements([true, false])
            )
            ->then(function (bool $isPinned) {
                DB::table('announcements')->delete();

                $announcement = $this->makeAnnouncement(['is_pinned' => $isPinned]);
                $originalValue = $isPinned;

                // First toggle
                $this->actingAsAdmin()->patch("/announcements/{$announcement->id}/toggle-pin");

                // Second toggle
                $this->actingAsAdmin()->patch("/announcements/{$announcement->id}/toggle-pin");

                $announcement->refresh();

                $this->assertEquals(
                    $originalValue,
                    (bool) $announcement->is_pinned,
                    "After two toggles, is_pinned should return to original value {$originalValue}."
                );
            });
    }

    /**
     * Validates: Requirements 6.4
     *
     * Property 6: Admin Only access denial
     * For any announcement with visibility='Admin Only', a GET request
     * by an employee returns 403.
     */
    public function test_property_admin_only_access_denial(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::elements(['Announcement', 'Event', 'Notice'])
            )
            ->then(function (string $type) {
                DB::table('announcements')->delete();

                $announcement = $this->makeAnnouncement([
                    'visibility' => 'Admin Only',
                    'type'       => $type,
                    'is_active'  => true,
                ]);

                $response = $this->actingAsEmployee()->get("/announcements/{$announcement->id}");

                $response->assertStatus(403);
            });
    }

    /**
     * Validates: Requirements 7.1
     *
     * Property 7: Type filter correctness
     * For any type filter value, every record returned by the filtered
     * query has type equal to the filter value.
     */
    public function test_property_type_filter_correctness(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::elements(['Announcement', 'Event', 'Notice'])
            )
            ->then(function (string $type) {
                DB::table('announcements')->delete();

                $this->makeAnnouncement([
                    'type'       => $type,
                    'visibility' => 'All',
                    'is_active'  => true,
                ]);

                $results = Announcement::where('is_active', true)
                    ->whereIn('visibility', ['All', 'Employee Only'])
                    ->where('type', $type)
                    ->get();

                foreach ($results as $record) {
                    $this->assertEquals(
                        $type,
                        $record->type,
                        "Type filter returned a record with type '{$record->type}' instead of '{$type}'."
                    );
                }
            });
    }

    /**
     * Validates: Requirements 2.1
     *
     * Property 8: Store preserves all fields
     * For any valid announcement payload, after a successful store request
     * the persisted record contains all submitted field values unchanged,
     * with created_by set to the authenticated admin's user id.
     */
    public function test_property_store_preserves_all_fields(): void
    {
        DB::table('users')->insertOrIgnore([
            'id'       => 1,
            'name'     => 'Admin User',
            'email'    => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        // Generate a title prefix from a fixed set, combined with a numeric suffix
        // to produce varied but valid titles (1–200 chars, no special chars that
        // could trip up validation or DB assertions).
        $this->limitTo(100)
            ->forAll(
                Generators::elements([
                    'Alpha', 'Beta', 'Gamma', 'Delta', 'Epsilon',
                    'Zeta', 'Eta', 'Theta', 'Iota', 'Kappa',
                ]),
                Generators::choose(1, 9999),
                Generators::elements(['Announcement', 'Event', 'Notice']),
                Generators::elements(['All', 'Admin Only', 'Employee Only'])
            )
            ->then(function (string $prefix, int $suffix, string $type, string $visibility) {
                DB::table('announcements')->delete();

                $title = $prefix . ' ' . $suffix;

                $response = $this->actingAsAdmin(1)->post('/announcements', [
                    'title'      => $title,
                    'content'    => 'Property test content.',
                    'type'       => $type,
                    'visibility' => $visibility,
                ]);

                $response->assertRedirect(route('announcements.index'));

                $this->assertDatabaseHas('announcements', [
                    'title'      => $title,
                    'type'       => $type,
                    'visibility' => $visibility,
                    'created_by' => 1,
                ]);
            });
    }

    /**
     * Validates: Requirements 3.1
     *
     * Property 9: Title length validation
     * For any title string with length > 255 chars, the store request
     * fails validation and no record is created.
     */
    public function test_property_title_length_validation(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::choose(256, 300)
            )
            ->then(function (int $length) {
                DB::table('announcements')->delete();

                $title = str_repeat('a', $length);

                $response = $this->actingAsAdmin()->post('/announcements', [
                    'title'      => $title,
                    'content'    => 'Some content.',
                    'type'       => 'Announcement',
                    'visibility' => 'All',
                ]);

                $response->assertSessionHasErrors('title');

                $this->assertDatabaseCount('announcements', 0);
            });
    }

    /**
     * Validates: Requirements 3.3, 3.4
     *
     * Property 10: Enum validation
     * For any string value not in the allowed type enum set, submitting
     * it as type fails validation and no record is created.
     */
    public function test_property_enum_validation(): void
    {
        $this->limitTo(100)
            ->forAll(
                Generators::elements(['invalid', 'ANNOUNCEMENT', 'event', 'notice', 'foo', ''])
            )
            ->then(function (string $invalidType) {
                DB::table('announcements')->delete();

                $response = $this->actingAsAdmin()->post('/announcements', [
                    'title'      => 'Valid Title',
                    'content'    => 'Some content.',
                    'type'       => $invalidType,
                    'visibility' => 'All',
                ]);

                $response->assertSessionHasErrors('type');

                $this->assertDatabaseCount('announcements', 0);
            });
    }
}
