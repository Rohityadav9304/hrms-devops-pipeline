<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Services\LeaveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\InteractsWithRoles;
use Tests\TestCase;

/**
 * Validates: Requirements 5.1, 5.3, 5.4
 */
class LeaveReasonTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithRoles;

    // ── Helpers ──────────────────────────────────────────────────────────

    protected function actingAsAdmin(int $userId = 1): static
    {
        $sessionData = $this->createAdminUser($userId);
        return $this->withSession(['auth_user' => $sessionData]);
    }

    protected function actingAsEmployee(int $userId = 2, int $employeeId = 1): static
    {
        $sessionData = $this->createEmployeeUser($userId, 'emp@test.com', $employeeId);
        return $this->withSession(['auth_user' => $sessionData]);
    }

    protected function createEmployee(int $id = 1): void
    {
        DB::table('employees')->insert([
            'id'           => $id,
            'display_id'   => $id,
            'name'         => 'Test Employee',
            'email'        => "emp{$id}@test.com",
            'department'   => 'Engineering',
            'designation'  => 'Developer',
            'salary'       => 50000.00,
            'joining_date' => '2024-01-01',
        ]);
    }

    // ── Tests ─────────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 5.1
     *
     * Reason is stored correctly when creating a leave via LeaveService.
     */
    public function test_reason_is_stored_correctly_via_leave_service(): void
    {
        $this->createEmployee(1);

        $service = app(LeaveService::class);

        $leave = $service->create([
            'employee_id' => 1,
            'date'        => '2099-06-15',
            'leave_type'  => 'full_day',
            'reason'      => 'Medical appointment',
        ]);

        $this->assertEquals('Medical appointment', $leave['reason']);
        $this->assertDatabaseHas('leaves', [
            'employee_id' => 1,
            'reason'      => 'Medical appointment',
        ]);
    }

    /**
     * Validates: Requirements 5.1
     *
     * Null is stored when reason is omitted.
     */
    public function test_null_is_stored_when_reason_is_omitted(): void
    {
        $this->createEmployee(1);

        $service = app(LeaveService::class);

        $leave = $service->create([
            'employee_id' => 1,
            'date'        => '2099-06-16',
            'leave_type'  => 'full_day',
        ]);

        $this->assertNull($leave['reason']);
        $this->assertDatabaseHas('leaves', [
            'employee_id' => 1,
            'reason'      => null,
        ]);
    }

    /**
     * Validates: Requirements 5.3
     *
     * Reason max:500 validation fails in LeaveController (POST /leaves with reason > 500 chars).
     */
    public function test_reason_max_500_validation_fails(): void
    {
        $this->createEmployee(1);

        $response = $this->actingAsAdmin()->post('/leaves', [
            'employee_id' => 1,
            'date'        => '2099-06-17',
            'leave_type'  => 'full_day',
            'reason'      => str_repeat('a', 501),
        ]);

        $response->assertSessionHasErrors('reason');
    }

    /**
     * Validates: Requirements 5.4
     *
     * Reason is returned when fetching a leave record.
     */
    public function test_reason_is_returned_when_fetching_leave_record(): void
    {
        $this->createEmployee(1);

        $service = app(LeaveService::class);

        $created = $service->create([
            'employee_id' => 1,
            'date'        => '2099-06-18',
            'leave_type'  => 'full_day',
            'reason'      => 'Family emergency',
        ]);

        $fetched = $service->find($created['id']);

        $this->assertNotNull($fetched);
        $this->assertEquals('Family emergency', $fetched['reason']);
    }
}
