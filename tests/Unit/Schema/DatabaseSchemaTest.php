<?php

namespace Tests\Unit\Schema;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Table existence
    // -------------------------------------------------------------------------

    public function test_employees_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('employees'));
    }

    public function test_holidays_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('holidays'));
    }

    public function test_leaves_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('leaves'));
    }

    public function test_users_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
    }

    // -------------------------------------------------------------------------
    // Column existence – employees
    // -------------------------------------------------------------------------

    public function test_employees_table_has_required_columns(): void
    {
        $columns = [
            'id', 'display_id', 'name', 'email', 'department',
            'designation', 'salary', 'joining_date',
            'created_at', 'updated_at', 'deleted_at',
        ];

        foreach ($columns as $column) {
            $this->assertTrue(
                Schema::hasColumn('employees', $column),
                "employees table is missing column: {$column}"
            );
        }
    }

    // -------------------------------------------------------------------------
    // Column existence – leaves
    // -------------------------------------------------------------------------

    public function test_leaves_table_has_required_columns(): void
    {
        $columns = [
            'id', 'employee_id', 'date', 'leave_type', 'value',
            'status', 'created_at', 'updated_at', 'deleted_at',
        ];

        foreach ($columns as $column) {
            $this->assertTrue(
                Schema::hasColumn('leaves', $column),
                "leaves table is missing column: {$column}"
            );
        }
    }

    // -------------------------------------------------------------------------
    // Column existence – holidays
    // -------------------------------------------------------------------------

    public function test_holidays_table_has_required_columns(): void
    {
        $columns = ['id', 'date', 'name', 'created_at', 'updated_at'];

        foreach ($columns as $column) {
            $this->assertTrue(
                Schema::hasColumn('holidays', $column),
                "holidays table is missing column: {$column}"
            );
        }
    }

    // -------------------------------------------------------------------------
    // Column existence – users
    // -------------------------------------------------------------------------

    public function test_users_table_has_required_columns(): void
    {
        $columns = [
            'id', 'name', 'email', 'password',
            'role', 'employee_id', 'created_at', 'updated_at',
        ];

        foreach ($columns as $column) {
            $this->assertTrue(
                Schema::hasColumn('users', $column),
                "users table is missing column: {$column}"
            );
        }
    }

    // -------------------------------------------------------------------------
    // Index checks (Laravel 10+ Schema::getIndexes())
    // -------------------------------------------------------------------------

    private function tableHasIndexOnColumn(string $table, string $column): bool
    {
        $indexes = Schema::getIndexes($table);

        foreach ($indexes as $index) {
            $indexColumns = $index['columns'] ?? [];
            if (in_array($column, $indexColumns, true)) {
                return true;
            }
        }

        return false;
    }

    public function test_employees_email_is_indexed(): void
    {
        $this->assertTrue(
            $this->tableHasIndexOnColumn('employees', 'email'),
            'employees.email does not have an index'
        );
    }

    public function test_leaves_employee_id_is_indexed(): void
    {
        $this->assertTrue(
            $this->tableHasIndexOnColumn('leaves', 'employee_id'),
            'leaves.employee_id does not have an index'
        );
    }

    public function test_leaves_date_is_indexed(): void
    {
        $this->assertTrue(
            $this->tableHasIndexOnColumn('leaves', 'date'),
            'leaves.date does not have an index'
        );
    }

    public function test_holidays_date_is_indexed(): void
    {
        $this->assertTrue(
            $this->tableHasIndexOnColumn('holidays', 'date'),
            'holidays.date does not have an index'
        );
    }

    // -------------------------------------------------------------------------
    // Foreign key checks (Laravel 10+ Schema::getForeignKeys())
    // -------------------------------------------------------------------------

    private function tableHasForeignKey(string $table, string $localColumn, string $foreignTable, string $foreignColumn): bool
    {
        $foreignKeys = Schema::getForeignKeys($table);

        foreach ($foreignKeys as $fk) {
            $localColumns   = $fk['columns']            ?? [];
            $referencedTable = $fk['foreign_table']     ?? '';
            $referencedCols  = $fk['foreign_columns']   ?? [];

            if (
                in_array($localColumn, $localColumns, true) &&
                $referencedTable === $foreignTable &&
                in_array($foreignColumn, $referencedCols, true)
            ) {
                return true;
            }
        }

        return false;
    }

    public function test_leaves_employee_id_foreign_key_references_employees(): void
    {
        $this->assertTrue(
            $this->tableHasForeignKey('leaves', 'employee_id', 'employees', 'id'),
            'leaves.employee_id does not have a FK to employees.id'
        );
    }

    public function test_users_employee_id_foreign_key_references_employees(): void
    {
        $this->assertTrue(
            $this->tableHasForeignKey('users', 'employee_id', 'employees', 'id'),
            'users.employee_id does not have a FK to employees.id'
        );
    }
}
