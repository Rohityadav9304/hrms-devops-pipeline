<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    private const MODULE_MAP = [
        'view_dashboard'       => 'Dashboard Module',
        'manage_employees'     => 'Employee Module',
        'manage_leaves'        => 'Leave Module',
        'approve_leaves'       => 'Leave Module',
        'manage_projects'      => 'Project Module',
        'manage_tasks'         => 'Task Module',
        'chat_access'          => 'Chat Module',
        'forum_access'         => 'Forum Module',
        'manage_announcements' => 'Announcement Module',
        'manage_roles'         => 'Role Module',
    ];

    /**
     * Display a listing of all roles.
     */
    public function index(): View
    {
        $roles = Role::with('permissions')->get();

        return view('roles.index', compact('roles'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(): View
    {
        $permissionsByModule = $this->groupPermissionsByModule();

        return view('roles.create', compact('permissionsByModule'));
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100', Rule::unique('roles')],
            'description'   => ['nullable', 'string', 'max:500'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role = Role::create([
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role created successfully.');
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(int $id): View
    {
        $role                = Role::findOrFail($id);
        $permissionsByModule = $this->groupPermissionsByModule();
        $rolePermissions     = $role->permissions->pluck('id')->toArray();

        return view('roles.edit', compact('role', 'permissionsByModule', 'rolePermissions'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100', Rule::unique('roles')->ignore($id)],
            'description'   => ['nullable', 'string', 'max:500'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role->update([
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role updated successfully.');
    }

    /**
     * Remove the specified role from storage.
     *
     * Guards against deleting the last role that holds the manage_roles permission.
     */
    public function destroy(int $id): RedirectResponse
    {
        $role = Role::findOrFail($id);

        $rolesWithManageRoles = Role::whereHas(
            'permissions',
            fn($q) => $q->where('name', 'manage_roles')
        )->count();

        if ($rolesWithManageRoles <= 1 && $role->permissions->contains('name', 'manage_roles')) {
            return back()->with('error', 'Cannot delete the last role with manage_roles permission.');
        }

        $role->delete();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /**
     * Group all permissions by their module label using MODULE_MAP.
     *
     * Permissions not found in the map are placed under "Other".
     */
    private function groupPermissionsByModule(): \Illuminate\Support\Collection
    {
        $permissions = Permission::all();

        return $permissions->groupBy(
            fn($permission) => self::MODULE_MAP[$permission->name] ?? 'Other'
        );
    }
}
