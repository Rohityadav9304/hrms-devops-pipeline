<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Employee;
use App\Services\AssetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Validates: Requirements 3.4, 3.5, 4.1, 4.2, 5.1, 5.3, 11.1–11.3
 */
class AssetServiceTest extends TestCase
{
    use RefreshDatabase;

    private AssetService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AssetService();
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function createAsset(array $overrides = []): Asset
    {
        return Asset::create(array_merge([
            'name'          => 'Test Laptop',
            'category'      => 'Electronics',
            'brand'         => 'Dell',
            'model'         => 'XPS 15',
            'serial_number' => 'SN-' . uniqid(),
            'status'        => 'Available',
            'purchase_date' => now()->toDateString(),
        ], $overrides));
    }

    private function createEmployee(array $overrides = []): Employee
    {
        static $counter = 1;
        $n = $counter++;

        return Employee::create(array_merge([
            'display_id'   => 'EMP-' . str_pad($n, 4, '0', STR_PAD_LEFT),
            'name'         => 'Employee ' . $n,
            'email'        => 'employee' . $n . '@test.com',
            'department'   => 'Engineering',
            'designation'  => 'Developer',
            'salary'       => 50000,
            'joining_date' => now()->toDateString(),
        ], $overrides));
    }

    // ── create() ─────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 11.1
     */
    public function test_create_with_valid_data_persists_asset_record(): void
    {
        $data = [
            'name'          => 'Office Chair',
            'category'      => 'Furniture',
            'brand'         => 'Herman Miller',
            'model'         => 'Aeron',
            'serial_number' => 'HC-001',
            'status'        => 'Available',
            'purchase_date' => '2024-01-15',
        ];

        $asset = $this->service->create($data);

        $this->assertInstanceOf(Asset::class, $asset);
        $this->assertDatabaseHas('assets', [
            'name'          => 'Office Chair',
            'category'      => 'Furniture',
            'serial_number' => 'HC-001',
            'status'        => 'Available',
        ]);
    }

    // ── delete() ─────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 3.4, 11.1
     */
    public function test_delete_with_no_active_assignment_deletes_the_record(): void
    {
        $asset = $this->createAsset();

        $this->service->delete($asset->id);

        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
    }

    /**
     * Validates: Requirements 3.5, 11.1
     */
    public function test_delete_with_active_assignment_throws_runtime_exception(): void
    {
        $asset    = $this->createAsset(['status' => 'Assigned']);
        $employee = $this->createEmployee();

        AssetAssignment::create([
            'asset_id'      => $asset->id,
            'employee_id'   => $employee->id,
            'assigned_date' => now()->toDateString(),
            'status'        => 'Assigned',
        ]);

        $this->expectException(\RuntimeException::class);

        $this->service->delete($asset->id);

        // Asset must still exist
        $this->assertDatabaseHas('assets', ['id' => $asset->id]);
    }

    // ── assign() ─────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 4.1, 11.2
     */
    public function test_assign_on_available_asset_creates_assignment_and_sets_status_to_assigned(): void
    {
        $asset    = $this->createAsset(['status' => 'Available']);
        $employee = $this->createEmployee();

        $assignment = $this->service->assign(
            $asset->id,
            $employee->id,
            now()->toDateString(),
            'Test notes'
        );

        $this->assertInstanceOf(AssetAssignment::class, $assignment);
        $this->assertDatabaseHas('asset_assignments', [
            'asset_id'    => $asset->id,
            'employee_id' => $employee->id,
            'status'      => 'Assigned',
        ]);
        $this->assertDatabaseHas('assets', [
            'id'     => $asset->id,
            'status' => 'Assigned',
        ]);
    }

    /**
     * Validates: Requirements 4.2, 11.1
     */
    public function test_assign_on_non_available_asset_throws_runtime_exception(): void
    {
        $asset    = $this->createAsset(['status' => 'Assigned']);
        $employee = $this->createEmployee();

        $this->expectException(\RuntimeException::class);

        $this->service->assign($asset->id, $employee->id, now()->toDateString());
    }

    /**
     * Validates: Requirements 11.3
     *
     * When assign() is called on a non-Available asset, the DB state is unchanged
     * (no new assignment record is created, asset status remains the same).
     */
    public function test_assign_on_non_available_asset_leaves_db_state_unchanged(): void
    {
        $asset    = $this->createAsset(['status' => 'In Repair']);
        $employee = $this->createEmployee();

        $assignmentCountBefore = AssetAssignment::count();

        try {
            $this->service->assign($asset->id, $employee->id, now()->toDateString());
        } catch (\RuntimeException $e) {
            // expected
        }

        // No new assignment created
        $this->assertSame($assignmentCountBefore, AssetAssignment::count());

        // Asset status unchanged
        $this->assertDatabaseHas('assets', [
            'id'     => $asset->id,
            'status' => 'In Repair',
        ]);
    }

    // ── return() ─────────────────────────────────────────────────────────

    /**
     * Validates: Requirements 5.1, 11.2
     */
    public function test_return_on_active_assignment_sets_return_date_status_returned_and_asset_available(): void
    {
        $asset    = $this->createAsset(['status' => 'Assigned']);
        $employee = $this->createEmployee();

        $assignment = AssetAssignment::create([
            'asset_id'      => $asset->id,
            'employee_id'   => $employee->id,
            'assigned_date' => now()->subDays(5)->toDateString(),
            'status'        => 'Assigned',
        ]);

        $returned = $this->service->return($assignment->id);

        $this->assertSame('Returned', $returned->status);
        $this->assertNotNull($returned->return_date);
        $this->assertSame(now()->toDateString(), $returned->return_date->toDateString());

        $this->assertDatabaseHas('assets', [
            'id'     => $asset->id,
            'status' => 'Available',
        ]);
    }

    /**
     * Validates: Requirements 5.3, 11.1
     */
    public function test_return_on_already_returned_assignment_throws_runtime_exception(): void
    {
        $asset    = $this->createAsset(['status' => 'Available']);
        $employee = $this->createEmployee();

        $assignment = AssetAssignment::create([
            'asset_id'      => $asset->id,
            'employee_id'   => $employee->id,
            'assigned_date' => now()->subDays(10)->toDateString(),
            'return_date'   => now()->subDays(2)->toDateString(),
            'status'        => 'Returned',
        ]);

        $this->expectException(\RuntimeException::class);

        $this->service->return($assignment->id);
    }
}
