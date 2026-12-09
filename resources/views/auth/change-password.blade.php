@extends('layouts.app')

@section('title', 'Change Password')
@section('page-title', 'Change Password')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Change Password</h1>
        <p class="page-subtitle">Update your account password.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<div class="content-card" style="max-width:480px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-shield-lock-fill" style="color:#6366f1;"></i>
            Security
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label">Current Password <span class="text-danger">*</span></label>
                <input type="password" name="current_password"
                       class="form-control @error('current_password') is-invalid @enderror"
                       placeholder="Enter current password">
                @error('current_password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">New Password <span class="text-danger">*</span></label>
                <input type="password" name="new_password"
                       class="form-control @error('new_password') is-invalid @enderror"
                       placeholder="Min. 6 characters">
                @error('new_password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                <input type="password" name="new_password_confirmation"
                       class="form-control"
                       placeholder="Repeat new password">
            </div>

            <div class="d-flex gap-3 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Update Password
                </button>
                <a href="{{ route('dashboard') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
