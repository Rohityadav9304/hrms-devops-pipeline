<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Leave;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * LeaveService
 *
 * Handles all leave record operations via Eloquent models.
 */
class LeaveService
{
    public const MAX_LEAVES = 15;

    // ── Leave CRUD ─────────────────────────────────────────────────

    /** Return all leave records ordered by date descending. */
    public function all(): array
    {
        return Leave::orderBy('date', 'desc')->get()->toArray();
    }

    /** Find a single leave by integer ID. */
    public function find(int $id): ?array
    {
        return Leave::find($id)?->toArray();
    }

    /**
     * Apply a new leave record.
     *
     * @throws \InvalidArgumentException on validation failure.
     */
    public function create(array $attributes): array
    {
        $employeeId = (int) $attributes['employee_id'];
        $date       = $attributes['date'];
        $leaveType  = $attributes['leave_type'];
        $value      = $this->valueForType($leaveType);
        $status     = $attributes['status'] ?? 'Pending';

        // Block holidays
        if ($this->isHoliday($date)) {
            throw new \InvalidArgumentException("Cannot apply leave on a public holiday ({$date}).");
        }

        // Block duplicate (same employee + same date + same leave_type)
        $exists = Leave::where('employee_id', $employeeId)
            ->whereDate('date', $date)
            ->where('leave_type', $leaveType)
            ->exists();

        if ($exists) {
            throw new \InvalidArgumentException("A leave of this type already exists for this employee on {$date}.");
        }

        // Check limit
        $taken = $this->totalTaken($employeeId);
        if (($taken + $value) > self::MAX_LEAVES) {
            throw new \InvalidArgumentException("Leave limit of " . self::MAX_LEAVES . " days reached for this employee.");
        }

        $leave = Leave::create([
            'employee_id' => $employeeId,
            'date'        => $date,
            'leave_type'  => $leaveType,
            'value'       => $value,
            'status'      => $status,
            'reason'      => $attributes['reason'] ?? null,
        ]);

        return $leave->toArray();
    }

    /**
     * Update an existing leave record.
     *
     * @throws \InvalidArgumentException on validation failure.
     */
    public function update(int $id, array $attributes): ?array
    {
        $leave = Leave::find($id);
        if (!$leave) return null;

        $employeeId = isset($attributes['employee_id']) ? (int) $attributes['employee_id'] : $leave->employee_id;
        $date       = $attributes['date']       ?? $leave->date->format('Y-m-d');
        $leaveType  = $attributes['leave_type'] ?? $leave->leave_type;
        $value      = $this->valueForType($leaveType);
        $status     = $attributes['status']     ?? $leave->status;

        // Block holidays
        if ($this->isHoliday($date)) {
            throw new \InvalidArgumentException("Cannot apply leave on a public holiday ({$date}).");
        }

        // Duplicate check excluding self
        $exists = Leave::where('employee_id', $employeeId)
            ->whereDate('date', $date)
            ->where('leave_type', $leaveType)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            throw new \InvalidArgumentException("A leave of this type already exists for this employee on {$date}.");
        }

        // Limit check excluding self
        $taken = $this->totalTaken($employeeId, $id);
        if (($taken + $value) > self::MAX_LEAVES) {
            throw new \InvalidArgumentException("Leave limit of " . self::MAX_LEAVES . " days reached for this employee.");
        }

        $leave->update([
            'employee_id' => $employeeId,
            'date'        => $date,
            'leave_type'  => $leaveType,
            'value'       => $value,
            'status'      => $status,
            ...(array_key_exists('reason', $attributes)          ? ['reason'          => $attributes['reason']]          : []),
            ...(array_key_exists('approval_reason', $attributes) ? ['approval_reason' => $attributes['approval_reason']] : []),
        ]);

        return $leave->fresh()->toArray();
    }

    /** Delete a leave record by integer ID. */
    public function delete(int $id): bool
    {
        $leave = Leave::find($id);
        if (!$leave) return false;
        $leave->delete();
        return true;
    }

    // ── Calculations ───────────────────────────────────────────────

    /**
     * Total leave days taken by an employee (optionally excluding one record).
     */
    public function totalTaken(int $employeeId, ?int $excludeId = null): float
    {
        return (float) Leave::where('employee_id', $employeeId)
            ->when($excludeId !== null, fn($q) => $q->where('id', '!=', $excludeId))
            ->sum('value');
    }

    /** Remaining leave days for an employee. */
    public function remaining(int $employeeId): float
    {
        return max(0, self::MAX_LEAVES - $this->totalTaken($employeeId));
    }

    /**
     * Per-employee leave summary keyed by employee_id.
     * Returns ['taken' => float, 'remaining' => float, 'near_limit' => bool]
     */
    public function summaryByEmployee(): array
    {
        $rows = Leave::selectRaw('employee_id, SUM(value) as taken')
            ->groupBy('employee_id')
            ->get();

        $summary = [];
        foreach ($rows as $row) {
            $taken = (float) $row->taken;
            $summary[$row->employee_id] = [
                'taken'      => $taken,
                'remaining'  => max(0, self::MAX_LEAVES - $taken),
                'near_limit' => $taken >= (self::MAX_LEAVES * 0.8),
            ];
        }
        return $summary;
    }

    /** Total leave days taken across all employees. */
    public function totalLeavesAllEmployees(): float
    {
        return (float) Leave::sum('value');
    }

    // ── Holidays ───────────────────────────────────────────────────

    /** Return all holidays ordered by date. */
    public function allHolidays(): array
    {
        return Holiday::orderBy('date')->get()->toArray();
    }

    /** Check if a date string is a public holiday. */
    public function isHoliday(string $date): bool
    {
        return Holiday::whereDate('date', $date)->exists();
    }

    /** Add a new holiday. */
    public function addHoliday(string $date, string $name): array
    {
        try {
            $holiday = Holiday::create(['date' => $date, 'name' => $name]);
            return $holiday->toArray();
        } catch (UniqueConstraintViolationException) {
            throw new \InvalidArgumentException("A holiday already exists on {$date}.");
        }
    }

    /** Remove a holiday by integer ID. */
    public function deleteHoliday(int $id): bool
    {
        $holiday = Holiday::find($id);
        if (!$holiday) return false;
        $holiday->delete();
        return true;
    }

    // ── Helpers ────────────────────────────────────────────────────

    /** Map leave_type string to numeric value. */
    public function valueForType(string $type): float
    {
        return match($type) {
            'full_day'          => 1.0,
            'half_morning',
            'half_afternoon',
            'half_evening'      => 0.5,
            default             => throw new \InvalidArgumentException("Invalid leave type: {$type}"),
        };
    }

    /** Human-readable label for a leave type. */
    public static function typeLabel(string $type): string
    {
        return match($type) {
            'full_day'       => 'Full Day',
            'half_morning'   => 'Half Day (Morning)',
            'half_afternoon' => 'Half Day (Afternoon)',
            'half_evening'   => 'Half Day (Evening)',
            default          => ucfirst($type),
        };
    }

    /** All available leave types as [value => label]. */
    public static function leaveTypes(): array
    {
        return [
            'full_day'       => 'Full Day (1)',
            'half_morning'   => 'Half Day – Morning (0.5)',
            'half_afternoon' => 'Half Day – Afternoon (0.5)',
            'half_evening'   => 'Half Day – Evening (0.5)',
        ];
    }
}
