<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskAttachment;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class TaskService
{
    /** Return all tasks for a given project, with employee eager-loaded. */
    public function forProject(int $projectId): Collection
    {
        return Task::with(['employee'])
            ->where('project_id', $projectId)
            ->get();
    }

    /** Return tasks for a given project scoped to a specific employee. */
    public function forProjectEmployee(int $projectId, int $employeeId): Collection
    {
        return Task::with(['employee'])
            ->where('project_id', $projectId)
            ->where('assigned_to', $employeeId)
            ->get();
    }

    /** Find a single task with full relations. */
    public function find(int $id): Task
    {
        return Task::with(['project', 'employee', 'comments.user', 'attachments'])
            ->findOrFail($id);
    }

    /** Create and return a new task. */
    public function create(array $data): Task
    {
        $task = Task::create($data);
        $this->flashTaskAssignment($task);
        return $task;
    }

    /** Update and return an existing task. */
    public function update(int $id, array $data): Task
    {
        $task = Task::findOrFail($id);
        $previousAssignee = (int) $task->assigned_to;
        $task->update($data);
        $task = $task->fresh();

        // Flash if assignee changed or task was just created
        if (isset($data['assigned_to']) && (int) $data['assigned_to'] !== $previousAssignee) {
            $this->flashTaskAssignment($task);
        }

        return $task;
    }

    /** Store a session flash for the assigned employee. */
    private function flashTaskAssignment(Task $task): void
    {
        $task->loadMissing('project');
        $projectName = $task->project?->name ?? 'a project';
        session()->flash(
            'task_assigned_' . $task->assigned_to,
            "You have been assigned a new task: \"{$task->title}\" in project \"{$projectName}\"."
        );
    }

    /**
     * Update task status — only valid transitions allowed.
     *
     * Valid: Pending → In Progress, In Progress → Completed
     *
     * @throws \InvalidArgumentException if employee doesn't own the task or transition is invalid.
     */
    public function updateStatus(int $id, string $newStatus, int $employeeId): Task
    {
        $task = Task::findOrFail($id);

        if ((int) $task->assigned_to !== $employeeId) {
            throw new \InvalidArgumentException('You are not assigned to this task.');
        }

        $validTransitions = [
            'Pending'     => 'In Progress',
            'In Progress' => 'Completed',
        ];

        $currentStatus = $task->status;

        if (!isset($validTransitions[$currentStatus]) || $validTransitions[$currentStatus] !== $newStatus) {
            throw new \InvalidArgumentException(
                "Invalid status transition from '{$currentStatus}' to '{$newStatus}'."
            );
        }

        $task->status = $newStatus;
        $task->save();

        return $task;
    }

    /** Delete a task by ID. Returns true on success. */
    public function delete(int $id): bool
    {
        $task = Task::findOrFail($id);
        $task->delete();
        return true;
    }

    /** Add a comment to a task and return it. */
    public function addComment(int $taskId, int $userId, string $body): TaskComment
    {
        return TaskComment::create([
            'task_id' => $taskId,
            'user_id' => $userId,
            'body'    => $body,
        ]);
    }

    /** Store a file attachment for a task and return the record. */
    public function addAttachment(int $taskId, int $userId, UploadedFile $file): TaskAttachment
    {
        $path = Storage::disk('public')->putFile('task-attachments', $file);

        return TaskAttachment::create([
            'task_id'   => $taskId,
            'user_id'   => $userId,
            'filename'  => $file->getClientOriginalName(),
            'path'      => $path,
            'mime_type' => $file->getMimeType(),
            'size'      => $file->getSize(),
        ]);
    }

    /** Return overdue tasks for an employee (not Completed, due_date < today). */
    public function overdueForEmployee(int $employeeId): Collection
    {
        return Task::where('assigned_to', $employeeId)
            ->where('status', '!=', 'Completed')
            ->whereDate('due_date', '<', Carbon::today())
            ->get();
    }

    /** Return upcoming tasks for an employee within the next $days days. */
    public function upcomingForEmployee(int $employeeId, int $days = 7): Collection
    {
        return Task::where('assigned_to', $employeeId)
            ->where('status', '!=', 'Completed')
            ->whereBetween('due_date', [Carbon::today(), Carbon::today()->addDays($days)])
            ->get();
    }
}
