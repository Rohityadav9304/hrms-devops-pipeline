<?php

namespace App\Http\Controllers;

use App\Services\EmployeeService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * EmployeeController
 *
 * Thin HTTP layer — delegates all data operations to EmployeeService.
 * Handles validation, flash messages, and redirects.
 */
class EmployeeController extends Controller
{
    /**
     * Inject EmployeeService via constructor (registered as singleton in AppServiceProvider).
     */
    public function __construct(
        private EmployeeService $service,
        private UserService $userService,
    ) {}

    /**
     * Display the employee dashboard with optional server-side search and filter.
     *
     * Applies case-insensitive partial match on name/email (search) and
     * exact match on department (filter). Both conditions use AND logic.
     */
    public function index(Request $request): View
    {
        $employees  = $this->service->all();
        $search     = $request->input('search', '');
        $department = $request->input('department', '');

        // Apply name/email search filter if a term was provided.
        if ($search !== '') {
            $employees = array_filter($employees, fn($e) =>
                str_contains(strtolower($e['name']),  strtolower($search)) ||
                str_contains(strtolower($e['email']), strtolower($search))
            );
        }

        // Apply department filter if a department was selected.
        if ($department !== '') {
            $employees = array_filter($employees, fn($e) =>
                $e['department'] === $department
            );
        }

        return view('employees.index', [
            'employees'          => array_values($employees),
            'departments'        => $this->service->departments(),
            'search'             => $search,
            'department'         => $department,
            'usersByEmployeeId'  => \App\Models\User::whereNotNull('employee_id')
                ->get()
                ->keyBy('employee_id')
                ->toArray(),
        ]);
    }

    /**
     * Show the blank create employee form.
     */
    public function create(): View
    {
        return view('employees.create');
    }

    /**
     * Validate and persist a new employee record.
     *
     * Email uniqueness is checked in the service layer (no DB unique rule available).
     * On duplicate email, the InvalidArgumentException is caught and surfaced as a
     * field-level validation error so the form re-displays with the message inline.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|max:255',
            'department'   => 'required|string|max:255',
            'designation'  => 'required|string|max:255',
            'salary'       => 'required|numeric|min:0',
            'joining_date' => 'required|date',
        ]);

        try {
            $this->service->create($validated);
        } catch (\InvalidArgumentException $e) {
            // Duplicate email — re-display the form with an inline error.
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }

        session()->flash('success', 'Employee created successfully.');

        return redirect()->route('employees.index');
    }

    /**
     * Show the edit form pre-populated with the employee's current data.
     *
     * Redirects to the dashboard with an error flash if the UUID is not found.
     */
    public function edit(string $id): View|RedirectResponse
    {
        $employee = $this->service->find((int) $id);

        if ($employee === null) {
            session()->flash('error', 'Employee not found.');
            return redirect()->route('employees.index');
        }

        return view('employees.edit', compact('employee'));
    }

    /**
     * Validate and apply updates to an existing employee record.
     *
     * Same validation rules as store; email uniqueness excludes the current record
     * (handled in the service layer).
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|max:255',
            'department'   => 'required|string|max:255',
            'designation'  => 'required|string|max:255',
            'salary'       => 'required|numeric|min:0',
            'joining_date' => 'required|date',
        ]);

        try {
            $this->service->update((int) $id, $validated);
        } catch (\InvalidArgumentException $e) {
            // Duplicate email on another record — surface as a field error.
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }

        session()->flash('success', 'Employee updated successfully.');

        return redirect()->route('employees.index');
    }

    /**
     * Delete an employee record by UUID.
     *
     * Flashes an error if the UUID no longer exists (e.g. double-submit).
     */
    public function destroy(string $id): RedirectResponse
    {
        $deleted = $this->service->delete((int) $id);

        if (!$deleted) {
            session()->flash('error', 'Employee not found.');
        } else {
            session()->flash('success', 'Employee deleted successfully.');
        }

        return redirect()->route('employees.index');
    }
}
