<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $authUser = session('auth_user');

        if (!$authUser) {
            return redirect()->route('login');
        }

        $user = User::find($authUser['id']);

        if (!$user) {
            Log::warning("CheckPermissionMiddleware: user #{$authUser['id']} not found in DB.");
            return redirect()->route('login');
        }

        // ── Auto-assign Employee role if user has no roles ────────────────────
        if (!$user->roles()->exists()) {
            $employeeRole = Role::where('name', 'Employee')->first();
            if ($employeeRole) {
                $user->roles()->syncWithoutDetaching([$employeeRole->id]);
                Log::info("CheckPermissionMiddleware: auto-assigned Employee role to user #{$user->id}.");
            } else {
                Log::error("CheckPermissionMiddleware: Employee role not found. Run RolePermissionSeeder.");
            }
        }

        // ── Admin bypass — Admin role has full access to everything ───────────
        if ($user->hasRole('Admin')) {
            return $next($request);
        }

        // ── Permission check ──────────────────────────────────────────────────
        if (!$user->hasPermission($permission)) {
            Log::warning("CheckPermissionMiddleware: user #{$user->id} denied '{$permission}'.");
            abort(403);
        }

        return $next($request);
    }
}
