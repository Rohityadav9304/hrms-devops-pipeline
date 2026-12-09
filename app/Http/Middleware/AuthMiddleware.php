<?php

namespace App\Http\Middleware;

use App\Models\Announcement;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * AuthMiddleware
 *
 * Checks that a user is logged in via session.
 * Redirects to /login if not authenticated.
 * Also auto-expires announcements whose expiry_date has passed.
 */
class AuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!session()->has('auth_user')) {
            return redirect()->route('login')
                ->with('error', 'Please log in to continue.');
        }

        $user = session('auth_user');

        if (
            ($user['must_change_password'] ?? false) &&
            !$request->routeIs('password.change') &&
            !$request->routeIs('password.update') &&
            !$request->routeIs('logout')
        ) {
            return redirect()->route('password.change');
        }

        // Auto-expire announcements: mark any past-expiry announcement as inactive.
        // Runs on every authenticated request so DB stays in sync regardless of which
        // page the user visits (dashboard, announcements index, etc.).
        Announcement::whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->where('is_active', true)
            ->update(['is_active' => false]);

        return $next($request);
    }
}
