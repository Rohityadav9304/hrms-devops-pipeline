<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAssignment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * AssetService
 *
 * Encapsulates all asset and assignment business logic.
 */
class AssetService
{
    // ── Asset CRUD ─────────────────────────────────────────────────

    /**
     * Return all assets with activeAssignment (and its employee) eager-loaded.
     */
    public function all(): Collection
    {
        return Asset::with('activeAssignment.employee')->get();
    }

    /**
     * Find a single asset by ID.
     *
     * @throws ModelNotFoundException if not found.
     */
    public function find(int $id): Asset
    {
        return Asset::findOrFail($id);
    }

    /**
     * Persist a new asset record.
     */
    public function create(array $data): Asset
    {
        return Asset::create($data);
    }

    /**
     * Update an existing asset record.
     *
     * @throws ModelNotFoundException if not found.
     */
    public function update(int $id, array $data): Asset
    {
        $asset = $this->find($id);
        $asset->update($data);
        return $asset->fresh();
    }

    /**
     * Delete an asset by ID.
     *
     * @throws \RuntimeException if the asset has an active assignment.
     * @throws ModelNotFoundException if not found.
     */
    public function delete(int $id): void
    {
        $asset = $this->find($id);

        if ($asset->activeAssignment()->exists()) {
            throw new \RuntimeException('Cannot delete an asset that is currently assigned.');
        }

        $asset->delete();
    }

    // ── Assignment Operations ──────────────────────────────────────

    /**
     * Assign an available asset to an employee.
     *
     * Wraps both the Asset status update and the AssetAssignment creation
     * in a single database transaction.
     *
     * @throws \RuntimeException if the asset is not Available.
     */
    public function assign(int $assetId, int $employeeId, string $assignedDate, ?string $notes = null): AssetAssignment
    {
        $asset = $this->find($assetId);

        if ($asset->status !== 'Available') {
            throw new \RuntimeException('Asset is not available for assignment.');
        }

        return DB::transaction(function () use ($asset, $employeeId, $assignedDate, $notes) {
            $assignment = AssetAssignment::create([
                'asset_id'      => $asset->id,
                'employee_id'   => $employeeId,
                'assigned_date' => $assignedDate,
                'status'        => 'Assigned',
                'notes'         => $notes,
            ]);

            $asset->update(['status' => 'Assigned']);

            return $assignment;
        });
    }

    /**
     * Return an active assignment.
     *
     * Sets assignment status to Returned, records return_date as today,
     * and sets the asset status back to Available — all in a transaction.
     *
     * @throws \RuntimeException if the assignment is already Returned.
     */
    public function return(int $assignmentId): AssetAssignment
    {
        $assignment = AssetAssignment::findOrFail($assignmentId);

        if ($assignment->status === 'Returned') {
            throw new \RuntimeException('This assignment has already been returned.');
        }

        return DB::transaction(function () use ($assignment) {
            $assignment->update([
                'status'      => 'Returned',
                'return_date' => now()->toDateString(),
            ]);

            $assignment->asset()->update(['status' => 'Available']);

            return $assignment->fresh();
        });
    }

    /**
     * Return active assignments for a specific employee, with asset eager-loaded.
     */
    public function myAssets(int $employeeId): Collection
    {
        return AssetAssignment::with('asset')
            ->where('employee_id', $employeeId)
            ->where('status', 'Assigned')
            ->get();
    }
}
