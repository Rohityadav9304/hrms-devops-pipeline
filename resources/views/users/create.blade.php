@extends('layouts.app')

@section('title', 'Create Login Account')
@section('page-title', 'Create Login Account')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Create Login Account</h1>
        <p class="page-subtitle">Set up login credentials for {{ $employee['name'] }}</p>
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
        <form method="POST" action="{{ route('users.store', $employee['id']) }}">
            @csrf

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
                       value="{{ old('email', $employee['email']) }}">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" id="password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Min. 8 characters">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-control"
                       placeholder="Repeat password">
            </div>

            <div class="mb-4">
                <div class="form-check">
                    <input type="checkbox" id="must_change_password" name="must_change_password" value="1"
                           class="form-check-input"
                           {{ old('must_change_password') ? 'checked' : '' }}>
                    <label for="must_change_password" class="form-check-label">
                        Force password change on first login
                    </label>
                </div>
            </div>

            <div class="d-flex gap-3 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-person-check"></i> Create Account
                </button>
                <a href="{{ route('employees.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
