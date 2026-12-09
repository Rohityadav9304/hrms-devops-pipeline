<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * EmployeeService
 *
 * Handles all employee data operations via the Employee Eloquent model.
 */
class EmployeeService
{
    /**
     * Return all employee records ordered by display_id as a plain array.
     */
    public function all(): array
    {
        return Employee::orderBy('display_id')->get()->toArray();
    }

    /**
     * Find a single employee by their integer primary key.
     *
     * @return array|null  The employee record, or null if not found.
     */
    public function find(int $id): ?array
    {
        return Employee::find($id)?->toArray();
    }

    /**
     * Create a new employee record and persist it.
     *
     * Calculates the next display_id from the max across all records
     * (including soft-deleted) to ensure uniqueness.
     *
     * @throws \InvalidArgumentException When the email already exists.
     *
     * @return array  The newly created employee record.
     */
    public function create(array $attributes): array
    {
        $displayId = (Employee::withTrashed()->max('display_id') ?? 0) + 1;

        try {
            $employee = Employee::create([
                'display_id'   => $displayId,
                'name'         => $attributes['name'],
                'email'        => $attributes['email'],
                'department'   => $attributes['department'],
                'designation'  => $attributes['designation'],
                'salary'       => $attributes['salary'],
                'joining_date' => $attributes['joining_date'],
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new \InvalidArgumentException('Email already exists.');
        }

        return $employee->toArray();
    }

    /**
     * Update an existing employee record by integer primary key.
     *
     * @throws \InvalidArgumentException When the new email belongs to a different record.
     *
     * @return array|null  The updated record, or null if not found.
     */
    public function update(int $id, array $attributes): ?array
    {
        $employee = Employee::find($id);

        if ($employee === null) {
            return null;
        }

        try {
            $employee->update([
                'name'         => $attributes['name'],
                'email'        => $attributes['email'],
                'department'   => $attributes['department'],
                'designation'  => $attributes['designation'],
                'salary'       => $attributes['salary'],
                'joining_date' => $attributes['joining_date'],
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new \InvalidArgumentException('Email already exists.');
        }

        return $employee->fresh()->toArray();
    }

    /**
     * Soft-delete an employee record by integer primary key.
     *
     * The Employee model's deleting event cascades the soft delete to all
     * associated leave records.
     *
     * @return bool  True if the record was found and deleted, false otherwise.
     */
    public function delete(int $id): bool
    {
        $employee = Employee::find($id);

        if ($employee === null) {
            return false;
        }

        $employee->delete();

        return true;
    }

    /**
     * Return a sorted, deduplicated list of all department names.
     *
     * Used to populate the department filter dropdown on the dashboard.
     */
    public function departments(): array
    {
        return Employee::distinct()
            ->orderBy('department')
            ->pluck('department')
            ->toArray();
    }
}
