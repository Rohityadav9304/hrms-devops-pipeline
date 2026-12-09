<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

/**
 * ProjectService
 *
 * Handles all project record operations via Eloquent models.
 */
class ProjectService
{
    /** Return all projects with tasks count eager-loaded. */
    public function all(): Collection
    {
        return Project::withCount('tasks')->get();
    }

    /** Return projects that have at least one task assigned to the given employee. */
    public function allForEmployee(int $employeeId): Collection
    {
        return Project::withCount('tasks')
            ->whereHas('tasks', fn($q) => $q->where('assigned_to', $employeeId))
            ->get();
    }

    /**
     * Find a single project by ID.
     *
     * @throws ModelNotFoundException if not found.
     */
    public function find(int $id): Project
    {
        return Project::findOrFail($id);
    }

    /** Create and return a new project, setting created_by. */
    public function create(array $data, int $createdBy): Project
    {
        return Project::create(array_merge($data, ['created_by' => $createdBy]));
    }

    /** Update and return the project. */
    public function update(int $id, array $data): Project
    {
        $project = $this->find($id);
        $project->update($data);
        return $project->fresh();
    }

    /** Delete the project (cascade handled by DB). Returns true. */
    public function delete(int $id): bool
    {
        $project = $this->find($id);
        $project->delete();
        return true;
    }

    /**
     * Compute progress percentage for a project.
     *
     * Returns floor((completedCount / totalCount) * 100), or 0 when no tasks.
     */
    public function progressPercentage(Project $project): int
    {
        $total = $project->tasks()->count();

        if ($total === 0) {
            return 0;
        }

        $completed = $project->tasks()->where('status', 'Completed')->count();

        return (int) floor(($completed / $total) * 100);
    }
}
