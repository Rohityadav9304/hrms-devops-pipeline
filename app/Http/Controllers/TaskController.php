<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Project;
use App\Services\NotificationService;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private TaskService $taskService,
        private NotificationService $notificationService,
    ) {}

    // ── Admin: create / store ──────────────────────────────────────

    public function create(int $id): View
    {
        $project   = Project::findOrFail($id);
        $employees = Employee::all();
        return view('tasks.create', compact('project', 'employees'));
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $project   = Project::findOrFail($id);
        $validated = $this->validateTask($request, $project);

        $validated['project_id'] = $id;
        $task = $this->taskService->create($validated);
        $task->load(['employee', 'project']);
        $this->notificationService->notifyTask($task);

        return redirect()->route('projects.show', $id)->with('success', 'Task created successfully.');
    }

    // ── Admin: edit / update ───────────────────────────────────────

    public function edit(int $id, int $taskId): View
    {
        $project   = Project::findOrFail($id);
        $task      = $this->taskService->find($taskId);
        if ((int) $task->project_id !== $id) abort(404);
        $employees = Employee::all();
        return view('tasks.edit', compact('project', 'task', 'employees'));
    }

    public function update(Request $request, int $id, int $taskId): RedirectResponse
    {
        $project = Project::findOrFail($id);
        $task    = $this->taskService->find($taskId);
        if ((int) $task->project_id !== $id) abort(404);

        $previousAssignedTo = $task->assigned_to;
        $validated = $this->validateTask($request, $project);
        $task = $this->taskService->update($taskId, $validated);
        $task->load(['employee', 'project']);
        $this->notificationService->notifyTask($task, $previousAssignedTo);

        return redirect()->route('projects.show', $id)->with('success', 'Task updated successfully.');
    }

    // ── Admin: delete ──────────────────────────────────────────────

    public function destroy(int $id, int $taskId): RedirectResponse
    {
        $task = $this->taskService->find($taskId);
        if ((int) $task->project_id !== $id) abort(404);

        $this->taskService->delete($taskId);
        return redirect()->route('projects.show', $id)->with('success', 'Task deleted successfully.');
    }

    // ── Employee: update status ────────────────────────────────────

    public function updateStatus(Request $request, int $id, int $taskId): RedirectResponse
    {
        $request->validate(['status' => 'required|in:Pending,In Progress,Completed']);

        $task = $this->taskService->find($taskId);
        if ((int) $task->project_id !== $id) abort(404);

        $authUser = session('auth_user');
        $empId    = (int) $authUser['employee_id'];

        try {
            $this->taskService->updateStatus($taskId, $request->status, $empId);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Task status updated.');
    }

    // ── Comments ───────────────────────────────────────────────────

    public function storeComment(Request $request, int $id, int $taskId): RedirectResponse
    {
        $request->validate(['body' => 'required|string']);

        $task = $this->taskService->find($taskId);
        if ((int) $task->project_id !== $id) abort(404);

        $authUser = session('auth_user');
        $this->taskService->addComment($taskId, $authUser['id'], $request->body);

        return back()->with('success', 'Comment added.');
    }

    // ── Attachments ────────────────────────────────────────────────

    public function storeAttachment(Request $request, int $id, int $taskId): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|max:10240|mimes:jpeg,png,pdf,doc,docx,xls,xlsx',
        ]);

        $task = $this->taskService->find($taskId);
        if ((int) $task->project_id !== $id) abort(404);

        $authUser = session('auth_user');
        $this->taskService->addAttachment($taskId, $authUser['id'], $request->file('file'));

        return back()->with('success', 'File attached successfully.');
    }

    // ── Private helpers ────────────────────────────────────────────

    private function validateTask(Request $request, Project $project): array
    {
        $validated = $request->validate([
            'assigned_to' => 'required|exists:employees,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'sometimes|in:Pending,In Progress,Completed',
            'priority'    => 'sometimes|in:Low,Medium,High',
            'due_date'    => 'required|date',
        ]);

        // Validate due_date is within project range
        $dueDate = \Carbon\Carbon::parse($validated['due_date']);
        if ($dueDate->lt($project->start_date) || $dueDate->gt($project->end_date)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'due_date' => 'The due date must be within the project date range ('
                    . $project->start_date->format('Y-m-d') . ' – '
                    . $project->end_date->format('Y-m-d') . ').',
            ]);
        }

        return $validated;
    }
}
