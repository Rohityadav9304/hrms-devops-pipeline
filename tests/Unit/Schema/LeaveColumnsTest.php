<?php

namespace Tests\Unit\Schema;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Validates: Requirements 4.3, 7.3
 */
class LeaveColumnsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Validates: Requirements 4.3
     *
     * leaves table has `reason` column.
     */
    public function test_leaves_table_has_reason_column(): void
    {
        $this->assertTrue(
            Schema::hasColumn('leaves', 'reason'),
            'leaves table is missing the reason column'
        );
    }

    /**
     * Validates: Requirements 7.3
     *
     * leaves table has `approval_reason` column.
     */
    public function test_leaves_table_has_approval_reason_column(): void
    {
        $this->assertTrue(
            Schema::hasColumn('leaves', 'approval_reason'),
            'leaves table is missing the approval_reason column'
        );
    }

    /**
     * Validates: Requirements 4.3, 7.3
     *
     * Both reason and approval_reason are nullable — inserting a leave without
     * them must not throw an error.
     */
    public function test_reason_and_approval_reason_are_nullable(): void
    {
        // Insert a minimal employee to satisfy the FK constraint
        DB::table('employees')->insert([
            'id'           => 1,
            'display_id'   => 1,
            'name'         => 'Test Employee',
            'email'        => 'emp@test.com',
            'department'   => 'Engineering',
            'designation'  => 'Developer',
            'salary'       => 50000.00,
            'joining_date' => '2024-01-01',
        ]);

        // Insert a leave without reason or approval_reason — should not throw
        DB::table('leaves')->insert([
            'employee_id' => 1,
            'date'        => '2099-07-01',
            'leave_type'  => 'full_day',
            'value'       => 1.0,
            'status'      => 'Pending',
        ]);

        $this->assertDatabaseHas('leaves', [
            'employee_id'     => 1,
            'date'            => '2099-07-01',
            'reason'          => null,
            'approval_reason' => null,
        ]);
    }
}
