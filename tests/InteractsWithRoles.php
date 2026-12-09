<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Shared helper trait for tests that need users with roles/permissions in the DB.
 *
 * Call seedRolesAndPermissions() once per test (or in setUp) before using
 * actingAsAdmin() / actingAsEmployee() helpers that hit permission-protected routes.
 */
trait InteractsWithRoles
{
    /**
     * Seed the roles and permissions tables (idempotent).
     */
    protected function seedRolesAndPermissions(): void
    {
        (new RolePermissionSeeder())->run();
    }

    /**
     * Create a user in the DB (if not already present) and assign the Admin role.
     * Returns a session array suitable for withSession(['auth_user' => ...]).
     */
    protected function createAdminUser(int $userId = 1, string $email = 'admin@test.com'): array
    {
        $this->seedRolesAndPermissions();

        if (!DB::table('users')->where('id', $userId)->exists()) {
            DB::table('users')->insert([
                'id'       => $userId,
                'name'     => 'Admin User',
                'email'    => $email,
                'password' => bcrypt('password'),
                'role'     => 'admin',
            ]);
        }

        $user = User::find($userId);
        $adminRole = Role::where('name', 'Admin')->first();
        if ($adminRole && !$user->roles()->where('role_id', $adminRole->id)->exists()) {
            $user->roles()->attach($adminRole->id);
        }

        return [
            'id'          => $userId,
            'role'        => 'admin',
            'name'        => 'Admin User',
            'email'       => $email,
            'employee_id' => null,
        ];
    }

    /**
     * Create a user in the DB (if not already present) and assign the Employee role.
     * Returns a session array suitable for withSession(['auth_user' => ...]).
     */
    protected function createEmployeeUser(int $userId = 2, string $email = 'emp@test.com', ?int $employeeId = null): array
    {
        $this->seedRolesAndPermissions();

        if (!DB::table('users')->where('id', $userId)->exists()) {
            DB::table('users')->insert([
                'id'          => $userId,
                'name'        => 'Employee User',
                'email'       => $email,
                'password'    => bcrypt('password'),
                'role'        => 'employee',
                'employee_id' => $employeeId,
            ]);
        }

        $user = User::find($userId);
        $employeeRole = Role::where('name', 'Employee')->first();
        if ($employeeRole && !$user->roles()->where('role_id', $employeeRole->id)->exists()) {
            $user->roles()->attach($employeeRole->id);
        }

        return [
            'id'          => $userId,
            'role'        => 'employee',
            'name'        => 'Employee User',
            'email'       => $email,
            'employee_id' => $employeeId ? (string) $employeeId : '1',
        ];
    }
}
