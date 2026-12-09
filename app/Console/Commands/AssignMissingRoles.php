<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class AssignMissingRoles extends Command
{
    protected $signature   = 'roles:assign-missing';
    protected $description = 'Assign the Employee role to any user that has no role in user_roles';

    public function handle(): int
    {
        $employeeRole = Role::where('name', 'Employee')->first();
        $adminRole    = Role::where('name', 'Admin')->first();

        if (!$employeeRole) {
            $this->error('Employee role not found. Run: php artisan db:seed --class=RolePermissionSeeder');
            return self::FAILURE;
        }

        $fixed = 0;

        User::all()->each(function (User $user) use ($employeeRole, $adminRole, &$fixed) {
            if ($user->roles()->exists()) {
                return; // already has roles
            }

            // Map legacy role column
            $legacyRole = strtolower($user->role ?? 'employee');

            if ($legacyRole === 'admin' && $adminRole) {
                $user->roles()->syncWithoutDetaching([$adminRole->id]);
                $this->line("  Assigned Admin → user #{$user->id} ({$user->email})");
            } else {
                $user->roles()->syncWithoutDetaching([$employeeRole->id]);
                $this->line("  Assigned Employee → user #{$user->id} ({$user->email})");
            }

            $fixed++;
        });

        if ($fixed === 0) {
            $this->info('All users already have roles assigned.');
        } else {
            $this->info("Done. Fixed {$fixed} user(s).");
        }

        return self::SUCCESS;
    }
}
