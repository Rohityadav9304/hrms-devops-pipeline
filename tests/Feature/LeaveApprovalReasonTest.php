<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Services\LeaveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Validates: Requirements 8.3, 8.4, 8.5, 10.3
 */
class LeaveApprovalReasonTest extends TestCase
{
    use RefreshDatabase;

    // ── Helpers ──────────────────────────────────────────────────────────

    protected function actingAsAdmin(int $userId = 1): static
    {
        return $this->withSession([
            'auth_user' => [
                'id'          => $userId,
                'role'        => 'admin',
                'name'        => 'Admin',
                'email'       => 'admin@test.com',
                'employee_id' => null,
            ],
        ]);
    }

    protected function actingAsEmployee(int $userId = 2, int $employeeId = 1): static
    {
        return $this->withSession([
            'auth_user' => [
                'id'          => $userId,
                'role'        => 'employee',
                'name'        => 'Employee',
                'email'       => 'emp@test.com',
                'employee_id' => (string) $employeeId,
            ],
        ]);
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

    protected function createLeave(int $employeeId = 1, string $date = '2099-06-15'): Leave
    {
        return Leave::create([
            'employee_id' => $employeeId,
            'date'        => $date,
            'leave_type'  => 'full_day',
            'value'       => 1.0,
            'status'      => 'Pending',
        ]);
    }

    // ── Tests ─────────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 8.3
     *
     * approval_reason is required when approving — empty value returns 422.
     */
    public function test_approval_reason_is_required_when_approving(): void
    {
        $this->createEmployee(1);
        $leave = $this->createLeave(1, '2099-06-15');

        $response = $this->actingAsAdmin()
            ->withHeaders(['Accept' => 'application/json'])
            ->patch("/leaves/{$leave->id}/approve", [
                'status'          => 'Approved',
                'approval_reason' => '',
            ]);

        $response->assertStatus(422);
    }

    /**
     * Validates: Requirements 8.3
     *
     * approval_reason is required when rejecting — empty value returns 422.
     */
    public function test_approval_reason_is_required_when_rejecting(): void
    {
        $this->createEmployee(1);
        $leave = $this->createLeave(1, '2099-06-16');

        $response = $this->actingAsAdmin()
            ->withHeaders(['Accept' => 'application/json'])
            ->patch("/leaves/{$leave->id}/approve", [
                'status'          => 'Rejected',
                'approval_reason' => '',
            ]);

        $response->assertStatus(422);
    }

    /**
     * Validates: Requirements 8.4, 8.5
     *
     * Valid approval_reason is persisted along with the status change.
     */
    public function test_valid_approval_reason_is_persisted_with_status_change(): void
    {
        $this->createEmployee(1);
        $leave = $this->createLeave(1, '2099-06-17');

        $response = $this->actingAsAdmin()
            ->withHeaders(['Accept' => 'application/json'])
            ->patch("/leaves/{$leave->id}/approve", [
                'status'          => 'Approved',
                'approval_reason' => 'Approved for medical reasons.',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('leaves', [
            'id'              => $leave->id,
            'status'          => 'Approved',
            'approval_reason' => 'Approved for medical reasons.',
        ]);
    }

    /**
     * Validates: Requirements 8.3
     *
     * approval_reason max:500 validation fails.
     */
    public function test_approval_reason_max_500_validation_fails(): void
    {
        $this->createEmployee(1);
        $leave = $this->createLeave(1, '2099-06-18');

        $response = $this->actingAsAdmin()
            ->withHeaders(['Accept' => 'application/json'])
            ->patch("/leaves/{$leave->id}/approve", [
                'status'          => 'Approved',
                'approval_reason' => str_repeat('a', 501),
            ]);

        $response->assertStatus(422);
    }

    /**
     * Validates: Requirements 10.3
     *
     * Employee gets 403 when calling the approve endpoint.
     */
    public function test_employee_gets_403_when_calling_approve_endpoint(): void
    {
        $this->createEmployee(1);
        $leave = $this->createLeave(1, '2099-06-19');

        $response = $this->actingAsEmployee(2, 1)
            ->withHeaders(['Accept' => 'application/json'])
            ->patch("/leaves/{$leave->id}/approve", [
                'status'          => 'Approved',
                'approval_reason' => 'Should not work.',
            ]);

        $response->assertStatus(403);
    }
}
