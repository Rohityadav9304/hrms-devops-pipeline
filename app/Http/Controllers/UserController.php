<?php

namespace App\Http\Controllers;

use App\Services\EmployeeService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UserController
 *
 * Handles admin workflows for creating and managing employee login accounts.
 * All routes are protected by auth.hr + role:admin middleware.
 */
class UserController extends Controller
{
    public function __construct(
        private EmployeeService $employeeService,
        private UserService $userService,
    ) {}

    /**
     * Show the create-login form for an employee.
     *
     * Redirects with an error if the employee does not exist or already has a login account.
     */
    public function createUser(string $employeeId): View|RedirectResponse
    {
        $employee = $this->employeeService->find((int) $employeeId);

        if ($employee === null) {
            session()->flash('error', 'Employee not found.');
            return redirect()->route('employees.index');
        }

        $existingUser = $this->userService->findByEmployeeId((int) $employeeId);

        if ($existingUser !== null) {
            session()->flash('error', 'A login account already exists for this employee.');
            return redirect()->route('employees.index');
        }

        return view('users.create', compact('employee'));
    }

    /**
     * Validate and persist a new login account for an employee.
     */
    public function storeUser(Request $request, string $employeeId): RedirectResponse
    {
        $employee = $this->employeeService->find((int) $employeeId);

        if ($employee === null) {
            session()->flash('error', 'Employee not found.');
            return redirect()->route('employees.index');
        }

        $validated = $request->validate([
            'name'                 => 'required|string|max:255',
            'email'                => 'required|email|max:255',
            'password'             => 'required|min:8|confirmed',
            'must_change_password' => 'nullable|boolean',
        ]);

        try {
            $this->userService->createEmployeeUser((int) $employeeId, $validated);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }

        session()->flash('success', 'User account created successfully.');

        return redirect()->route('employees.index');
    }

    /**
     * Show the edit-login form for an employee's existing account.
     *
     * Redirects with an error if the employee does not exist or has no login account.
     */
    public function editUser(string $employeeId): View|RedirectResponse
    {
        $employee = $this->employeeService->find((int) $employeeId);

        if ($employee === null) {
            session()->flash('error', 'Employee not found.');
            return redirect()->route('employees.index');
        }

        $linkedUser = $this->userService->findByEmployeeId((int) $employeeId);

        if ($linkedUser === null) {
            session()->flash('error', 'No login account found for this employee.');
            return redirect()->route('employees.index');
        }

        $user = $linkedUser->toArray();

        return view('users.edit', compact('employee', 'user'));
    }

    /**
     * Validate and apply updates to an employee's login account.
     *
     * If a new password is provided, it is reset via resetPassword() which also
     * sets must_change_password = true. Email and status are always updated.
     */
    public function updateUser(Request $request, string $employeeId): RedirectResponse
    {
        $employee = $this->employeeService->find((int) $employeeId);

        if ($employee === null) {
            session()->flash('error', 'Employee not found.');
            return redirect()->route('employees.index');
        }

        $linkedUser = $this->userService->findByEmployeeId((int) $employeeId);

        if ($linkedUser === null) {
            session()->flash('error', 'No login account found for this employee.');
            return redirect()->route('employees.index');
        }

        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|email|max:255',
            'password'  => 'nullable|min:8|confirmed',
            'is_active' => 'nullable|boolean',
        ]);

        try {
            if ($request->filled('password')) {
                $this->userService->resetPassword($linkedUser->id, $validated['password']);
                $this->userService->updateEmployeeUser($linkedUser->id, [
                    'email'     => $validated['email'],
                    'is_active' => $request->boolean('is_active', true),
                ]);
            } else {
                $this->userService->updateEmployeeUser($linkedUser->id, [
                    'email'     => $validated['email'],
                    'is_active' => $request->boolean('is_active', true),
                ]);
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }

        session()->flash('success', 'User account updated successfully.');

        return redirect()->route('employees.index');
    }
}
