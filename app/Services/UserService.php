<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * UserService
 *
 * Handles all user authentication and management operations
 * using the User Eloquent model backed by SQLite.
 */
class UserService
{
    // ── Queries ────────────────────────────────────────────────────

    /** Return all users (passwords included — handle with care). */
    public function all(): array
    {
        return User::all()->toArray();
    }

    /** Find a user by ID. */
    public function findById(int $id): ?array
    {
        return User::find($id)?->toArray();
    }

    /** Find a user by email. */
    public function findByEmail(string $email): ?array
    {
        return User::where('email', $email)->first()?->toArray();
    }

    /** Find a user by employee ID. Returns the model or null. */
    public function findByEmployeeId(int $employeeId): ?User
    {
        return User::where('employee_id', $employeeId)->first();
    }

    // ── Authentication ─────────────────────────────────────────────

    /**
     * Attempt login with email + password.
     * Returns the user array on success, null on failure.
     *
     * @throws \RuntimeException if the account is deactivated.
     */
    public function attempt(string $email, string $password): ?array
    {
        $model = User::where('email', $email)->first();
        if (!$model) return null;
        // Access password directly on the model (bypasses $hidden serialization)
        if (!Hash::check($password, $model->password)) return null;
        if (!$model->is_active) {
            throw new \RuntimeException('deactivated');
        }
        return $model->toArray();
    }

    // ── Mutations ──────────────────────────────────────────────────

    /**
     * Create a login account for an existing employee.
     *
     * @throws \InvalidArgumentException if an account already exists for the employee or email is taken.
     */
    public function createEmployeeUser(int $employeeId, array $data): User
    {
        if (User::where('employee_id', $employeeId)->exists()) {
            throw new \InvalidArgumentException('A login account already exists for this employee.');
        }

        try {
            $user = User::create([
                'name'                => $data['name'],
                'email'               => $data['email'],
                'password'            => $data['password'],
                'role'                => 'employee',
                'employee_id'         => $employeeId,
                'is_active'           => true,
                'must_change_password' => (bool) ($data['must_change_password'] ?? false),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new \InvalidArgumentException('Email already exists.');
        }

        // Auto-assign Employee role in user_roles table
        $employeeRole = Role::where('name', 'Employee')->first();
        if ($employeeRole) {
            $user->roles()->syncWithoutDetaching([$employeeRole->id]);
        } else {
            Log::warning("UserService: Employee role not found when creating user #{$user->id}. Run RolePermissionSeeder.");
        }

        return $user;
    }

    /**
     * Update an employee user's account details.
     *
     * @throws \InvalidArgumentException if the email is already taken by another user.
     */
    public function updateEmployeeUser(int $userId, array $data): User
    {
        $user = User::findOrFail($userId);

        try {
            if (array_key_exists('email', $data)) {
                $user->email = $data['email'];
            }
        } catch (UniqueConstraintViolationException) {
            throw new \InvalidArgumentException('Email already exists.');
        }

        if (!empty($data['password'])) {
            $user->password = $data['password'];
        }

        if (array_key_exists('is_active', $data)) {
            $user->is_active = $data['is_active'];
        }

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw new \InvalidArgumentException('Email already exists.');
        }

        return $user;
    }

    /**
     * Reset a user's password and flag that they must change it on next login.
     */
    public function resetPassword(int $userId, string $newPassword): User
    {
        $user = User::findOrFail($userId);
        $user->password = $newPassword;
        $user->must_change_password = true;
        $user->save();
        return $user;
    }

    /**
     * Toggle a user's active status.
     */
    public function toggleStatus(int $userId): User
    {
        $user = User::findOrFail($userId);
        $user->is_active = !$user->is_active;
        $user->save();
        return $user;
    }

    /**
     * Change a user's password.
     *
     * @throws \InvalidArgumentException if current password is wrong.
     */
    public function changePassword(int $id, string $currentPassword, string $newPassword): bool
    {
        $user = User::find($id);

        if (!$user) return false;

        // Access password directly on the model (bypasses $hidden serialization)
        if (!Hash::check($currentPassword, $user->password)) {
            throw new \InvalidArgumentException('Current password is incorrect.');
        }

        // Assign plain password — the 'hashed' cast will hash it automatically on save
        $user->password = $newPassword;
        $user->save();

        return true;
    }

    /** Return a user array safe for session storage (no password). */
    public static function toSessionData(array $user): array
    {
        return [
            'id'                  => $user['id'],
            'name'                => $user['name'],
            'email'               => $user['email'],
            'role'                => $user['role'],
            'employee_id'         => $user['employee_id'] ?? null,
            'must_change_password' => $user['must_change_password'] ?? false,
        ];
    }
}
