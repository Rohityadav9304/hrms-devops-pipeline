<?php

namespace App\Http\Controllers;

use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AuthController
 *
 * Handles login, logout, and password change.
 * All user data is stored in storage/app/users.json.
 */
class AuthController extends Controller
{
    public function __construct(private UserService $userService) {}

    /** Show the login form. */
    public function showLogin(): View|RedirectResponse
    {
        // Already logged in → redirect to dashboard
        if (session()->has('auth_user')) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    /** Process login form submission. */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        try {
            $user = $this->userService->attempt(
                $request->input('email'),
                $request->input('password')
            );
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'deactivated') {
                return back()
                    ->withInput($request->only('email', 'remember'))
                    ->withErrors(['email' => 'Your account has been deactivated. Please contact your administrator.']);
            }
            throw $e;
        }

        if (!$user) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        // Store safe user data in session (no password)
        $sessionData = UserService::toSessionData($user);
        session(['auth_user' => $sessionData]);
        session()->regenerate();

        // Remember Me — store user ID in a long-lived cookie
        if ($request->boolean('remember')) {
            cookie()->queue(cookie('hr_remember', $user['id'], 60 * 24 * 30)); // 30 days
        }

        // Redirect to change-password if flag is set, otherwise dashboard
        if ($sessionData['must_change_password'] ?? false) {
            return redirect()->route('password.change')
                ->with('info', 'Please change your password to continue.');
        }
        return redirect()->route('dashboard')
            ->with('success', 'Welcome back, ' . $user['name'] . '!');
    }

    /** Logout the current user. */
    public function logout(Request $request): RedirectResponse
    {
        session()->forget('auth_user');
        session()->invalidate();
        session()->regenerateToken();

        // Clear remember cookie
        cookie()->queue(cookie()->forget('hr_remember'));

        return redirect()->route('login')
            ->with('success', 'You have been logged out.');
    }

    /** Show the change password form. */
    public function showChangePassword(): View
    {
        return view('auth.change-password');
    }

    /** Process password change. */
    public function changePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password'      => 'required|string',
            'new_password'          => 'required|string|min:6|confirmed',
            'new_password_confirmation' => 'required|string',
        ]);

        $user = session('auth_user');

        try {
            $this->userService->changePassword(
                (int) $user['id'],
                $request->input('current_password'),
                $request->input('new_password')
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['current_password' => $e->getMessage()]);
        }

        // Clear the force-change flag
        $userId = (int) $user['id'];
        $updatedUser = \App\Models\User::find($userId);
        if ($updatedUser) {
            $updatedUser->must_change_password = false;
            $updatedUser->save();
            // Refresh session data
            session(['auth_user' => UserService::toSessionData($updatedUser->toArray())]);
        }

        return redirect()->route('dashboard')
            ->with('success', 'Password changed successfully.');
    }
}
