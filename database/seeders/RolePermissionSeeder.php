<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed default permissions and roles, then assign roles to existing users.
     *
     * Uses firstOrCreate for idempotency — safe to run multiple times.
     *
     * Legacy role column mapping:
     * 'admin'    → Admin role
     * 'employee' → Employee role
     * (no legacy 'manager' or 'hr' — new roles)
     */
    public function run(): void
    {
        // ── Permissions ──────────────────────────────────────────────────────

        $viewDashboard = Permission::firstOrCreate(
            ['name' => 'view_dashboard'],
            ['description' => 'View Dashboard']
        );

        $manageEmployees = Permission::firstOrCreate(
            ['name' => 'manage_employees'],
            ['description' => 'Manage Employees']
        );

        $manageLeaves = Permission::firstOrCreate(
            ['name' => 'manage_leaves'],
            ['description' => 'Manage Leaves']
        );

        $approveLeaves = Permission::firstOrCreate(
            ['name' => 'approve_leaves'],
            ['description' => 'Approve Leaves']
        );

        $manageProjects = Permission::firstOrCreate(
            ['name' => 'manage_projects'],
            ['description' => 'Manage Projects']
        );

        $manageTasks = Permission::firstOrCreate(
            ['name' => 'manage_tasks'],
            ['description' => 'Manage Tasks']
        );

        $chatAccess = Permission::firstOrCreate(
            ['name' => 'chat_access'],
            ['description' => 'Chat Access']
        );

        $forumAccess = Permission::firstOrCreate(
            ['name' => 'forum_access'],
            ['description' => 'Forum Access']
        );

        $manageAnnouncements = Permission::firstOrCreate(
            ['name' => 'manage_announcements'],
            ['description' => 'Manage Announcements']
        );

        $manageRoles = Permission::firstOrCreate(
            ['name' => 'manage_roles'],
            ['description' => 'Manage Roles']
        );

        $manageAssets = Permission::firstOrCreate(
            ['name' => 'manage_assets'],
            ['description' => 'Manage Assets']
        );

        // ── Roles & Permission Assignments ────────────────────────────────────

        // Admin — all 10 permissions
        $adminRole = Role::firstOrCreate(
            ['name' => 'Admin'],
            ['description' => 'Full system access']
        );
        $adminRole->permissions()->sync([
            $viewDashboard->id,
            $manageEmployees->id,
            $manageLeaves->id,
            $approveLeaves->id,
            $manageProjects->id,
            $manageTasks->id,
            $chatAccess->id,
            $forumAccess->id,
            $manageAnnouncements->id,
            $manageRoles->id,
            $manageAssets->id,
        ]);

        // Manager — 9 permissions (all except manage_roles)
        $managerRole = Role::firstOrCreate(
            ['name' => 'Manager'],
            ['description' => 'Manager access']
        );
        $managerRole->permissions()->sync([
            $viewDashboard->id,
            $manageEmployees->id,
            $manageLeaves->id,
            $approveLeaves->id,
            $manageProjects->id,
            $manageTasks->id,
            $chatAccess->id,
            $forumAccess->id,
            $manageAnnouncements->id,
        ]);

        // HR — 6 permissions
        $hrRole = Role::firstOrCreate(
            ['name' => 'HR'],
            ['description' => 'HR access']
        );
        $hrRole->permissions()->sync([
            $viewDashboard->id,
            $manageEmployees->id,
            $manageLeaves->id,
            $approveLeaves->id,
            $chatAccess->id,
            $forumAccess->id,
        ]);

        // Employee — 6 permissions
        $employeeRole = Role::firstOrCreate(
            ['name' => 'Employee'],
            ['description' => 'Standard employee access']
        );
        $employeeRole->permissions()->sync([
            $viewDashboard->id,
            $manageLeaves->id,
            $manageTasks->id,
            $chatAccess->id,
            $forumAccess->id,
            $manageAnnouncements->id,
        ]);

        // ── Assign roles to existing users based on legacy role column ────────
        // Map legacy string values to the new Role records
        $legacyRoleMap = [
            'admin'    => $adminRole,
            'manager'  => $managerRole,
            'hr'       => $hrRole,
            'employee' => $employeeRole,
        ];

        User::all()->each(function (User $user) use ($legacyRoleMap, $employeeRole) {
            // Skip if user already has roles assigned
            if ($user->roles()->exists()) {
                return;
            }

            // Map legacy role column to new Role record
            $legacyRole = strtolower($user->role ?? 'employee');
            $roleToAssign = $legacyRoleMap[$legacyRole] ?? $employeeRole;

            $user->roles()->syncWithoutDetaching([$roleToAssign->id]);

            Log::info("RolePermissionSeeder: assigned role '{$roleToAssign->name}' to user #{$user->id} ({$user->email})");
        });

        $this->command?->info('Roles assigned to all existing users.');
    }
}
