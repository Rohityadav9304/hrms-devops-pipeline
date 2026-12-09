@extends('layouts.app')

@section('title', 'Roles & Permissions')
@section('page-title', 'Roles & Permissions')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Roles & Permissions</h1>
        <p class="page-subtitle">Manage roles and their associated permissions.</p>
    </div>
    <a href="{{ route('admin.roles.create') }}" class="btn-primary-custom">
        <i class="bi bi-plus-lg"></i> New Role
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

{{-- Roles list --}}
@if($roles->isEmpty())
    <div class="content-card">
        <div style="text-align:center; padding:64px; color:#94a3b8;">
            <i class="bi bi-shield-lock" style="font-size:48px; display:block; margin-bottom:12px;"></i>
            No roles found.
            <a href="{{ route('admin.roles.create') }}" style="color:#6366f1;">Create the first one.</a>
        </div>
    </div>
@else
    <div style="display:flex; flex-direction:column; gap:16px;">
        @foreach($roles as $role)
            <div class="content-card">
                <div class="content-card-body" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">

                    {{-- Role info --}}
                    <div style="display:flex; align-items:center; gap:14px; flex:1; min-width:0;">
                        <div style="width:44px; height:44px; border-radius:14px; background:linear-gradient(135deg,#eef2ff,#c7d2fe); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                            <i class="bi bi-shield-fill-check" style="font-size:20px; color:#4f46e5;"></i>
                        </div>
                        <div>
                            <span style="display:inline-block; background:linear-gradient(135deg,#4f46e5,#6366f1); color:#fff; padding:4px 14px; border-radius:20px; font-size:13px; font-weight:700; letter-spacing:0.3px;">
                                {{ $role->name }}
                            </span>
                            @if($role->description)
                                <p style="margin:6px 0 0; font-size:13px; color:#64748b;">{{ $role->description }}</p>
                            @endif
                            @php $permCount = $role->permissions->count(); @endphp
                            <p style="margin:4px 0 0; font-size:12px; color:#94a3b8;">
                                <i class="bi bi-key-fill" style="font-size:11px;"></i>
                                {{ $permCount }} {{ Str::plural('permission', $permCount) }}
                            </p>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <a href="{{ route('admin.roles.edit', $role->id) }}" class="btn-edit">
                            <i class="bi bi-pencil-fill"></i> Edit
                        </a>

                        <form method="POST" action="{{ route('admin.roles.destroy', $role->id) }}" style="display:inline;">
                            @method('DELETE')
                            @csrf
                            <button type="submit" class="btn-delete"
                                    onclick="return confirm('Delete role &quot;{{ addslashes($role->name) }}&quot;? This cannot be undone.')">
                                <i class="bi bi-trash-fill"></i> Delete
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        @endforeach
    </div>
@endif

@endsection
