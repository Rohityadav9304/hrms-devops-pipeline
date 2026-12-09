<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{
    /**
     * Display all users with their assigned roles.
     */
    public function index()
    {
        $users = User::with('roles')->get();

        return view('users.roles', compact('users'));
    }

    /**
     * Sync roles for a given user.
     */
    public function update(Request $request, int $userId)
    {
        $request->validate([
            'roles'   => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $user = User::findOrFail($userId);

        $user->roles()->sync($request->input('roles', []));

        cache()->forget("user_permissions_{$userId}");

        return redirect()->back()->with('success', 'User roles updated successfully.');
    }
}
