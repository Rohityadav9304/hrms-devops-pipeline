<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\InteractsWithRoles;
use Tests\TestCase;

/**
 * Validates: Requirements 3.2, 3.6, 6.1–6.4, 7.1–7.7, 8.2–8.5, 9.1–9.3, 10.1–10.3
 */
class AssetControllerTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithRoles;

    // ── Helpers ──────────────────────────────────────────────────────────

    protected function actingAsAdmin(int $userId = 1): static
    {
        $sessionData = $this->createAdminUser($userId);
        return $this->withSession(['auth_user' => $sessionData]);
    }

    protected function actingAsEmployee(int $userId = 2, ?int $employeeId = null): static
    {
        $sessionData = $this->createEmployeeUser($userId, 'emp@test.com', $employeeId);
        return $this->withSession(['auth_user' => $sessionData]);
    }

    private static int $empCounter = 0;

    private function createEmployee(array $overrides = []): Employee
    {
        self::$empCounter++;
        $n = self::$empCounter;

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

    // ── index — admin asset list ──────────────────────────────────────────

    /**
     * Validates: Requirements 3.6
     */
    public function test_index_renders_asset_list_with_correct_columns_for_admin(): void
    {
        $asset = $this->createAsset(['name' => 'Office Laptop', 'serial_number' => 'SN-TEST-001']);

        $response = $this->actingAsAdmin()->get(route('assets.index'));

        $response->assertStatus(200);
        $response->assertSee('Name');
        $response->assertSee('Category');
        $response->assertSee('Brand');
        $response->assertSee('Serial Number');
        $response->assertSee('Status');
        $response->assertSee('Assigned To');
        $response->assertSee('Actions');
        $response->assertSee('Office Laptop');
        $response->assertSee('SN-TEST-001');
    }

    // ── store — duplicate serial_number ───────────────────────────────────

    /**
     * Validates: Requirements 3.2
     */
    public function test_store_with_duplicate_serial_number_returns_field_level_validation_error(): void
    {
        $this->createAsset(['serial_number' => 'DUPLICATE-SN']);

        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'name'          => 'Another Laptop',
            'category'      => 'Electronics',
            'serial_number' => 'DUPLICATE-SN',
            'status'        => 'Available',
        ]);

        $response->assertSessionHasErrors('serial_number');
    }

    // ── myAssets — employee sees only their own active assignments ─────────

    /**
     * Validates: Requirements 6.1, 6.2
     */
    public function test_my_assets_shows_only_authenticated_employees_active_assignments(): void
    {
        $employee = $this->createEmployee();
        $otherEmployee = $this->createEmployee();

        $asset1 = $this->createAsset(['name' => 'My Laptop', 'status' => 'Assigned']);
        $asset2 = $this->createAsset(['name' => 'Other Laptop', 'status' => 'Assigned']);

        // Assign asset1 to our employee
        AssetAssignment::create([
            'asset_id'      => $asset1->id,
            'employee_id'   => $employee->id,
            'assigned_date' => now()->toDateString(),
            'status'        => 'Assigned',
        ]);

        // Assign asset2 to another employee
        AssetAssignment::create([
            'asset_id'      => $asset2->id,
            'employee_id'   => $otherEmployee->id,
            'assigned_date' => now()->toDateString(),
            'status'        => 'Assigned',
        ]);

        $response = $this->actingAsEmployee(2, $employee->id)->get(route('assets.my'));

        $response->assertStatus(200);
        $response->assertSee('My Laptop');
        $response->assertDontSee('Other Laptop');
    }

    /**
     * Validates: Requirements 6.3
     */
    public function test_my_assets_shows_empty_state_when_no_assignments_exist(): void
    {
        $employee = $this->createEmployee();

        $response = $this->actingAsEmployee(2, $employee->id)->get(route('assets.my'));

        $response->assertStatus(200);
        $response->assertSee('No assets are currently assigned to you');
    }

    // ── Access control ────────────────────────────────────────────────────

    /**
     * Validates: Requirements 6.4, 10.1
     */
    public function test_employee_accessing_admin_routes_receives_403(): void
    {
        $employee = $this->createEmployee();

        $this->actingAsEmployee(2, $employee->id)->get(route('assets.index'))
            ->assertStatus(403);

        $this->actingAsEmployee(2, $employee->id)->get(route('assets.create'))
            ->assertStatus(403);

        $this->actingAsEmployee(2, $employee->id)->post(route('assets.store'), [])
            ->assertStatus(403);
    }

    /**
     * Validates: Requirements 10.3
     */
    public function test_unauthenticated_user_accessing_asset_route_is_redirected_to_login(): void
    {
        $this->get(route('assets.index'))->assertRedirect(route('login'));
        $this->get(route('assets.my'))->assertRedirect(route('login'));
        $this->get(route('assets.create'))->assertRedirect(route('login'));
    }

    // ── Validation rules ──────────────────────────────────────────────────

    /**
     * Validates: Requirements 7.1
     */
    public function test_store_validation_fails_when_name_is_missing(): void
    {
        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'category'      => 'Electronics',
            'serial_number' => 'SN-VALID-001',
            'status'        => 'Available',
        ]);

        $response->assertSessionHasErrors('name');
    }

    /**
     * Validates: Requirements 7.1
     */
    public function test_store_validation_fails_when_name_exceeds_255_characters(): void
    {
        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'name'          => str_repeat('a', 256),
            'category'      => 'Electronics',
            'serial_number' => 'SN-VALID-002',
            'status'        => 'Available',
        ]);

        $response->assertSessionHasErrors('name');
    }

    /**
     * Validates: Requirements 7.2
     */
    public function test_store_validation_fails_when_category_is_invalid(): void
    {
        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'name'          => 'Test Asset',
            'category'      => 'InvalidCategory',
            'serial_number' => 'SN-VALID-003',
            'status'        => 'Available',
        ]);

        $response->assertSessionHasErrors('category');
    }

    /**
     * Validates: Requirements 7.2
     */
    public function test_store_validation_fails_when_category_is_missing(): void
    {
        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'name'          => 'Test Asset',
            'serial_number' => 'SN-VALID-004',
            'status'        => 'Available',
        ]);

        $response->assertSessionHasErrors('category');
    }

    /**
     * Validates: Requirements 7.3
     */
    public function test_store_validation_fails_when_serial_number_is_missing(): void
    {
        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'name'     => 'Test Asset',
            'category' => 'Electronics',
            'status'   => 'Available',
        ]);

        $response->assertSessionHasErrors('serial_number');
    }

    /**
     * Validates: Requirements 7.4
     */
    public function test_store_validation_fails_when_status_is_invalid(): void
    {
        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'name'          => 'Test Asset',
            'category'      => 'Electronics',
            'serial_number' => 'SN-VALID-005',
            'status'        => 'Broken',
        ]);

        $response->assertSessionHasErrors('status');
    }

    /**
     * Validates: Requirements 7.4
     */
    public function test_store_validation_fails_when_status_is_missing(): void
    {
        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'name'          => 'Test Asset',
            'category'      => 'Electronics',
            'serial_number' => 'SN-VALID-006',
        ]);

        $response->assertSessionHasErrors('status');
    }

    /**
     * Validates: Requirements 7.5
     */
    public function test_store_validation_fails_when_purchase_date_is_invalid(): void
    {
        $response = $this->actingAsAdmin()->post(route('assets.store'), [
            'name'          => 'Test Asset',
            'category'      => 'Electronics',
            'serial_number' => 'SN-VALID-007',
            'status'        => 'Available',
            'purchase_date' => 'not-a-date',
        ]);

        $response->assertSessionHasErrors('purchase_date');
    }

    /**
     * Validates: Requirements 7.6
     */
    public function test_store_assignment_validation_fails_when_employee_id_is_missing(): void
    {
        $asset = $this->createAsset(['status' => 'Available']);

        $response = $this->actingAsAdmin()->post(route('assets.storeAssignment', $asset->id), [
            'assigned_date' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('employee_id');
    }

    /**
     * Validates: Requirements 7.6
     */
    public function test_store_assignment_validation_fails_when_employee_id_does_not_exist(): void
    {
        $asset = $this->createAsset(['status' => 'Available']);

        $response = $this->actingAsAdmin()->post(route('assets.storeAssignment', $asset->id), [
            'employee_id'   => 99999,
            'assigned_date' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('employee_id');
    }

    /**
     * Validates: Requirements 7.7
     */
    public function test_store_assignment_validation_fails_when_assigned_date_is_missing(): void
    {
        $employee = $this->createEmployee();
        $asset    = $this->createAsset(['status' => 'Available']);

        $response = $this->actingAsAdmin()->post(route('assets.storeAssignment', $asset->id), [
            'employee_id' => $employee->id,
        ]);

        $response->assertSessionHasErrors('assigned_date');
    }

    /**
     * Validates: Requirements 7.7
     */
    public function test_store_assignment_validation_fails_when_assigned_date_is_invalid(): void
    {
        $employee = $this->createEmployee();
        $asset    = $this->createAsset(['status' => 'Available']);

        $response = $this->actingAsAdmin()->post(route('assets.storeAssignment', $asset->id), [
            'employee_id'   => $employee->id,
            'assigned_date' => 'not-a-date',
        ]);

        $response->assertSessionHasErrors('assigned_date');
    }

    // ── Status badges ─────────────────────────────────────────────────────

    /**
     * Validates: Requirements 8.2
     */
    public function test_available_status_badge_renders_with_status_approved_css_class(): void
    {
        $this->createAsset(['status' => 'Available', 'serial_number' => 'SN-AVAIL-001']);

        $response = $this->actingAsAdmin()->get(route('assets.index'));

        $response->assertStatus(200);
        $response->assertSee('status-approved', false);
    }

    /**
     * Validates: Requirements 8.3
     */
    public function test_assigned_status_badge_renders_with_badge_dept_css_class(): void
    {
        $this->createAsset(['status' => 'Assigned', 'serial_number' => 'SN-ASSIGN-001']);

        $response = $this->actingAsAdmin()->get(route('assets.index'));

        $response->assertStatus(200);
        $response->assertSee('badge-dept', false);
    }

    /**
     * Validates: Requirements 8.4
     */
    public function test_in_repair_status_badge_renders_with_badge_leave_css_class(): void
    {
        $this->createAsset(['status' => 'In Repair', 'serial_number' => 'SN-REPAIR-001']);

        $response = $this->actingAsAdmin()->get(route('assets.index'));

        $response->assertStatus(200);
        $response->assertSee('badge-leave', false);
    }

    /**
     * Validates: Requirements 8.5
     */
    public function test_retired_status_badge_renders_with_status_rejected_css_class(): void
    {
        $this->createAsset(['status' => 'Retired', 'serial_number' => 'SN-RETIRE-001']);

        $response = $this->actingAsAdmin()->get(route('assets.index'));

        $response->assertStatus(200);
        $response->assertSee('status-rejected', false);
    }

    // ── Sidebar navigation ────────────────────────────────────────────────

    /**
     * Validates: Requirements 9.1
     */
    public function test_sidebar_shows_assets_link_for_manage_assets_users(): void
    {
        $response = $this->actingAsAdmin()->get(route('assets.index'));

        $response->assertStatus(200);
        $response->assertSee(route('assets.index'), false);
    }

    /**
     * Validates: Requirements 9.2
     */
    public function test_sidebar_shows_my_assets_link_for_non_manage_assets_users(): void
    {
        $employee = $this->createEmployee();

        $response = $this->actingAsEmployee(2, $employee->id)->get(route('assets.my'));

        $response->assertStatus(200);
        $response->assertSee(route('assets.my'), false);
    }
}
