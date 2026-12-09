@extends('layouts.app')

@section('title', 'User Role Assignment')
@section('page-title', 'User Role Assignment')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">User Role Assignment</h1>
        <p class="page-subtitle">Assign roles to users to control their access level.</p>
    </div>
    <a href="{{ route('admin.roles.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-shield-lock"></i> Manage Roles
    </a>
</div>

{{-- Flash messages --}}
@if(session('success'))
    <div class="alert-custom alert-success-custom">
        <i class="bi bi-check-circle-fill"></i>
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert-custom alert-error-custom">
        <i class="bi bi-exclamation-circle-fill"></i>
        {{ session('error') }}
    </div>
@endif

@php $allRoles = \App\Models\Role::all(); @endphp

@if($users->isEmpty())
    <div class="content-card">
        <div style="text-align:center; padding:64px; color:#94a3b8;">
            <i class="bi bi-people" style="font-size:48px; display:block; margin-bottom:12px;"></i>
            No users found.
        </div>
    </div>
@else
    <div class="content-card">
        <div class="content-card-header">
            <div class="content-card-title">
                <i class="bi bi-people-fill" style="color:#6366f1;"></i>
                Users
            </div>
        </div>

        <div class="table-responsive">
            <table class="hr-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Current Roles</th>
                        <th>Assign Roles</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td style="font-weight:500; color:#1e293b;">{{ $user->name }}</td>
                            <td style="color:#64748b;">{{ $user->email }}</td>
                            <td>
                                @forelse($user->roles as $role)
                                    <span style="display:inline-block; background:linear-gradient(135deg,#4f46e5,#6366f1); color:#fff; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; margin:2px 2px 2px 0;">
                                        {{ $role->name }}
                                    </span>
                                @empty
                                    <span style="color:#94a3b8; font-size:13px;">No roles</span>
                                @endforelse
                            </td>
                            <td>
                                <form method="POST"
                                      action="{{ route('admin.users.roles.update', $user->id) }}"
                                      style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                                    @csrf
                                    @method('PUT')

                                    <div style="flex:1;">
                                        @if($allRoles->isEmpty())
                                            <span style="color:#94a3b8; font-size:13px;">No roles available.</span>
                                        @else
                                            @foreach($allRoles as $role)
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox"
                                                           name="roles[]"
                                                           value="{{ $role->id }}"
                                                           id="role_{{ $user->id }}_{{ $role->id }}"
                                                           {{ $user->roles->contains('id', $role->id) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="role_{{ $user->id }}_{{ $role->id }}"
                                                           style="font-size:13px;">
                                                        {{ $role->name }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>

                                    <button type="submit" class="btn-primary-custom" style="font-size:13px; padding:6px 14px; white-space:nowrap;">
                                        <i class="bi bi-check-lg"></i> Save
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@endsection
