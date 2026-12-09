<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private ProjectService $projectService,
        private TaskService    $taskService,
    ) {}

    public function index(): View
    {
        $authUser  = session('auth_user');
        $isAdmin   = $authUser['role'] === 'admin';
        $employees = $isAdmin ? Employee::all() : collect();

        if ($isAdmin) {
            $projects = $this->projectService->all();
        } else {
            $empId    = (int) $authUser['employee_id'];
            $projects = $this->projectService->allForEmployee($empId);
        }

        // Attach progress percentage
        foreach ($projects as $project) {
            $project->progress = $this->projectService->progressPercentage($project);
        }

        return view('projects.index', compact('projects', 'isAdmin', 'employees'));
    }

    public function create(): View
    {
        return view('projects.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'status'      => 'sometimes|in:Active,Completed',
        ]);

        $authUser = session('auth_user');
        $this->projectService->create($validated, $authUser['id']);

        return redirect()->route('projects.index')->with('success', 'Project created successfully.');
    }

    public function show(Request $request, int $id): View
    {
        $authUser = session('auth_user');
        $isAdmin  = $authUser['role'] === 'admin';
        $project  = $this->projectService->find($id);
        $progress = $this->projectService->progressPercentage($project);

        if ($isAdmin) {
            $tasks     = $this->taskService->forProject($id);
            $employees = Employee::all();
        } else {
            $empId     = (int) $authUser['employee_id'];
            $tasks     = $this->taskService->forProjectEmployee($id, $empId);
            $employees = collect();
        }

        // Apply filters (GET params)
        if ($request->filled('status')) {
            $tasks = $tasks->where('status', $request->status);
        }
        if ($request->filled('employee_id') && $isAdmin) {
            $tasks = $tasks->where('assigned_to', (int) $request->employee_id);
        }

        // Load comments and attachments for each task
        $tasks->load(['comments.user', 'attachments']);

        return view('projects.show', compact('project', 'tasks', 'progress', 'isAdmin', 'employees'));
    }

    public function edit(int $id): View
    {
        $project = $this->projectService->find($id);
        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'status'      => 'sometimes|in:Active,Completed',
        ]);

        $this->projectService->update($id, $validated);

        return redirect()->route('projects.index')->with('success', 'Project updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->projectService->delete($id);
        return redirect()->route('projects.index')->with('success', 'Project deleted successfully.');
    }
}
