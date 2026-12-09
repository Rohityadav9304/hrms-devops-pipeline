@extends('layouts.app')

@section('title', 'Edit Role')
@section('page-title', 'Edit Role')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Role</h1>
        <p class="page-subtitle">Update the role details and its assigned permissions.</p>
    </div>
    <a href="{{ route('admin.roles.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Roles
    </a>
</div>

<div class="content-card" style="max-width:760px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-shield-check" style="color:#6366f1;"></i>
            Role Details
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('admin.roles.update', $role->id) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">

                {{-- Name --}}
                <div class="col-12">
                    <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $role->name) }}"
                           placeholder="e.g. Manager"
                           maxlength="100">
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" rows="3"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Optional — briefly describe what this role can do."
                              maxlength="500">{{ old('description', $role->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Permissions --}}
                <div class="col-12">
                    <label class="form-label">Permissions</label>
                    @error('permissions')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror
                    @error('permissions.*')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    @forelse($permissionsByModule as $module => $perms)
                        <h6 class="fw-bold mt-3">{{ $module }}</h6>
                        @foreach($perms as $perm)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox"
                                       name="permissions[]" value="{{ $perm->id }}"
                                       id="perm_{{ $perm->id }}"
                                       {{ in_array($perm->id, old('permissions', $rolePermissions)) ? 'checked' : '' }}>
                                <label class="form-check-label" for="perm_{{ $perm->id }}">
                                    {{ $perm->description }}
                                </label>
                            </div>
                        @endforeach
                    @empty
                        <p class="text-muted small mt-2">No permissions available.</p>
                    @endforelse
                </div>

            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Update Role
                </button>
                <a href="{{ route('admin.roles.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
