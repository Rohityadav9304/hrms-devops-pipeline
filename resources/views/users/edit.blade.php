@extends('layouts.app')

@section('title', 'Edit Login Account')
@section('page-title', 'Edit Login Account')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Login Account</h1>
        <p class="page-subtitle">Manage login credentials for {{ $employee['name'] }}</p>
    </div>
    <a href="{{ route('employees.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Cancel
    </a>
</div>

<div class="content-card" style="max-width:560px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-person-lock" style="color:#6366f1;"></i>
            Account Credentials
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('users.update', $employee['id']) }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="name" class="form-label">Name</label>
                <input type="text" id="name" name="name"
                       class="form-control"
                       value="{{ $employee['name'] }}" readonly>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" id="email" name="email"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email', $user['email']) }}">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <div class="form-check">
                    <input type="checkbox" id="is_active" name="is_active" value="1"
                           class="form-check-input"
                           {{ old('is_active', $user['is_active']) ? 'checked' : '' }}>
                    <label for="is_active" class="form-check-label">
                        Account Active
                    </label>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">New Password</label>
                <input type="password" id="password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Leave blank to keep current password">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="password_confirmation" class="form-label">Confirm New Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-control"
                       placeholder="Leave blank to keep current password">
            </div>

            <p class="text-muted small mb-4">
                ⚠️ Setting a new password will require the employee to change it on next login.
            </p>

            <div class="d-flex gap-3 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Save Changes
                </button>
                <a href="{{ route('employees.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
