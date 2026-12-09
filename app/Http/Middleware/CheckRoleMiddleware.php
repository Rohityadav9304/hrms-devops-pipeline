<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckRoleMiddleware
 *
 * Replaces RoleMiddleware. Checks role via both the legacy `role` string column
 * on the session user array and the new `user_roles` table, ensuring backward
 * compatibility with existing `role:admin` middleware usage.
 *
 * Admin role bypasses all role checks — always allowed.
 * Users with no roles are auto-assigned the Employee role.
 *
 * Usage: middleware('role:admin') or middleware('role:admin,manager')
 */
class CheckRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $authUser = session('auth_user');

        if (!$authUser) {
            abort(403, 'You do not have permission to access this page.');
        }

        // ── Auto-assign Employee role if user has no roles ────────────────────
        if (isset($authUser['id'])) {
            $userModel = User::find($authUser['id']);

            if ($userModel && !$userModel->roles()->exists()) {
                $employeeRole = Role::where('name', 'Employee')->first();
                if ($employeeRole) {
                    $userModel->roles()->syncWithoutDetaching([$employeeRole->id]);
                    Log::info("CheckRoleMiddleware: auto-assigned Employee role to user #{$userModel->id}.");
                }
            }
        }

        // ── Admin bypass — Admin role has full access to everything ───────────
        if (isset($authUser['id'])) {
            $userModel = $userModel ?? User::find($authUser['id']);
            if ($userModel && $userModel->hasRole('Admin')) {
                return $next($request);
            }
        }

        // ── Legacy role string check (backward compat) ────────────────────────
        if (isset($authUser['role']) && in_array($authUser['role'], $roles, true)) {
            return $next($request);
        }

        // ── New user_roles table check ────────────────────────────────────────
        if (isset($authUser['id'])) {
            $userModel = $userModel ?? User::find($authUser['id']);

            if ($userModel) {
                foreach ($roles as $roleName) {
                    if ($userModel->hasRole($roleName)) {
                        return $next($request);
                    }
                }
            }
        }

        Log::warning('CheckRoleMiddleware: user #' . ($authUser['id'] ?? '?') . ' denied for roles [' . implode(',', $roles) . '].');
        abort(403, 'You do not have permission to access this page.');
    }
}
